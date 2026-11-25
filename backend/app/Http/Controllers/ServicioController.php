<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ServicioController extends Controller
{
    /**
     * Listado de todos los servicios adicionales con conteo de cotizaciones asociadas.
     */
    public function index()
    {
        $servicios = Servicio::withCount('cotizaciones')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json($servicios);
    }

    /**
     * Registra un nuevo servicio adicional.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'codigo' => 'nullable|string|max:20|unique:servicios,codigo',
            'nombre' => 'required|string|max:255',
            'unidad' => 'nullable|string|max:50',
            'precio' => 'required|numeric|min:0',
            'porEv' => 'boolean',
            'nota' => 'nullable|string',
            'stock' => 'nullable|integer|min:0',
        ]);

        $servicio = Servicio::create($validated);

        return response()->json([
            'message' => 'Servicio registrado exitosamente.',
            'servicio' => $servicio->loadCount('cotizaciones')
        ], 201);
    }

    /**
     * Consulta un servicio específico por ID.
     */
    public function show(string $id)
    {
        $servicio = Servicio::withCount('cotizaciones')->findOrFail($id);
        return response()->json($servicio);
    }

    /**
     * Actualiza los datos de un servicio adicional.
     */
    public function update(Request $request, string $id)
    {
        $servicio = Servicio::findOrFail($id);

        $validated = $request->validate([
            'codigo' => 'nullable|string|max:20|unique:servicios,codigo,' . $id,
            'nombre' => 'required|string|max:255',
            'unidad' => 'nullable|string|max:50',
            'precio' => 'required|numeric|min:0',
            'porEv' => 'boolean',
            'nota' => 'nullable|string',
            'stock' => 'nullable|integer|min:0',
        ]);

        $servicio->update($validated);

        return response()->json([
            'message' => 'Servicio actualizado exitosamente.',
            'servicio' => $servicio->fresh()->loadCount('cotizaciones')
        ]);
    }

    /**
     * Elimina (soft delete) un servicio adicional del catálogo.
     */
    public function destroy(string $id)
    {
        $servicio = Servicio::withCount('cotizaciones')->findOrFail($id);
        $servicio->delete();

        return response()->json([
            'message' => 'Servicio eliminado correctamente del catálogo activo.'
        ]);
    }

    /**
     * Consulta la cantidad comprometida de servicios adicionales en una ventana de fechas
     * [fecha_ini - 1d, fecha_fin + 1d] por cotizaciones con reserva confirmada o garantía pagada.
     */
    public function ocupacion(Request $request)
    {
        $request->validate([
            'fecha_ini' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_ini',
            'cotizacion_id' => 'nullable|integer',
        ]);

        $fechaIni = Carbon::parse($request->fecha_ini);
        $fechaFin = Carbon::parse($request->fecha_fin);
        $cotizacionId = $request->cotizacion_id;

        // Ventana de ocupación solicitada: desde montaje (-1 día) hasta desmontaje (+1 día)
        $ventanaIni = $fechaIni->copy()->subDay()->toDateString();
        $ventanaFin = $fechaFin->copy()->addDay()->toDateString();

        // Agrupamos la demanda en cotizacion_servicio para eventos confirmados en esa ventana
        $comprometidos = DB::table('cotizacion_servicio as cs')
            ->join('servicios as s', 'cs.servicio_id', '=', 's.id')
            ->join('cotizaciones as c', 'cs.cotizacion_id', '=', 'c.id')
            ->leftJoin('reservas as r', 'r.cotizacion_id', '=', 'c.id')
            ->leftJoin('cotizacion_pago as cp', 'cp.cotizacion_id', '=', 'c.id')
            ->leftJoin('pagos as p', 'cp.pago_id', '=', 'p.id')
            ->leftJoin('eventos as ev', 'c.evento_id', '=', 'ev.id')
            ->whereNull('c.deleted_at')
            ->where('c.vencido', false)
            ->where('cs.estado', true)
            ->where(function ($q) {
                // Condición de ocupación oficial: Reserva confirmada O Pago verificado del 20% o superior
                $q->where('r.estado', 'confirmada')
                  ->orWhere(function ($sub) {
                      $sub->where('p.estado', 'verificado')
                          ->whereRaw('c.monto_total_pagado >= (c.monto_total * 0.20)');
                  });
            })
            ->where(function ($q) use ($ventanaIni, $ventanaFin) {
                // Solapamiento en PostgreSQL con fecha_ini - 1 día y fecha_fin + 1 día
                $q->whereRaw("(c.fecha_ini - INTERVAL '1 day')::date <= ?", [$ventanaFin])
                  ->whereRaw("(c.fecha_fin + INTERVAL '1 day')::date >= ?", [$ventanaIni]);
            })
            ->when($cotizacionId, function ($q) use ($cotizacionId) {
                $q->where('c.id', '!=', $cotizacionId);
            })
            ->select([
                'cs.servicio_id',
                's.nombre as servicio_nombre',
                's.unidad as servicio_unidad',
                's.stock as servicio_stock',
                's.porEv as servicio_por_ev',
                'c.id as cotizacion_id',
                'c.codigo as cotizacion_codigo',
                'ev.descripcion as evento_nombre',
                'c.fecha_ini',
                'c.fecha_fin',
                DB::raw("(c.fecha_ini - INTERVAL '1 day')::date as fecha_montaje"),
                DB::raw("(c.fecha_fin + INTERVAL '1 day')::date as fecha_desmontaje"),
                DB::raw("(c.fecha_fin + INTERVAL '2 day')::date as fecha_liberacion"),
                'cs.cantidad',
            ])
            ->get();

        // Obtenemos todos los servicios activos para reportar su stock y disponibilidad en las fechas solicitadas
        $todosServicios = Servicio::whereNull('deleted_at')->orderBy('id')->get();
        $resumen = [];
        foreach ($todosServicios as $serv) {
            $sid = (int) $serv->id;
            $stock = $serv->stock !== null ? (int) $serv->stock : null;
            $resumen[$sid] = [
                'servicio_id' => $sid,
                'nombre' => $serv->nombre,
                'unidad' => $serv->unidad,
                'stock' => $stock,
                'porEv' => (bool) $serv->porEv,
                'total_comprometido' => 0,
                'disponible' => $stock,
                'eventos_count' => 0,
                'detalles' => [],
            ];
        }

        // Agrupamos el compromiso real de stock según los eventos activos
        foreach ($comprometidos as $item) {
            $sid = (int) $item->servicio_id;
            if (!isset($resumen[$sid])) {
                $stock = $item->servicio_stock !== null ? (int) $item->servicio_stock : null;
                $resumen[$sid] = [
                    'servicio_id' => $sid,
                    'nombre' => $item->servicio_nombre,
                    'unidad' => $item->servicio_unidad,
                    'stock' => $stock,
                    'porEv' => (bool) $item->servicio_por_ev,
                    'total_comprometido' => 0,
                    'disponible' => $stock,
                    'eventos_count' => 0,
                    'detalles' => [],
                ];
            }
            $resumen[$sid]['total_comprometido'] += (float) $item->cantidad;
            if ($resumen[$sid]['stock'] !== null) {
                $resumen[$sid]['disponible'] = max(0, $resumen[$sid]['stock'] - $resumen[$sid]['total_comprometido']);
            }
            $resumen[$sid]['eventos_count']++;
            $resumen[$sid]['detalles'][] = [
                'cotizacion_codigo' => $item->cotizacion_codigo,
                'evento' => $item->evento_nombre,
                'cantidad' => (float) $item->cantidad,
                'fechas' => "Del {$item->fecha_ini} al {$item->fecha_fin}",
                'ventana' => "Montaje: {$item->fecha_montaje} / Desmontaje: {$item->fecha_desmontaje}",
                'fecha_liberacion' => $item->fecha_liberacion,
            ];
        }

        return response()->json([
            'fecha_solicitada_ini' => $fechaIni->toDateString(),
            'fecha_solicitada_fin' => $fechaFin->toDateString(),
            'ventana_montaje' => $ventanaIni,
            'ventana_desmontaje' => $ventanaFin,
            'comprometidos' => array_values($resumen),
        ]);
    }
}
