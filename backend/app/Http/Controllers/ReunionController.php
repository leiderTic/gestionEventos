<?php

namespace App\Http\Controllers;

use App\Models\Reunion;
use App\Models\Cotizacion;
use App\Models\Acta;
use App\Models\ActaActividadTipo;
use App\Models\ActaAgendaItem;
use App\Models\PlantillaDocumento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReunionController extends Controller
{
    /**
     * Listado de reuniones por cotización.
     */
    public function index($cotizacionId)
    {
        $reuniones = Reunion::with(['modalidad', 'acta', 'user'])
            ->where('cotizacion_id', $cotizacionId)
            ->orderBy('fecha', 'desc')
            ->orderBy('hora', 'desc')
            ->get();

        return response()->json($reuniones);
    }

    /**
     * Registrar una nueva reunión.
     */
    public function store(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);

        $request->validate([
            'fecha' => 'required|date',
            'hora' => 'required',
            'modalidad_id' => 'required|exists:modalidades,id',
            'observaciones' => 'nullable|string',
        ]);

        $reunion = Reunion::create([
            'cotizacion_id' => $cotizacion->id,
            'user_id' => Auth::id() ?? 1,
            'fecha' => $request->fecha,
            'hora' => $request->hora,
            'modalidad_id' => $request->modalidad_id,
            'observaciones' => $request->observaciones,
            'estado' => 'Programada'
        ]);

        return response()->json($reunion->load('modalidad'), 201);
    }

    /**
     * Obtener datos prellenados y catálogos normalizados para el Acta de Reunión Operativa.
     */
    public function obtenerActaDatos($reunionId)
    {
        $reunion = Reunion::with([
            'cotizacion.evento',
            'cotizacion.clientes.institucion',
            'cotizacion.tarifas.espacio',
            'acta.agendaDetalles',
            'acta.condiciones',
            'acta.asistentes',
            'user',
        ])->findOrFail($reunionId);

        $cotizacion = $reunion->cotizacion;
        $cliente = $cotizacion->clientes->first();
        $espacios = $cotizacion->tarifas
            ->map(fn($t) => $t->espacio?->nombre)
            ->filter()
            ->unique()
            ->implode(', ');

        $organizador = $cliente?->institucion?->nombre
            ? "{$cliente->institucion->nombre}" . ($cliente->nombre ? " ({$cliente->nombre})" : '')
            : ($cliente?->nombre ?? '');

        $contactoParts = array_filter([
            $cliente?->telefono ?? $cliente?->celular ?? null,
            $cliente?->email ?? null,
        ]);

        $fechaIni = $cotizacion->fecha_ini ? \Carbon\Carbon::parse($cotizacion->fecha_ini)->format('d/m/Y') : '';
        $fechaFin = $cotizacion->fecha_fin ? \Carbon\Carbon::parse($cotizacion->fecha_fin)->format('d/m/Y') : '';
        $fechaEvento = ($fechaIni && $fechaFin && $fechaIni !== $fechaFin) ? "{$fechaIni} al {$fechaFin}" : $fechaIni;

        $agendaCatalogo = ActaAgendaItem::where('activo', true)->orderBy('orden')->get();
        $actividadesCatalogo = ActaActividadTipo::where('activo', true)->orderBy('orden')->get();
        $plantilla = PlantillaDocumento::where('codigo', 'ACTA_REUNION_OPERATIVA')->first();

        $acta = $reunion->acta;

        $agendaDetalles = $acta && $acta->agendaDetalles->isNotEmpty()
            ? $acta->agendaDetalles->map(fn($d) => [
                'agenda_item_id' => $d->agenda_item_id,
                'orden' => $d->orden,
                'detalle_texto' => $d->detalle_texto,
                'detalle_adicional' => $d->detalle_adicional ?? '',
            ])->values()
            : $agendaCatalogo->map(fn($item) => [
                'agenda_item_id' => $item->id,
                'orden' => $item->orden,
                'detalle_texto' => $item->detalle,
                'detalle_adicional' => '',
                'requiere_detalle_extra' => (bool) $item->requiere_detalle_extra,
            ])->values();

        $condiciones = $acta && $acta->condiciones->isNotEmpty()
            ? $acta->condiciones->map(fn($c) => [
                'actividad_tipo_id' => $c->actividad_tipo_id,
                'orden' => $c->orden,
                'actividad_nombre' => $c->actividad_nombre,
                'fecha' => $c->fecha ?? '',
                'hora_inicio' => $c->hora_inicio ?? '',
                'hora_conclusion' => $c->hora_conclusion ?? '',
            ])->values()
            : $actividadesCatalogo->map(fn($act) => [
                'actividad_tipo_id' => $act->id,
                'orden' => $act->orden,
                'actividad_nombre' => $act->nombre,
                'fecha' => '',
                'hora_inicio' => '',
                'hora_conclusion' => '',
            ])->values();

        $asistentesOrg = $acta && $acta->asistentes->where('tipo', 'ORGANIZADOR')->isNotEmpty()
            ? $acta->asistentes->where('tipo', 'ORGANIZADOR')->values()->map(fn($a) => [
                'nombre' => $a->nombre,
                'cargo_entidad' => $a->cargo_entidad ?? '',
                'telefono' => $a->telefono ?? '',
            ])
            : collect([[
                'nombre' => $cliente?->nombre ?? '',
                'cargo_entidad' => $cliente?->institucion?->nombre ?? 'Organizador',
                'telefono' => $cliente?->telefono ?? $cliente?->celular ?? '',
            ]]);

        $asistentesCfcm = $acta && $acta->asistentes->where('tipo', 'CFCM')->isNotEmpty()
            ? $acta->asistentes->where('tipo', 'CFCM')->values()->map(fn($a) => [
                'nombre' => $a->nombre,
                'cargo_entidad' => $a->cargo_entidad ?? '',
                'telefono' => $a->telefono ?? '',
            ])
            : collect([[
                'nombre' => Auth::user()?->name ?? $reunion->user?->name ?? '',
                'cargo_entidad' => 'CFCM - Comercialización',
                'telefono' => '',
            ]]);

        return response()->json([
            'reunion' => [
                'id' => $reunion->id,
                'cotizacion_id' => $reunion->cotizacion_id,
                'fecha' => $reunion->fecha,
                'hora' => $reunion->hora ? substr($reunion->hora, 0, 5) : '10:00',
                'estado' => $reunion->estado,
            ],
            'plantilla' => array_merge(
                $plantilla?->contenido_estatico ?? [],
                $plantilla?->parametros_default ?? [],
                ['titulo' => $plantilla?->titulo ?? 'Acta de Reunión Operativa']
            ),
            'info_general' => [
                'nombre_evento' => $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?: '---'),
                'tipo_evento' => $cotizacion->evento?->descripcion ?? '---',
                'fecha_evento' => $fechaEvento ?: '---',
                'lugar_evento' => $espacios ?: 'Campo Ferial Chuquiago Marka',
                'organizador' => $organizador ?: '---',
                'contacto_evento' => implode(' · ', $contactoParts) ?: '---',
            ],
            'acta' => $acta ? [
                'id' => $acta->id,
                'hora_inicio' => $acta->hora_inicio ?: ($reunion->hora ? substr($reunion->hora, 0, 5) : '10:00'),
                'hora_fin' => $acta->hora_fin ?? '',
                'lugar' => $acta->lugar ?: 'CFCM',
                'acuerdos_observaciones' => $acta->acuerdos_observaciones ?? '',
                'pdf_firmado_path' => $acta->pdf_firmado_path ?? $acta->archivo_path,
                'bloqueado' => (bool) ($acta->bloqueado || !empty($acta->pdf_firmado_path)),
            ] : [
                'id' => null,
                'hora_inicio' => $reunion->hora ? substr($reunion->hora, 0, 5) : '10:00',
                'hora_fin' => '',
                'lugar' => 'CFCM',
                'acuerdos_observaciones' => $reunion->observaciones ?? '',
                'pdf_firmado_path' => null,
                'bloqueado' => false,
            ],
            'agenda_detalles' => $agendaDetalles,
            'condiciones' => $condiciones,
            'asistentes_organizador' => $asistentesOrg,
            'asistentes_cfcm' => $asistentesCfcm,
        ]);
    }

    /**
     * Guardar Acta de Reunión Operativa estructurada (Maestro + Detalles).
     */
    public function guardarActaEstructurada(Request $request, $reunionId)
    {
        $reunion = Reunion::with('acta')->findOrFail($reunionId);

        if ($reunion->acta && ($reunion->acta->bloqueado || !empty($reunion->acta->pdf_firmado_path))) {
            return response()->json([
                'message' => 'El Acta de Reunión Operativa ya cuenta con PDF firmado y está bloqueada.',
            ], 422);
        }

        $validated = $request->validate([
            'fecha' => 'nullable|date',
            'hora_inicio' => 'required|string|max:15',
            'hora_fin' => 'nullable|string|max:15',
            'lugar' => 'required|string|max:150',
            'acuerdos_observaciones' => 'nullable|string',
            'agenda_detalles' => 'required|array|min:1',
            'agenda_detalles.*.agenda_item_id' => 'nullable|exists:acta_agenda_items,id',
            'agenda_detalles.*.detalle_texto' => 'required|string',
            'agenda_detalles.*.detalle_adicional' => 'nullable|string',
            'condiciones' => 'required|array|min:1',
            'condiciones.*.actividad_tipo_id' => 'nullable|exists:acta_actividades_tipo,id',
            'condiciones.*.actividad_nombre' => 'required|string|max:255',
            'condiciones.*.fecha' => 'nullable|string|max:60',
            'condiciones.*.hora_inicio' => 'nullable|string|max:20',
            'condiciones.*.hora_conclusion' => 'nullable|string|max:20',
            'asistentes_organizador' => 'nullable|array',
            'asistentes_organizador.*.nombre' => 'nullable|string|max:150',
            'asistentes_organizador.*.cargo_entidad' => 'nullable|string|max:150',
            'asistentes_organizador.*.telefono' => 'nullable|string|max:40',
            'asistentes_cfcm' => 'nullable|array',
            'asistentes_cfcm.*.nombre' => 'nullable|string|max:150',
            'asistentes_cfcm.*.cargo_entidad' => 'nullable|string|max:150',
            'asistentes_cfcm.*.telefono' => 'nullable|string|max:40',
        ]);

        return DB::transaction(function () use ($reunion, $validated) {
            if (!empty($validated['fecha'])) {
                $reunion->fecha = $validated['fecha'];
                $reunion->hora = $validated['hora_inicio'];
                $reunion->save();
            }

            $acta = Acta::updateOrCreate(
                ['reunion_id' => $reunion->id],
                [
                    'hora_inicio' => trim($validated['hora_inicio']),
                    'hora_fin' => isset($validated['hora_fin']) ? trim($validated['hora_fin']) : null,
                    'lugar' => trim($validated['lugar']),
                    'acuerdos_observaciones' => isset($validated['acuerdos_observaciones']) ? trim($validated['acuerdos_observaciones']) : null,
                    'resumen_acuerdos' => isset($validated['acuerdos_observaciones']) ? trim($validated['acuerdos_observaciones']) : null,
                    'user_id' => Auth::id(),
                ]
            );

            $acta->agendaDetalles()->delete();
            foreach ($validated['agenda_detalles'] as $idx => $item) {
                $acta->agendaDetalles()->create([
                    'agenda_item_id' => $item['agenda_item_id'] ?? null,
                    'orden' => $idx + 1,
                    'detalle_texto' => trim($item['detalle_texto']),
                    'detalle_adicional' => isset($item['detalle_adicional']) ? trim($item['detalle_adicional']) : null,
                ]);
            }

            $acta->condiciones()->delete();
            foreach ($validated['condiciones'] as $idx => $cond) {
                $acta->condiciones()->create([
                    'actividad_tipo_id' => $cond['actividad_tipo_id'] ?? null,
                    'orden' => $idx + 1,
                    'actividad_nombre' => trim($cond['actividad_nombre']),
                    'fecha' => isset($cond['fecha']) ? trim($cond['fecha']) : null,
                    'hora_inicio' => isset($cond['hora_inicio']) ? trim($cond['hora_inicio']) : null,
                    'hora_conclusion' => isset($cond['hora_conclusion']) ? trim($cond['hora_conclusion']) : null,
                ]);
            }

            $acta->asistentes()->delete();
            foreach ($validated['asistentes_organizador'] ?? [] as $idx => $asist) {
                if (empty(trim($asist['nombre'] ?? ''))) continue;
                $acta->asistentes()->create([
                    'tipo' => 'ORGANIZADOR',
                    'orden' => $idx + 1,
                    'nombre' => trim($asist['nombre']),
                    'cargo_entidad' => isset($asist['cargo_entidad']) ? trim($asist['cargo_entidad']) : null,
                    'telefono' => isset($asist['telefono']) ? trim($asist['telefono']) : null,
                ]);
            }
            foreach ($validated['asistentes_cfcm'] ?? [] as $idx => $asist) {
                if (empty(trim($asist['nombre'] ?? ''))) continue;
                $acta->asistentes()->create([
                    'tipo' => 'CFCM',
                    'orden' => $idx + 1,
                    'nombre' => trim($asist['nombre']),
                    'cargo_entidad' => isset($asist['cargo_entidad']) ? trim($asist['cargo_entidad']) : null,
                    'telefono' => isset($asist['telefono']) ? trim($asist['telefono']) : null,
                ]);
            }

            $reunion->update(['estado' => 'Realizada']);

            return response()->json([
                'message' => 'Acta de Reunión Operativa guardada exitosamente.',
                'acta' => $acta->load(['agendaDetalles', 'condiciones', 'asistentes']),
            ]);
        });
    }

    /**
     * Subir acta de reunión (PDF firmado o escaneado).
     */
    public function subirActa(Request $request, $reunionId)
    {
        $reunion = Reunion::findOrFail($reunionId);

        $request->validate([
            'acta' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'resumen_acuerdos' => 'nullable|string'
        ]);

        if ($request->hasFile('acta')) {
            $path = $request->file('acta')->store("expedientes/{$reunion->cotizacion_id}/reuniones", 'public');

            $acta = Acta::updateOrCreate(
                ['reunion_id' => $reunion->id],
                [
                    'archivo_path' => $path,
                    'pdf_firmado_path' => $path,
                    'bloqueado' => true,
                    'resumen_acuerdos' => $request->resumen_acuerdos
                ]
            );

            $reunion->update(['estado' => 'Realizada']);

            return response()->json($acta, 201);
        }

        return response()->json(['message' => 'No se subió ningún archivo'], 400);
    }
}
