<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CotizacionHistorial;
use App\Models\NaturalezaJuridica;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::with(['tipoCliente', 'institucion', 'contactos'])
            ->withCount(['contactos', 'cotizaciones']);

        if ($request->has('tipo')) {
            $tipo = $request->query('tipo');
            if ($tipo === 'institucion' || $tipo == '1') {
                $query->where('tipo_cliente_id', 1);
            } elseif ($tipo === 'contacto' || $tipo == '2') {
                $query->where('tipo_cliente_id', 2);
            }
        }

        $clientes = $query->orderBy('id', 'desc')->get();
        return response()->json($clientes);
    }

    public function clienteInstituciones()
    {
        $clientes = Cliente::where('tipo_cliente_id', 1)
            ->with(['contactos'])
            ->withCount(['contactos', 'cotizaciones'])
            ->orderBy('nombre', 'asc')
            ->get();
        return response()->json($clientes);
    }

    public function clienteIntituciones()
    {
        return $this->clienteInstituciones();
    }

    public function clienteContactos()
    {
        $clientes = Cliente::where('tipo_cliente_id', 2)
            ->with(['institucion'])
            ->withCount('cotizaciones')
            ->orderBy('nombre', 'asc')
            ->get();
        return response()->json($clientes);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'ci_nit' => 'nullable|string|max:30',
            'nombre' => 'required|string|max:255',
            'correo' => 'nullable|email|max:255|unique:clientes,correo',
            'telefono' => 'nullable|string|max:30',
            'telefono_codigo' => 'nullable|string|max:10',
            'telefono_fijo' => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:500',
            'naturaleza_juridica_id' => 'nullable|integer|exists:naturalezas_juridicas,id',
            'tipo_cliente_id' => 'required|exists:tipo_clientes,id',
            'cliente_id' => 'nullable|exists:clientes,id',
        ]);

        $cliente = Cliente::create($validated);
        return response()->json([
            'message' => 'Cliente registrado exitosamente.',
            'cliente' => $cliente->load(['naturalezaJuridica', 'tipoCliente', 'institucion', 'contactos'])->loadCount(['contactos', 'cotizaciones']),
        ], 201);
    }

    public function show(Cliente $cliente)
    {
        return response()->json($cliente->load(['tipoCliente', 'institucion', 'contactos'])->loadCount(['contactos', 'cotizaciones']));
    }

    public function update(Request $request, Cliente $cliente)
    {
        $validated = $request->validate([
            'ci_nit' => 'nullable|string|max:30',
            'nombre' => 'required|string|max:255',
            'correo' => 'nullable|email|max:255|unique:clientes,correo,' . $cliente->id,
            'telefono' => 'nullable|string|max:30',
            'telefono_codigo' => 'nullable|string|max:10',
            'telefono_fijo' => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:500',
            'naturaleza_juridica_id' => 'nullable|integer|exists:naturalezas_juridicas,id',
            'tipo_cliente_id' => 'required|exists:tipo_clientes,id',
            'cliente_id' => 'nullable|exists:clientes,id',
        ]);

        $cliente->update($validated);
        return response()->json([
            'message' => 'Cliente actualizado exitosamente.',
            'cliente' => $cliente->fresh()->load(['tipoCliente', 'institucion', 'contactos'])->loadCount(['contactos', 'cotizaciones']),
        ]);
    }

    public function destroy(Cliente $cliente)
    {
        $cotizacionesCount = $cliente->cotizaciones()->count();
        if ($cotizacionesCount > 0) {
            return response()->json([
                'message' => "No es posible eliminar a '{$cliente->nombre}' porque figura en {$cotizacionesCount} cotización(es) registrada(s) en el sistema. Para mantener la validez legal del historial no se permite su eliminación; si ya no representa a la institución, puede desvincularlo."
            ], 422);
        }

        if ($cliente->tipo_cliente_id === 1 && $cliente->contactos()->count() > 0) {
            return response()->json([
                'message' => "No es posible eliminar la institución '{$cliente->nombre}' porque tiene {$cliente->contactos()->count()} responsable(s) asociado(s). Desvincule o reasigne los responsables primero."
            ], 422);
        }

        $nombre = $cliente->nombre;
        $cliente->delete();
        return response()->json([
            'message' => "El registro '{$nombre}' fue eliminado correctamente."
        ]);
    }

    public function cotizacionesTramite(Cliente $cliente)
    {
        $cotizaciones = $cliente->cotizaciones()
            ->with(['evento'])
            ->where('vencido', false)
            ->get();

        return response()->json([
            'total' => $cotizaciones->count(),
            'cotizaciones' => $cotizaciones->map(function ($cot) {
                return [
                    'id' => $cot->id,
                    'codigo' => $cot->codigo,
                    'correlativo' => $cot->correlativo,
                    'evento_nombre' => $cot->evento ? $cot->evento->descripcion : ($cot->descripcion ?: 'Sin evento asignado'),
                    'estado' => $cot->estado?->nombre,
                    'fecha_ini' => $cot->fecha_ini ? $cot->fecha_ini->format('d/m/Y') : null,
                    'fecha_fin' => $cot->fecha_fin ? $cot->fecha_fin->format('d/m/Y') : null,
                ];
            })
        ]);
    }

    public function desvincular(Request $request, Cliente $cliente)
    {
        $institucionId = $cliente->cliente_id;
        if (!$institucionId) {
            return response()->json([
                'message' => "El cliente '{$cliente->nombre}' no está vinculado a ninguna institución actualmente."
            ], 422);
        }

        $institucion = Cliente::find($institucionId);
        $institucionNombre = $institucion ? $institucion->nombre : 'la institución';

        $reasignarAId = $request->input('reasignar_a_cliente_id');
        $nuevoResponsable = null;

        if ($reasignarAId) {
            $nuevoResponsable = Cliente::where('id', $reasignarAId)
                ->where('cliente_id', $institucionId)
                ->first();

            if (!$nuevoResponsable) {
                return response()->json([
                    'message' => 'El responsable seleccionado para reasignar no pertenece a esta institución.'
                ], 422);
            }
        }

        DB::transaction(function () use ($cliente, $institucionId, $institucionNombre, $nuevoResponsable) {
            if ($nuevoResponsable) {
                $cotizaciones = $cliente->cotizaciones()
                    ->where('vencido', false)
                    ->get();

                foreach ($cotizaciones as $cot) {
                    $tieneInstitucion = $cot->clientes()->where('clientes.id', $institucionId)->exists();
                    if ($tieneInstitucion) {
                        // NO SE BORRA NI SE MODIFICA EL REGISTRO HISTÓRICO:
                        // La fila de la persona anterior se conserva en cotizacion_cliente con sus datos y timestamps intactos,
                        // marcándose únicamente estado = false (relevado/inactivo) para dar paso al nuevo responsable activo.
                        $cot->clientes()->updateExistingPivot($cliente->id, [
                            'estado' => false,
                            'updated_at' => now(),
                        ]);

                        // Se vincula al nuevo responsable con estado = true (activo)
                        if (!$cot->clientes()->where('clientes.id', $nuevoResponsable->id)->exists()) {
                            $cot->clientes()->attach($nuevoResponsable->id, [
                                'estado' => true,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        } else {
                            $cot->clientes()->updateExistingPivot($nuevoResponsable->id, [
                                'estado' => true,
                                'updated_at' => now(),
                            ]);
                        }

                        CotizacionHistorial::create([
                            'cotizacion_id' => $cot->id,
                            'user_id' => Auth::id(),
                            'accion' => 'Reasignación de responsable de contacto',
                            'motivo' => "Desvinculación de {$cliente->nombre} de {$institucionNombre}. Reasignado a {$nuevoResponsable->nombre}. Se conserva el registro anterior en el historial inmutable de la base de datos.",
                            'cambios' => [
                                'responsable_anterior' => [
                                    'id' => $cliente->id,
                                    'nombre' => $cliente->nombre,
                                    'ci_nit' => $cliente->ci_nit,
                                    'conservado_en_bd' => true
                                ],
                                'responsable_nuevo' => [
                                    'id' => $nuevoResponsable->id,
                                    'nombre' => $nuevoResponsable->nombre,
                                    'ci_nit' => $nuevoResponsable->ci_nit
                                ]
                            ]
                        ]);
                    }
                }
            }

            $cliente->cliente_id = null;
            $cliente->save();
        });

        $msg = "El contacto '{$cliente->nombre}' ha sido desvinculado de {$institucionNombre} exitosamente.";
        if ($nuevoResponsable) {
            $msg .= " Sus cotizaciones en trámite fueron reasignadas a '{$nuevoResponsable->nombre}'.";
        }

        return response()->json([
            'message' => $msg,
            'cliente' => $cliente->fresh()
        ]);
    }

    public function clienteInstitucionesContactos($id)
    {
        $clientes = Cliente::where('tipo_cliente_id', 2)
            ->where('cliente_id', $id)
            ->with('institucion')
            ->withCount('cotizaciones')
            ->orderBy('nombre', 'asc')
            ->get();
        return response()->json($clientes);
    }

    public function clienteIntitucionesContactos($id)
    {
        return $this->clienteInstitucionesContactos($id);
    }
    public function naturalezasJuridicas()
    {
        return response()->json(
            NaturalezaJuridica::where('activo', true)->orderBy('inciso')->get(['id', 'codigo', 'nombre'])
        );
    }

    /**
     * Naturalezas activas con los requisitos que cita la nota (solo lectura, para el diseñador de plantillas).
     */
    public function requisitosNaturalezas()
    {
        return response()->json(
            NaturalezaJuridica::with('requisitosLegales')->where('activo', true)->orderBy('inciso')->get()
                ->map(fn (NaturalezaJuridica $n) => ['id' => $n->id, 'codigo' => $n->codigo, 'nombre' => $n->nombre, ...$n->requisitosNota()])
        );
    }
}
