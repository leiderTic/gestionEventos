<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\Espacio;
use App\Models\EspacioEvento;
use App\Models\Tarifa;
use App\Models\Temporada;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EspacioController extends Controller
{
    public function index()
    {
        $espacios = Espacio::with(['tipoEspacio', 'bloque', 'tarifas.temporada', 'tarifas.evento', 'eventosDisponibles'])
            ->orderBy('id', 'asc')
            ->get();
        return response()->json($espacios);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'dias_max' => 'nullable|integer|min:0',
            'area_m2' => 'required|numeric|min:0',
            'aforo' => 'required|integer|min:0',
            'tipo_espacio_id' => 'required|exists:tipo_espacios,id',
            'bloque_id' => 'required|exists:bloques,id',
        ]);

        $espacio = Espacio::create([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'dias_max' => $request->dias_max ?? 0,
            'area_m2' => $request->area_m2,
            'aforo' => $request->aforo,
            'tipo_espacio_id' => $request->tipo_espacio_id,
            'bloque_id' => $request->bloque_id,
        ]);

        return response()->json(
            $espacio->load(['tipoEspacio', 'bloque', 'tarifas.temporada', 'tarifas.evento', 'eventosDisponibles']),
            201
        );
    }

    public function show(string $id)
    {
        $espacio = Espacio::with(['tipoEspacio', 'bloque', 'tarifas.temporada', 'tarifas.evento', 'eventosDisponibles'])->findOrFail($id);
        return response()->json($espacio);
    }

    public function update(Request $request, string $id)
    {
        $espacio = Espacio::findOrFail($id);

        $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'dias_max' => 'nullable|integer|min:0',
            'area_m2' => 'required|numeric|min:0',
            'aforo' => 'required|integer|min:0',
            'tipo_espacio_id' => 'required|exists:tipo_espacios,id',
            'bloque_id' => 'required|exists:bloques,id',
        ]);

        $espacio->update([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'dias_max' => $request->dias_max ?? 0,
            'area_m2' => $request->area_m2,
            'aforo' => $request->aforo,
            'tipo_espacio_id' => $request->tipo_espacio_id,
            'bloque_id' => $request->bloque_id,
        ]);

        return response()->json(
            $espacio->load(['tipoEspacio', 'bloque', 'tarifas.temporada', 'tarifas.evento', 'eventosDisponibles'])
        );
    }

    public function actualizarTarifas(Request $request, string $id)
    {
        $espacio = Espacio::findOrFail($id);

        // eventos: tipos de evento para los que se ofrece el espacio; tarifas: precio por día de cada uno en cada temporada
        $validated = $request->validate([
            'eventos' => 'present|array',
            'eventos.*.evento_id' => 'required|distinct|exists:eventos,id',
            'eventos.*.requiere_evaluacion' => 'boolean',
            'tarifas' => 'present|array',
            'tarifas.*.evento_id' => 'required|in:' . collect($request->input('eventos', []))->pluck('evento_id')->implode(','),
            'tarifas.*.temporada_id' => 'required|exists:temporadas,id',
            'tarifas.*.precio_dia' => 'required|numeric|gt:0',
        ], [
            'tarifas.*.evento_id.in' => 'Solo se registran tarifas de los tipos de evento disponibles.',
            'tarifas.*.precio_dia.required' => 'Ingrese el precio por día.',
            'tarifas.*.precio_dia.gt' => 'El precio por día debe ser mayor a cero.',
        ]);

        // Cada tipo de evento disponible lleva precio en todas las temporadas
        $temporadas = Temporada::count();
        $incompletos = collect($validated['eventos'])->pluck('evento_id')
            ->reject(fn($id) => collect($validated['tarifas'])->where('evento_id', $id)->pluck('temporada_id')->unique()->count() === $temporadas);
        if ($incompletos->isNotEmpty()) {
            return response()->json(['message' => 'Cada tipo de evento disponible necesita su precio en todas las temporadas.'], 422);
        }

        return DB::transaction(function () use ($validated, $espacio) {
            $disponibles = collect($validated['eventos'])->keyBy('evento_id');
            foreach ($disponibles as $eventoId => $item) {
                EspacioEvento::updateOrCreate(
                    ['espacio_id' => $espacio->id, 'evento_id' => $eventoId],
                    ['requiere_evaluacion' => (bool) ($item['requiere_evaluacion'] ?? false)]
                );
            }
            $retirados = $espacio->eventosDisponibles()->pluck('evento_id')
                ->merge($espacio->tarifas()->pluck('evento_id'))
                ->unique()->reject(fn($id) => $disponibles->has($id));
            foreach ($retirados as $eventoId) {
                $espacio->retirarEvento((int) $eventoId);
            }

            foreach ($validated['tarifas'] as $item) {
                Tarifa::updateOrCreate(
                    [
                        'espacio_id' => $espacio->id,
                        'evento_id' => $item['evento_id'],
                        'temporada_id' => $item['temporada_id'],
                    ],
                    [
                        'precio_dia' => $item['precio_dia'],
                    ]
                );
            }

            return response()->json(
                $espacio->load(['tipoEspacio', 'bloque', 'tarifas.temporada', 'tarifas.evento', 'eventosDisponibles'])
            );
        });
    }

    public function destroy(string $id)
    {
        $espacio = Espacio::findOrFail($id);
        $espacio->delete();

        return response()->json(['message' => 'Espacio eliminado correctamente']);
    }

    /**
     * Consulta qué espacios están ocupados en una ventana de fechas [fecha_ini - 1d, fecha_fin + 1d]
     * por cotizaciones que ya cuentan con reserva confirmada o garantía pagada.
     */
    public function disponibilidad(Request $request)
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

        // Buscamos cotizaciones confirmadas cuyos eventos se solapen con la ventana solicitada
        // Dos ventanas [A_ini, A_fin] y [B_ini, B_fin] se solapan si A_ini <= B_fin AND A_fin >= B_ini
        $ocupaciones = DB::table('cotizacion_tarifa as ct')
            ->join('tarifas as t', 'ct.tarifa_id', '=', 't.id')
            ->join('espacios as e', 't.espacio_id', '=', 'e.id')
            ->join('cotizaciones as c', 'ct.cotizacion_id', '=', 'c.id')
            ->leftJoin('eventos as ev', 'c.evento_id', '=', 'ev.id')
            ->whereNull('c.deleted_at')
            ->where('c.vencido', false)
            // Ocupa el espacio solo si UAF validó al menos el anticipo mínimo
            ->where(Cotizacion::condicionOcupacion('c'))
            ->where(function ($q) use ($ventanaIni, $ventanaFin) {
                // Solapamiento en PostgreSQL con fecha_ini - 1 día y fecha_fin + 1 día
                $q->whereRaw("(c.fecha_ini - INTERVAL '1 day')::date <= ?", [$ventanaFin])
                  ->whereRaw("(c.fecha_fin + INTERVAL '1 day')::date >= ?", [$ventanaIni]);
            })
            ->when($cotizacionId, function ($q) use ($cotizacionId) {
                $q->where('c.id', '!=', $cotizacionId);
            })
            ->select([
                't.espacio_id',
                'e.nombre as espacio_nombre',
                'c.id as cotizacion_id',
                'c.codigo as cotizacion_codigo',
                'c.descripcion as cotizacion_descripcion',
                'ev.descripcion as evento_nombre',
                'c.fecha_ini',
                'c.fecha_fin',
                DB::raw("(c.fecha_ini - INTERVAL '1 day')::date as fecha_montaje"),
                DB::raw("(c.fecha_fin + INTERVAL '1 day')::date as fecha_desmontaje"),
                DB::raw("COALESCE(r.estado, 'confirmada') as reserva_estado"),
            ])
            ->distinct()
            ->get();

        $espaciosOcupadosIds = $ocupaciones->pluck('espacio_id')->unique()->values()->all();

        return response()->json([
            'fecha_solicitada_ini' => $fechaIni->toDateString(),
            'fecha_solicitada_fin' => $fechaFin->toDateString(),
            'ventana_montaje' => $ventanaIni,
            'ventana_desmontaje' => $ventanaFin,
            'espacios_ocupados_ids' => $espaciosOcupadosIds,
            'ocupaciones' => $ocupaciones,
        ]);
    }

    /**
     * Endpoint para el Calendario General de Ocupación de Espacios.
     * Devuelve todos los espacios comprometidos en un rango de fechas (o mes/año)
     * por eventos confirmados o con garantía pagada.
     */
    public function calendario(Request $request)
    {
        $request->validate([
            'mes' => 'nullable|integer|min:1|max:12',
            'anio' => 'nullable|integer|min:2020|max:2050',
            'fecha_desde' => 'nullable|date',
            'fecha_hasta' => 'nullable|date|after_or_equal:fecha_desde',
            'espacio_id' => 'nullable|integer',
            'bloque_id' => 'nullable|integer',
        ]);

        if ($request->filled('fecha_desde') && $request->filled('fecha_hasta')) {
            $fechaDesde = Carbon::parse($request->fecha_desde)->toDateString();
            $fechaHasta = Carbon::parse($request->fecha_hasta)->toDateString();
        } else {
            $anio = (int) ($request->anio ?? Carbon::now()->year);
            $mes = (int) ($request->mes ?? Carbon::now()->month);
            // Tomamos una ventana amplia que incluya días del mes anterior y siguiente para la grilla visual
            $startOfMonth = Carbon::createFromDate($anio, $mes, 1)->startOfMonth();
            $fechaDesde = $startOfMonth->copy()->subDays(7)->toDateString();
            $fechaHasta = $startOfMonth->copy()->endOfMonth()->addDays(7)->toDateString();
        }

        $query = Cotizacion::with([
            'tarifas.espacio.bloque',
            'evento',
            'clientes',
            'estado',
            'documentos.acta.condiciones',
        ])
        ->whereNull('deleted_at')
        ->where('vencido', false)
        // De montaje a desmontaje (Acta, si no la nota de arrendamiento)
        ->ocupacionCruza($fechaDesde, $fechaHasta);

        if ($request->filled('espacio_id')) {
            $espacioId = (int) $request->espacio_id;
            $query->whereHas('tarifas.espacio', fn($e) => $e->where('id', $espacioId));
        }

        if ($request->filled('bloque_id')) {
            $bloqueId = (int) $request->bloque_id;
            $query->whereHas('tarifas.espacio', fn($e) => $e->where('bloque_id', $bloqueId));
        }

        $cotizaciones = $query->orderBy('fecha_ini')->get();
        // Reservadas: UAF validó al menos el anticipo mínimo (las demás aún no bloquean el espacio)
        $reservadas = Cotizacion::whereIn('id', $cotizaciones->pluck('id'))
            ->where(Cotizacion::condicionOcupacion('cotizaciones'))
            ->pluck('id')
            ->flip();
        // El calendario lo ven todos; el expediente solo quien puede abrirlo (Cotizacion::scopeVisiblePara)
        $abribles = Cotizacion::whereIn('id', $cotizaciones->pluck('id'))
            ->visiblePara($request->user())
            ->pluck('id')
            ->flip();

        $eventos = [];
        foreach ($cotizaciones as $c) {
            $periodo = $c->periodoOcupacion();
            if ($periodo['montaje'] > $fechaHasta || $periodo['desmontaje'] < $fechaDesde) {
                continue;
            }
            $clientePrincipal = $c->clientes->whereNull('cliente_id')->first() ?? $c->clientes->first();
            $contacto = $c->clientes->whereNotNull('cliente_id')->first();

            $espaciosUnicos = $c->tarifas->map(fn($t) => $t->espacio)->filter()->unique('id');

            $fechaIni = Carbon::parse($c->fecha_ini)->toDateString();
            $fechaFin = Carbon::parse($c->fecha_fin)->toDateString();

            foreach ($espaciosUnicos as $esp) {
                // Filtro individual si se especificó espacio_id
                if ($request->filled('espacio_id') && $esp->id != $request->espacio_id) {
                    continue;
                }
                // Filtro individual si se especificó bloque_id
                if ($request->filled('bloque_id') && $esp->bloque_id != $request->bloque_id) {
                    continue;
                }

                $eventos[] = [
                    'id' => "cot-{$c->id}-esp-{$esp->id}",
                    'cotizacion_id' => $c->id,
                    'cotizacion_codigo' => $c->codigo,
                    'cotizacion_descripcion' => $c->descripcion,
                    'tipo_evento' => $c->evento?->descripcion ?? 'Evento',
                    'cliente' => $clientePrincipal?->nombre ?? 'Cliente',
                    'contacto' => $contacto?->nombre,
                    'contacto_telefono' => $contacto?->telefono ?? $clientePrincipal?->telefono,
                    'espacio_id' => $esp->id,
                    'espacio_nombre' => $esp->nombre,
                    'bloque_id' => $esp->bloque_id,
                    'bloque_nombre' => $esp->bloque?->descripcion,
                    'bloque_color' => $esp->bloque?->color,
                    'fecha_ini' => $fechaIni,
                    'fecha_fin' => $fechaFin,
                    'fecha_montaje' => $periodo['montaje'],
                    'fecha_desmontaje' => $periodo['desmontaje'],
                    'estado_codigo' => $c->estado?->codigo,
                    'estado_nombre' => $c->estado?->nombre,
                    'reservada' => $reservadas->has($c->id),
                    'puede_abrir' => $abribles->has($c->id),
                ];
            }
        }

        return response()->json([
            'rango' => [
                'desde' => $fechaDesde,
                'hasta' => $fechaHasta,
            ],
            'total_eventos' => count($eventos),
            'eventos' => $eventos,
        ]);
    }
}
