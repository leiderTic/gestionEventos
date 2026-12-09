<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\DocumentosDeCotizacion;
use App\Models\Cargo;
use App\Models\Cotizacion;
use App\Models\CotizacionDocumento;
use App\Models\ElementoLogistica;
use App\Models\Estado;
use App\Models\EstadoPago;
use App\Models\Pago;
use App\Models\PlantillaDocumento;
use App\Models\User;
use App\Support\NumeroLiteral;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Montaje y desmontaje, última etapa del expediente (Comercial). Sus documentos se registran en orden: cada uno exige
 * el anterior firmado (o subido, las actas). Logística, Nota a Seguridad y Registro de vehículos se entregan en Word
 * (formulario a la izquierda, vista previa a la derecha) y su PDF firmado se sube por el genérico
 * documentos/{tipo}/subir-firmado; las actas de entrega y devolución solo se suben en PDF. El Informe de Cierre (Word)
 * es el último: al subirlo firmado el expediente pasa a Concluido (TIPOS_DOCUMENTO['INFORME_CIERRE']['al_firmar']).
 */
class MontajeDesmontajeController extends Controller
{
    use DocumentosDeCotizacion;

    /** Orden de los documentos de la etapa (regla de negocio: cada uno habilita el siguiente). */
    public const SECUENCIA = ['LOGISTICA_EVENTO', 'NOTA_SEGURIDAD', 'REGISTRO_VEHICULOS', 'ACTA_ENTREGA', 'ACTA_DEVOLUCION', 'INFORME_CIERRE'];

    /** Actas que solo se suben en PDF (slug de la ruta → codigo_tipo) y su nombre (no tienen plantilla). */
    private const ACTAS = ['entrega' => 'ACTA_ENTREGA', 'devolucion' => 'ACTA_DEVOLUCION'];
    private const TITULOS_ACTAS = ['ACTA_ENTREGA' => 'Acta de Entrega', 'ACTA_DEVOLUCION' => 'Acta de Devolución'];

    /** Actividades del Acta (por su `codigo`) de las que salen los horarios de la Logística. */
    private const CONDICIONES_LOGISTICA = [
        'evento' => 'DESARROLLO_EVENTO',
        'montaje' => 'MONTAJE',
        'desmontaje' => 'DESMONTAJE',
        'organizadores' => 'INGRESO_ORGANIZADORES',
        'publico' => 'INGRESO_PUBLICO',
    ];

    private const MENSAJES = [
        ...DocumentoCotizacionController::MENSAJES_VALIDACION,
        'boolean' => 'Seleccione una opción.',
        'integer' => 'Ingrese un número entero.',
        'min' => 'No puede ser menor a :min.',
        'array' => 'Formato inválido.',
        'distinct' => 'Está repetido.',
        'in' => 'Opción no válida.',
        'date_format' => 'Ingrese una hora válida (HH:MM).',
        'after_or_equal' => 'No puede ser anterior a la fecha de inicio.',
        'required_with' => 'Complete también este campo.',
        'horarios.required' => 'Agregue al menos un horario.',
        'vehiculos.required' => 'Agregue al menos un vehículo.',
        'vehiculos.*.placa.regex' => 'Solo letras, números y guiones.',
        'between' => 'Debe estar entre :min y :max.',
        'evaluaciones.size' => 'Califique todas las preguntas.',
        'archivo.mimes' => 'El acta debe ser un PDF.',
        'archivo.max' => 'El PDF no puede superar 10 MB.',
    ];

    /**
     * Estado de cada documento de la etapa en su orden: el registrado, si está completo (firmado o subido) y si ya
     * se puede registrar (el anterior está completo).
     */
    public function pasos($cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);
        $documentos = $this->documentosDeEtapa($cotizacion);
        $titulos = PlantillaDocumento::whereIn('codigo', self::SECUENCIA)->pluck('titulo', 'codigo')->all() + self::TITULOS_ACTAS;

        $anteriorCompleto = true;
        $pasos = [];
        foreach (self::SECUENCIA as $codigo) {
            $doc = $documentos->get($codigo);
            $completo = (bool) $doc?->pdf_firmado_path;
            // Un documento sin firmar solo lo ve quien lo registró (aislamiento de la §5)
            $visible = $doc && ($completo || (int) $doc->usuario_id === (int) Auth::id());
            $pasos[] = [
                'codigo' => $codigo,
                'titulo' => $titulos[$codigo] ?? $codigo,
                'formato' => in_array($codigo, self::ACTAS, true) ? 'pdf' : 'docx',
                'documento' => $visible ? $doc->only(['id', 'codigo_tipo', 'cite', 'fecha', 'usuario_id', 'pdf_firmado_path', 'fecha_firma', 'bloqueado']) : null,
                'completo' => $completo,
                'habilitado' => $anteriorCompleto,
            ];
            $anteriorCompleto = $completo;
        }

        return response()->json([
            'en_etapa' => $cotizacion->estaEn(Estado::MONTAJE_DESMONTAJE),
            'es_propietario' => $cotizacion->esPropietario(Auth::user()),
            'pasos' => $pasos,
        ]);
    }

    // ---------------------------------------------------------------- Logística interna del evento

    public function formularioLogistica($cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);
        $doc = $this->documentoDe($cotizacion, 'LOGISTICA_EVENTO');
        $doc?->load('logistica.elementos');
        $logistica = $doc?->logistica;
        $snapshot = $doc?->snapshot_datos ?? [];
        $elementos = ElementoLogistica::where('activo', true)->orderBy('orden')->get(['id', 'codigo', 'nombre']);
        $cantidades = $logistica?->elementos->pluck('cantidad', 'elemento_logistica_id') ?? collect();
        $fechaHora = fn($f) => $f ? Carbon::parse($f)->format('Y-m-d H:i') : null;

        return response()->json([
            ...$this->respuestaFormulario($cotizacion, $doc, 'LOGISTICA_EVENTO', fn() => $this->datosLogistica($cotizacion), $snapshot['firmantes'] ?? $this->firmantesLogistica()),
            'elementos' => $elementos,
            'valores_defecto' => [
                'fecha' => $this->fechaDoc($doc),
                'cite' => $doc?->cite ?? '',
                'registro_difusion' => (bool) $logistica?->registro_difusion,
                'paneleria' => $logistica?->paneleria ?? '',
                'parqueo_desde' => $fechaHora($logistica?->parqueo_desde),
                'parqueo_hasta' => $fechaHora($logistica?->parqueo_hasta),
                'accesos' => $logistica?->accesos ?? '',
                'elementos' => $elementos->map(fn($e) => ['elemento_logistica_id' => $e->id, 'cantidad' => (int) ($cantidades[$e->id] ?? 0)])->values(),
            ],
        ]);
    }

    public function guardarLogistica(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);
        if ($bloqueo = $this->controlRegistro($cotizacion, 'LOGISTICA_EVENTO')) {
            return $bloqueo;
        }

        $validated = $request->validate([
            'fecha' => 'required|date',
            'cite' => 'required|string|max:80',
            'registro_difusion' => 'required|boolean',
            'paneleria' => 'nullable|string|max:255',
            'parqueo_desde' => 'nullable|required_with:parqueo_hasta|date',
            'parqueo_hasta' => 'nullable|required_with:parqueo_desde|date|after_or_equal:parqueo_desde',
            'accesos' => 'required|string|max:255',
            'elementos' => 'present|array',
            'elementos.*.elemento_logistica_id' => 'required|integer|distinct|exists:elementos_logistica,id',
            'elementos.*.cantidad' => 'required|integer|min:0|max:999',
            'html_canvas' => 'required|string',
        ], self::MENSAJES);

        $nombres = ElementoLogistica::whereIn('id', collect($validated['elementos'])->pluck('elemento_logistica_id'))->pluck('nombre', 'id');

        $doc = DB::transaction(function () use ($cotizacion, $validated, $nombres) {
            $doc = $this->guardarDocumento($cotizacion, 'LOGISTICA_EVENTO', [
                'fecha' => $validated['fecha'],
                'cite' => trim($validated['cite']),
            ], $this->datosLogistica($cotizacion), $this->firmantesLogistica(), $validated['html_canvas']);

            $logistica = $doc->logistica()->updateOrCreate([], [
                'registro_difusion' => $validated['registro_difusion'],
                'paneleria' => trim((string) ($validated['paneleria'] ?? '')) ?: null,
                'parqueo_desde' => $validated['parqueo_desde'] ?? null,
                'parqueo_hasta' => $validated['parqueo_hasta'] ?? null,
                'accesos' => mb_strtoupper(trim($validated['accesos'])),
            ]);
            // Solo los elementos que se entregan (cantidad > 0)
            $logistica->elementos()->delete();
            foreach ($validated['elementos'] as $e) {
                if ((int) $e['cantidad'] > 0) {
                    $logistica->elementos()->create([
                        'elemento_logistica_id' => $e['elemento_logistica_id'],
                        'nombre' => $nombres[$e['elemento_logistica_id']],
                        'cantidad' => $e['cantidad'],
                    ]);
                }
            }

            return $doc;
        });

        return response()->json(['message' => 'Logística Interna del Evento guardada exitosamente.', 'documento' => $doc]);
    }

    /** Orden tomada por: quien registra; Jefe de Unidad: el titular vigente. */
    private function firmantesLogistica(): array
    {
        return [
            'orden_tomada_por' => Auth::user()->name,
            'jefe_unidad' => Cargo::titular(Cargo::JEFE_UNIDAD)?->name ?? '',
        ];
    }

    /** Datos del expediente que cita la Logística (verde en el formato oficial). */
    private function datosLogistica(Cotizacion $cotizacion): array
    {
        $condiciones = $this->condicionesActa($cotizacion);
        $c = fn(string $clave) => $condiciones->get(self::CONDICIONES_LOGISTICA[$clave]);
        $evento = $c('evento');

        return [
            ...$this->datosComunes($cotizacion),
            'fecha_evento_texto' => $evento ? $this->fechasCondicion($evento) : $this->rangoFechas($cotizacion->fecha_ini, $cotizacion->fecha_fin),
            'hora_evento_inicio' => $this->hora($evento?->hora_inicio),
            'hora_evento_fin' => $this->hora($evento?->hora_conclusion),
            'montaje_texto' => $this->rangoHoras($c('montaje')),
            'desmontaje_texto' => $this->rangoHoras($c('desmontaje')),
            'ingreso_organizadores_texto' => $this->momento($c('organizadores'), 'inicio'),
            'salida_organizadores_texto' => $this->momento($c('organizadores'), 'fin'),
            'apertura_puertas_texto' => $this->momento($c('publico'), 'inicio'),
            'cierre_puertas_texto' => $this->momento($c('publico'), 'fin'),
        ];
    }

    // ---------------------------------------------------------------- Nota Interna a Seguridad

    public function formularioSeguridad($cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);
        $doc = $this->documentoDe($cotizacion, 'NOTA_SEGURIDAD');
        $doc?->load('horariosSeguridad');
        $snapshot = $doc?->snapshot_datos ?? [];
        $hora = fn($h) => $this->hora($h);
        $fecha = fn($f) => $f ? Carbon::parse($f)->format('Y-m-d') : null;

        $horarios = $doc?->horariosSeguridad->isNotEmpty()
            ? $doc->horariosSeguridad->map(fn($h) => [
                'codigo_actividad' => $h->codigo_actividad,
                'ambiente' => $h->ambiente,
                'fecha_desde' => $fecha($h->fecha_desde),
                'fecha_hasta' => $fecha($h->fecha_hasta),
                'lugar_acceso' => $h->lugar_acceso,
                'hora_ingreso' => $hora($h->hora_ingreso),
                'hora_salida' => $hora($h->hora_salida),
            ])->values()->all()
            : $this->horariosPrecargados($cotizacion);

        return response()->json([
            ...$this->respuestaFormulario($cotizacion, $doc, 'NOTA_SEGURIDAD', fn() => $this->datosSeguridad($cotizacion), $snapshot['firmantes'] ?? $this->firmantesSeguridad()),
            'valores_defecto' => [
                'fecha' => $this->fechaDoc($doc),
                'cite' => $doc?->cite ?? '',
                'moscas' => $doc?->moscas ?? User::moscas(Cargo::titular(Cargo::JEFE_UNIDAD), Auth::user()),
                'horarios' => $horarios,
            ],
        ]);
    }

    public function guardarSeguridad(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);
        if ($bloqueo = $this->controlRegistro($cotizacion, 'NOTA_SEGURIDAD')) {
            return $bloqueo;
        }

        $grupos = collect($this->plantilla('NOTA_SEGURIDAD')?->contenido_estatico['grupos_horarios'] ?? [])->keyBy('codigo');

        $validated = $request->validate([
            'fecha' => 'required|date',
            'cite' => 'required|string|max:80',
            'moscas' => 'nullable|string|max:80',
            'horarios' => 'required|array|min:1',
            'horarios.*.codigo_actividad' => 'required|string|in:' . $grupos->keys()->implode(','),
            'horarios.*.ambiente' => 'required|string|max:255',
            'horarios.*.fecha_desde' => 'required|date',
            'horarios.*.fecha_hasta' => 'nullable|date|after_or_equal:horarios.*.fecha_desde',
            'horarios.*.lugar_acceso' => 'required|string|max:255',
            'horarios.*.hora_ingreso' => 'required|date_format:H:i',
            'horarios.*.hora_salida' => 'required|date_format:H:i',
            'html_canvas' => 'required|string',
        ], self::MENSAJES);

        $firmantes = $this->firmantesSeguridad();
        if (!$firmantes['destinatario_nombre']) {
            return response()->json(['message' => 'Registre en Usuarios al titular del cargo Jefe de Seguridad: es el destinatario de la nota.'], 422);
        }

        $doc = DB::transaction(function () use ($cotizacion, $validated, $grupos, $firmantes) {
            $doc = $this->guardarDocumento($cotizacion, 'NOTA_SEGURIDAD', [
                'fecha' => $validated['fecha'],
                'cite' => trim($validated['cite']),
                'moscas' => mb_strtoupper(trim((string) ($validated['moscas'] ?? ''))) ?: null,
            ], $this->datosSeguridad($cotizacion), $firmantes, $validated['html_canvas']);

            // Grupo y actividad: copia del texto de la plantilla (no del cliente)
            $doc->horariosSeguridad()->delete();
            foreach (array_values($validated['horarios']) as $i => $h) {
                $grupo = $grupos[$h['codigo_actividad']];
                $doc->horariosSeguridad()->create([
                    'orden' => $i + 1,
                    'codigo_actividad' => $h['codigo_actividad'],
                    'grupo' => $grupo['titulo'],
                    'actividad' => $grupo['actividad'],
                    'ambiente' => trim($h['ambiente']),
                    'fecha_desde' => $h['fecha_desde'],
                    'fecha_hasta' => $h['fecha_hasta'] ?? null,
                    'lugar_acceso' => trim($h['lugar_acceso']),
                    'hora_ingreso' => $h['hora_ingreso'],
                    'hora_salida' => $h['hora_salida'],
                ]);
            }

            return $doc;
        });

        return response()->json(['message' => 'Nota Interna a Seguridad guardada exitosamente.', 'documento' => $doc]);
    }

    /** Destinatario: titular del cargo Jefe de Seguridad (usuario con cargo, sin nombres en el código). */
    private function firmantesSeguridad(): array
    {
        $jefe = Cargo::titular(Cargo::JEFE_SEGURIDAD);

        return [
            'destinatario_nombre' => $jefe?->name ?? '',
            'destinatario_cargo' => $jefe?->cargo ? mb_strtoupper($jefe->cargo->nombre) : '',
        ];
    }

    private function datosSeguridad(Cotizacion $cotizacion): array
    {
        $comunes = $this->datosComunes($cotizacion);

        return [...$comunes, 'organizador' => $comunes['responsable_nombre']];
    }

    /**
     * Una fila por grupo de la plantilla con fechas y horas de su actividad del Acta (los grupos `por_dia`, una fila
     * por día). Ambiente: los espacios del expediente; lugar de ingreso: los accesos de la Logística.
     */
    private function horariosPrecargados(Cotizacion $cotizacion): array
    {
        $condiciones = $this->condicionesActa($cotizacion);
        $ambiente = $this->datosComunes($cotizacion)['espacios_texto'];
        $accesos = $this->documentoDe($cotizacion, 'LOGISTICA_EVENTO')?->logistica?->accesos ?? '';
        $filas = [];

        foreach ($this->plantilla('NOTA_SEGURIDAD')?->contenido_estatico['grupos_horarios'] ?? [] as $grupo) {
            $c = $condiciones->get($grupo['codigo']);
            $desde = $c?->fecha_desde ? Carbon::parse($c->fecha_desde) : null;
            $hasta = $c?->fecha_hasta ? Carbon::parse($c->fecha_hasta) : $desde;
            $fila = fn($d, $h) => [
                'codigo_actividad' => $grupo['codigo'],
                'ambiente' => $ambiente,
                'fecha_desde' => $d?->format('Y-m-d'),
                'fecha_hasta' => $h && $d && !$h->isSameDay($d) ? $h->format('Y-m-d') : null,
                'lugar_acceso' => $accesos,
                'hora_ingreso' => $this->hora($c?->hora_inicio),
                'hora_salida' => $this->hora($c?->hora_conclusion),
            ];

            if (!empty($grupo['por_dia']) && $desde && $hasta) {
                for ($d = $desde->copy(); $d->lte($hasta); $d->addDay()) {
                    $filas[] = $fila($d->copy(), null);
                }
            } else {
                $filas[] = $fila($desde, $hasta);
            }
        }

        return $filas;
    }

    // ---------------------------------------------------------------- Formulario de Registro de Vehículos

    public function formularioVehiculos($cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);
        $doc = $this->documentoDe($cotizacion, 'REGISTRO_VEHICULOS');
        $doc?->load('vehiculos');
        $fecha = fn($f) => $f ? Carbon::parse($f)->format('Y-m-d') : null;

        return response()->json([
            ...$this->respuestaFormulario($cotizacion, $doc, 'REGISTRO_VEHICULOS', fn() => $this->datosComunes($cotizacion), []),
            'valores_defecto' => [
                'fecha' => $this->fechaDoc($doc),
                'vehiculos' => $doc?->vehiculos->map(fn($v) => [
                    'placa' => $v->placa,
                    'fecha_ingreso' => $fecha($v->fecha_ingreso),
                    'fecha_salida' => $fecha($v->fecha_salida),
                ])->values()->all() ?? [],
            ],
        ]);
    }

    public function guardarVehiculos(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);
        if ($bloqueo = $this->controlRegistro($cotizacion, 'REGISTRO_VEHICULOS')) {
            return $bloqueo;
        }

        $validated = $request->validate([
            'fecha' => 'required|date',
            'vehiculos' => 'required|array|min:1',
            'vehiculos.*.placa' => ['required', 'string', 'max:15', 'regex:/^[A-Za-z0-9 -]+$/'],
            'vehiculos.*.fecha_ingreso' => 'required|date',
            'vehiculos.*.fecha_salida' => 'required|date|after_or_equal:vehiculos.*.fecha_ingreso',
            'html_canvas' => 'required|string',
        ], self::MENSAJES);

        $doc = DB::transaction(function () use ($cotizacion, $validated) {
            $doc = $this->guardarDocumento($cotizacion, 'REGISTRO_VEHICULOS', [
                'fecha' => $validated['fecha'],
                'cite' => '',
            ], $this->datosComunes($cotizacion), [], $validated['html_canvas']);

            $doc->vehiculos()->delete();
            foreach (array_values($validated['vehiculos']) as $i => $v) {
                $doc->vehiculos()->create([
                    'orden' => $i + 1,
                    'placa' => mb_strtoupper(preg_replace('/\s+/', ' ', trim($v['placa']))),
                    'fecha_ingreso' => $v['fecha_ingreso'],
                    'fecha_salida' => $v['fecha_salida'],
                ]);
            }

            return $doc;
        });

        return response()->json(['message' => 'Formulario de Registro de Vehículos guardado exitosamente.', 'documento' => $doc]);
    }

    // ---------------------------------------------------------------- Informe de Cierre (Word)

    public function formularioCierre($cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);
        $doc = $this->documentoDe($cotizacion, 'INFORME_CIERRE');
        $doc?->load('informeCierre.evaluaciones');
        $informe = $doc?->informeCierre;
        $snapshot = $doc?->snapshot_datos ?? [];
        $respuesta = $this->respuestaFormulario($cotizacion, $doc, 'INFORME_CIERRE', fn() => $this->datosCierre($cotizacion), $snapshot['firmantes'] ?? $this->firmantesCierre());

        // Los textos del formulario se precargan con los de la plantilla, llenos con los datos del expediente
        $estatico = $respuesta['plantilla'];
        $defecto = fn(string $campo) => $informe?->{$campo} ?? $this->rellenar($estatico['defecto_' . $campo] ?? '', $respuesta['datos_sistema']);
        $calificaciones = $informe?->evaluaciones->pluck('calificacion', 'codigo') ?? collect();
        $usuarios = [Cargo::titular(Cargo::DIRECTOR_GENERAL), Cargo::titular(Cargo::JEFE_UNIDAD), Cargo::titular(Cargo::ENCARGADO_COMERCIALIZACION), Auth::user()];

        return response()->json([
            ...$respuesta,
            'valores_defecto' => [
                'fecha' => $this->fechaDoc($doc),
                'cite' => $doc?->cite ?? '',
                'hoja_ruta' => $doc?->hoja_ruta ?? '',
                'moscas' => $doc?->moscas ?? User::moscas(...$usuarios),
                'novedades' => $informe?->novedades ?? '',
                'detalle_montaje' => $defecto('detalle_montaje'),
                'detalle_desmontaje' => $defecto('detalle_desmontaje'),
                'detalle_acta_entrega' => $defecto('detalle_acta_entrega'),
                'detalle_acta_devolucion' => $defecto('detalle_acta_devolucion'),
                'danos' => $defecto('danos'),
                'cantidad_visitantes' => $informe?->cantidad_visitantes,
                'cantidad_organizadores' => $informe?->cantidad_organizadores,
                'sugerencias' => $informe?->sugerencias ?? '',
                'evaluaciones' => collect($estatico['preguntas_evaluacion'] ?? [])
                    ->map(fn($p) => ['codigo' => $p['codigo'], 'calificacion' => $calificaciones[$p['codigo']] ?? null])
                    ->values()->all(),
            ],
        ]);
    }

    public function guardarCierre(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);
        if ($bloqueo = $this->controlRegistro($cotizacion, 'INFORME_CIERRE')) {
            return $bloqueo;
        }
        if (!Cargo::titular(Cargo::DIRECTOR_GENERAL)) {
            return response()->json(['message' => 'No hay un usuario con el cargo de Director General Ejecutivo: regístrelo en Usuarios.'], 422);
        }

        $estatico = $this->plantilla('INFORME_CIERRE')?->contenido_estatico ?? [];
        $preguntas = collect($estatico['preguntas_evaluacion'] ?? [])->keyBy('codigo');
        $escala = $estatico['escala_evaluacion'] ?? [];
        $texto = 'required|string|max:3000';

        $validated = $request->validate([
            'fecha' => 'required|date',
            'cite' => 'required|string|max:80',
            'hoja_ruta' => 'nullable|string|max:120',
            'moscas' => 'nullable|string|max:80',
            'novedades' => 'nullable|string|max:3000',
            'detalle_montaje' => $texto,
            'detalle_desmontaje' => $texto,
            'detalle_acta_entrega' => $texto,
            'detalle_acta_devolucion' => $texto,
            'danos' => $texto,
            'cantidad_visitantes' => 'required|integer|min:0',
            'cantidad_organizadores' => 'required|integer|min:0',
            'sugerencias' => 'nullable|string|max:2000',
            'evaluaciones' => 'required|array|size:' . $preguntas->count(),
            'evaluaciones.*.codigo' => ['required', 'distinct', 'in:' . $preguntas->keys()->implode(',')],
            'evaluaciones.*.calificacion' => 'required|integer|between:' . ($escala['minimo'] ?? 1) . ',' . ($escala['maximo'] ?? 1),
            'html_canvas' => 'required|string',
        ], self::MENSAJES);

        $limpio = fn(?string $v) => trim((string) $v);
        $doc = DB::transaction(function () use ($cotizacion, $validated, $preguntas, $limpio) {
            $doc = $this->guardarDocumento($cotizacion, 'INFORME_CIERRE', [
                'fecha' => $validated['fecha'],
                'cite' => $limpio($validated['cite']),
                'hoja_ruta' => $limpio($validated['hoja_ruta'] ?? null) ?: null,
                'moscas' => mb_strtoupper($limpio($validated['moscas'] ?? null)) ?: null,
            ], $this->datosCierre($cotizacion), $this->firmantesCierre(), $validated['html_canvas']);

            $informe = $doc->informeCierre()->updateOrCreate(['cotizacion_documento_id' => $doc->id], [
                'novedades' => $limpio($validated['novedades'] ?? null) ?: null,
                'detalle_montaje' => $limpio($validated['detalle_montaje']),
                'detalle_desmontaje' => $limpio($validated['detalle_desmontaje']),
                'detalle_acta_entrega' => $limpio($validated['detalle_acta_entrega']),
                'detalle_acta_devolucion' => $limpio($validated['detalle_acta_devolucion']),
                'danos' => $limpio($validated['danos']),
                'cantidad_visitantes' => $validated['cantidad_visitantes'],
                'cantidad_organizadores' => $validated['cantidad_organizadores'],
                'sugerencias' => $limpio($validated['sugerencias'] ?? null) ?: null,
            ]);

            $informe->evaluaciones()->delete();
            foreach ($validated['evaluaciones'] as $evaluacion) {
                $informe->evaluaciones()->create([
                    'codigo' => $evaluacion['codigo'],
                    'pregunta' => $preguntas[$evaluacion['codigo']]['texto'],
                    'calificacion' => $evaluacion['calificacion'],
                ]);
            }

            return $doc;
        });

        return response()->json(['message' => 'Informe de Cierre guardado exitosamente.', 'documento' => $doc]);
    }

    /** A: Director General Ejecutivo; Vía: Jefe de Unidad y Encargado de Comercialización; De: quien emite. */
    private function firmantesCierre(): array
    {
        $persona = fn(?User $u) => $u ? ['nombre' => $u->name, 'cargo' => mb_strtoupper($u->cargo?->nombre ?? '')] : null;
        $remitente = Auth::user()->load('cargo');

        return [
            'destinatarios' => array_values(array_filter([$persona(Cargo::titular(Cargo::DIRECTOR_GENERAL)?->load('cargo'))])),
            'via' => collect([Cargo::titular(Cargo::JEFE_UNIDAD), Cargo::titular(Cargo::ENCARGADO_COMERCIALIZACION)])
                ->filter()->map(fn($u) => $persona($u->load('cargo')))->values()->all(),
            'remitente_nombre' => $remitente->name,
            'remitente_cargo' => mb_strtoupper($remitente->cargo?->nombre ?? ''),
        ];
    }

    /**
     * Datos del Informe de Cierre que salen del expediente: los del Informe de Inicio (solicitud, respuesta, montos,
     * depósitos, contacto) más anticipo y saldo, contrato, informe de inicio, servicios adicionales, actas de la etapa,
     * horarios reales previstos en el Acta y si el cliente es recurrente.
     */
    private function datosCierre(Cotizacion $cotizacion): array
    {
        $base = $this->datosSistemaInforme($cotizacion);
        $cotizacion->loadMissing(['servicios', 'documentos.plantilla']);
        Carbon::setLocale('es');
        $fechaLarga = fn($f) => $f ? Carbon::parse($f)->translatedFormat('j \d\e F \d\e Y') : '';
        $monto = fn(float $m) => number_format($m, 2, ',', '.');
        $montoTotal = (float) $cotizacion->monto_total;

        // Anticipo = primera cuota validada del arrendamiento; saldo = las demás
        $arrendamiento = Pago::with('tipoPago')
            ->where('cotizacion_id', $cotizacion->id)
            ->where('estado_id', EstadoPago::id(EstadoPago::VERIFICADO))
            ->whereHas('tipoPago', fn($q) => $q->where('cubre_precio', true))
            ->orderBy('nro_cuota')
            ->get();
        $anticipo = $arrendamiento->first();
        $saldo = $arrendamiento->slice(1);
        $montoAnticipo = (float) ($anticipo?->monto_pagado ?? 0);
        $montoSaldo = (float) $saldo->sum('monto_pagado');

        $documento = fn(string $codigo) => $cotizacion->documentos->where('codigo_tipo', $codigo)->sortByDesc('id')->first();
        $citeDe = fn(?CotizacionDocumento $d) => $d ? preg_replace('/\s+/', ' ', trim(($d->plantilla?->prefijo_cite ?? '') . ' ' . $d->cite . '/' . $d->fecha?->format('Y'))) : '';
        $informeInicio = $documento('INFORME_INICIO');
        $contrato = $documento('CONTRATO_ARRENDAMIENTO');
        $actas = $this->documentosDeEtapa($cotizacion);

        $servicios = $cotizacion->servicios->map(fn($s) => [
            'nombre' => $s->nombre,
            'cantidad' => (string) (float) $s->pivot->cantidad,
            'dias' => (string) (float) $s->pivot->dias,
            'tarifa' => 'Bs' . $monto((float) $s->pivot->precio_aplicado),
            'total' => $monto((float) $s->pivot->cantidad * (float) $s->pivot->dias * (float) $s->pivot->precio_aplicado),
        ])->values()->all();
        $montoServicios = (float) $cotizacion->monto_servicios;
        $montoTarifas = (float) $cotizacion->monto_tarifas;

        $condiciones = $this->condicionesActa($cotizacion);
        $montaje = $condiciones->get(self::CONDICIONES_LOGISTICA['montaje']);
        $desmontaje = $condiciones->get(self::CONDICIONES_LOGISTICA['desmontaje']);

        // Recurrente: el arrendatario tuvo otro evento que llegó a Montaje y desmontaje
        $arrendatario = $this->resolverSujetoJuridico($cotizacion)['cliente'] ?? null;
        $recurrente = $arrendatario && Cotizacion::desdeEstado(Estado::MONTAJE_DESMONTAJE)
            ->where('id', '!=', $cotizacion->id)
            ->whereHas('clientes', fn($q) => $q->where('clientes.id', $arrendatario->id))
            ->exists();
        $estatico = $this->plantilla('INFORME_CIERRE')?->contenido_estatico ?? [];

        return [
            ...$base,
            'monto_anticipo' => $monto($montoAnticipo),
            'monto_anticipo_literal' => NumeroLiteral::bolivianos($montoAnticipo),
            'porcentaje_anticipo' => $montoTotal > 0 ? (string) round($montoAnticipo / $montoTotal * 100) : '0',
            'fecha_anticipo_texto' => $fechaLarga($anticipo?->fecha_deposito),
            // Sin saldo (pago total en el anticipo) el párrafo del saldo se omite
            'monto_saldo' => $montoSaldo > 0 ? $monto($montoSaldo) : '',
            'monto_saldo_literal' => $montoSaldo > 0 ? NumeroLiteral::bolivianos($montoSaldo) : '',
            'fecha_saldo_texto' => $fechaLarga($saldo->max('fecha_deposito')),
            'cite_informe_inicio' => $citeDe($informeInicio),
            'fecha_informe_inicio_texto' => $fechaLarga($informeInicio?->fecha),
            'contrato_numero' => (string) ($contrato?->cite ?? ''),
            'fecha_contrato_texto' => $fechaLarga($contrato?->fecha),
            'monto_tarifas' => $monto($montoTarifas),
            'monto_tarifas_literal' => NumeroLiteral::bolivianos($montoTarifas),
            'monto_servicios' => $montoServicios > 0 ? $monto($montoServicios) : '',
            'monto_servicios_literal' => $montoServicios > 0 ? NumeroLiteral::bolivianos($montoServicios) : '',
            'servicios' => $servicios,
            'total_servicios' => $monto($montoServicios),
            'fecha_acta_entrega_texto' => $fechaLarga($actas->get('ACTA_ENTREGA')?->fecha),
            'fecha_acta_devolucion_texto' => $fechaLarga($actas->get('ACTA_DEVOLUCION')?->fecha),
            'montaje_fecha_texto' => $fechaLarga($montaje?->fecha_desde),
            'montaje_hora_inicio' => $this->hora($montaje?->hora_inicio),
            'desmontaje_fecha_texto' => $fechaLarga($desmontaje?->fecha_desde),
            'desmontaje_hora_inicio' => $this->hora($desmontaje?->hora_inicio),
            'desmontaje_hora_fin' => $this->hora($desmontaje?->hora_conclusion),
            'tipo_cliente' => $estatico[$recurrente ? 'texto_cliente_recurrente' : 'texto_cliente_nuevo'] ?? '',
            'evento_desde' => Carbon::parse($cotizacion->fecha_ini)->format('d/m/Y'),
            'evento_hasta' => Carbon::parse($cotizacion->fecha_fin ?: $cotizacion->fecha_ini)->format('d/m/Y'),
        ];
    }

    /** Llena las marcas {clave} de un texto de la plantilla con los datos (sin negritas: va a un campo de texto). */
    private function rellenar(string $texto, array $datos): string
    {
        $texto = preg_replace_callback('/\{(\w+)\}/', fn($m) => is_scalar($datos[$m[1]] ?? null) ? (string) $datos[$m[1]] : '', $texto);

        return str_replace('**', '', $texto);
    }

    // ---------------------------------------------------------------- Actas de entrega y devolución (PDF)

    /**
     * Sube o reemplaza el acta de entrega o de devolución de ambientes (PDF firmado y su fecha). Se reemplaza mientras
     * el documento siguiente no se haya registrado, y solo quien la subió.
     */
    public function subirActa(Request $request, $cotizacionId, string $tipo)
    {
        $codigo = self::ACTAS[$tipo] ?? abort(404, 'Tipo de acta no soportado.');
        $cotizacion = Cotizacion::findOrFail($cotizacionId);
        if ($bloqueo = $this->controlRegistro($cotizacion, $codigo, true)) {
            return $bloqueo;
        }

        $validated = $request->validate([
            'fecha' => 'required|date',
            'archivo' => 'required|file|mimes:pdf|max:10240',
        ], self::MENSAJES);

        $doc = $this->documentoDe($cotizacion, $codigo);
        $dir = "expedientes/{$cotizacion->id}/documentos";
        Storage::disk('public')->makeDirectory($dir);
        $ruta = $request->file('archivo')->storeAs($dir, strtolower($codigo) . '_' . time() . '.pdf', 'public');

        // Al reemplazarla, el PDF anterior deja de servir
        if ($doc?->pdf_firmado_path && $doc->pdf_firmado_path !== $ruta) {
            Storage::disk('public')->delete($doc->pdf_firmado_path);
        }

        $doc = CotizacionDocumento::updateOrCreate(
            ['cotizacion_id' => $cotizacion->id, 'codigo_tipo' => $codigo, 'estado_id' => $cotizacion->estado_id],
            [
                'fecha' => $validated['fecha'],
                'cite' => '',
                'pdf_firmado_path' => $ruta,
                'fecha_firma' => Carbon::now(),
                'usuario_id' => Auth::id(),
            ]
        );

        return response()->json(['message' => self::TITULOS_ACTAS[$codigo] . ' registrada.', 'documento' => $doc]);
    }

    // ---------------------------------------------------------------- Comunes

    /**
     * Quién y cuándo puede registrar (o reemplazar) un documento de la etapa: el propietario, en Montaje y desmontaje,
     * con el documento anterior completo. Un documento firmado no se edita; un acta subida se reemplaza solo mientras
     * no exista el documento siguiente.
     */
    private function controlRegistro(Cotizacion $cotizacion, string $codigo, bool $reemplazable = false): ?JsonResponse
    {
        if ($bloqueo = $this->bloqueoEdicion($cotizacion, Estado::MONTAJE_DESMONTAJE)) {
            return $bloqueo;
        }

        $documentos = $this->documentosDeEtapa($cotizacion);
        $posicion = array_search($codigo, self::SECUENCIA, true);
        $anterior = self::SECUENCIA[$posicion - 1] ?? null;
        $siguiente = self::SECUENCIA[$posicion + 1] ?? null;
        $titulo = fn(string $c) => self::TITULOS_ACTAS[$c] ?? $this->plantilla($c)?->titulo ?? $c;

        if ($anterior && !$documentos->get($anterior)?->pdf_firmado_path) {
            return response()->json(['message' => 'Primero complete el documento anterior: ' . $titulo($anterior) . ' (firmado).'], 422);
        }

        $doc = $documentos->get($codigo);
        if ($doc && $doc->usuario_id && (int) $doc->usuario_id !== (int) Auth::id()) {
            return response()->json(['message' => 'Otro usuario registró este documento. Solo quien lo registró puede modificarlo.'], 403);
        }
        if ($doc && !$reemplazable && ($doc->bloqueado || $doc->pdf_firmado_path)) {
            return response()->json(['message' => 'El documento ya cuenta con su versión firmada y se encuentra bloqueado.'], 422);
        }
        if ($doc && $reemplazable && $siguiente && $documentos->has($siguiente)) {
            return response()->json(['message' => 'Ya se registró el documento siguiente: esta acta no se puede reemplazar.'], 422);
        }

        return null;
    }

    private function documentosDeEtapa(Cotizacion $cotizacion)
    {
        return CotizacionDocumento::where('cotizacion_id', $cotizacion->id)
            ->whereIn('codigo_tipo', self::SECUENCIA)
            ->where('estado_id', Estado::idDe(Estado::MONTAJE_DESMONTAJE))
            ->get()
            ->keyBy('codigo_tipo');
    }

    private function documentoDe(Cotizacion $cotizacion, string $codigo): ?CotizacionDocumento
    {
        return $this->documentosDeEtapa($cotizacion)->get($codigo);
    }

    private function plantilla(string $codigo): ?PlantillaDocumento
    {
        return PlantillaDocumento::where('codigo', $codigo)->first();
    }

    /**
     * Respuesta común de los formularios: lo fijo de la plantilla, los firmantes y los datos del expediente (se
     * recalculan hasta firmar; firmado, salen del snapshot).
     */
    private function respuestaFormulario(Cotizacion $cotizacion, ?CotizacionDocumento $doc, string $codigo, \Closure $datos, array $firmantes): array
    {
        $plantilla = $this->plantilla($codigo);
        $snapshot = $doc?->snapshot_datos ?? [];
        $firmado = (bool) ($doc && ($doc->bloqueado || $doc->pdf_firmado_path));

        return [
            'bloqueado' => $firmado,
            'documento' => $doc,
            'plantilla' => [
                ...($plantilla?->contenido_estatico ?? []),
                'prefijo_cite' => $plantilla?->prefijo_cite,
                'formato_salida' => $plantilla?->formato_salida,
                ...$firmantes,
            ],
            'datos_sistema' => $firmado && !empty($snapshot['datos_sistema']) ? $snapshot['datos_sistema'] : $datos(),
        ];
    }

    /** Crea o actualiza el documento de la etapa con su snapshot (datos, firmantes, HTML del canvas y hoja del Word). */
    private function guardarDocumento(Cotizacion $cotizacion, string $codigo, array $campos, array $datos, array $firmantes, string $html): CotizacionDocumento
    {
        $plantilla = $this->plantilla($codigo);
        $estatico = $plantilla?->contenido_estatico ?? [];

        return CotizacionDocumento::updateOrCreate(
            ['cotizacion_id' => $cotizacion->id, 'codigo_tipo' => $codigo, 'estado_id' => $cotizacion->estado_id],
            [
                ...$campos,
                'plantilla_id' => $plantilla?->id,
                'snapshot_datos' => [
                    'firmantes' => $firmantes,
                    'datos_sistema' => $datos,
                    'html_canvas' => $html,
                    // Hoja del Word (encabezado, pie, marca de agua y márgenes), tal como estaba la plantilla al guardar
                    'hoja' => [
                        'margenes' => $estatico['margenes'] ?? null,
                        'logo_url' => $estatico['logo_url'] ?? null,
                        'banner_url' => $estatico['banner_url'] ?? null,
                        'banner_titulo' => $estatico['banner_titulo'] ?? null,
                        'fondo_agua_url' => ($estatico['mostrar_fondo_agua'] ?? false) ? ($estatico['fondo_agua_url'] ?? null) : null,
                        'pie_logo_izquierdo_url' => $estatico['pie_logo_izquierdo_url'] ?? null,
                        'pie_logo_derecho_url' => $estatico['pie_logo_derecho_url'] ?? null,
                        'mostrar_pie_pagina' => $estatico['mostrar_pie_pagina'] ?? true,
                    ],
                ],
                'pdf_path' => null,
                'usuario_id' => Auth::id(),
            ]
        );
    }

    /** Evento, tipo, espacios, institución y responsable de recepción (el contacto del expediente). */
    private function datosComunes(Cotizacion $cotizacion): array
    {
        $cotizacion->loadMissing(['evento', 'tarifas.espacio', 'clientes.institucion']);
        $sujeto = $this->resolverSujetoJuridico($cotizacion);
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2) ?: $cotizacion->clientes->first();
        $espacios = $cotizacion->tarifas->map(fn($t) => $t->espacio?->nombre)->filter()->unique()->implode(', ');

        return [
            'codigo_cotizacion' => $cotizacion->codigo,
            'evento_nombre' => $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?: ''),
            'tipo_evento' => $cotizacion->evento?->descripcion ?? '',
            'espacios_texto' => $espacios,
            'espacios_mayusculas' => mb_strtoupper($espacios),
            'fechas_evento_texto' => $this->fechasEventoTexto($cotizacion),
            'institucion_nombre' => mb_strtoupper($sujeto['solicitante_nombre'] ?? ''),
            'responsable_nombre' => mb_strtoupper($contacto?->nombre ?? ''),
            'responsable_ci' => (string) ($contacto?->ci_nit ?? ''),
        ];
    }

    private function condicionesActa(Cotizacion $cotizacion)
    {
        $cotizacion->loadMissing('documentos.acta.condiciones');

        return $cotizacion->documentos->firstWhere('codigo_tipo', 'ACTA_REUNION_OPERATIVA')?->acta?->condiciones?->keyBy('codigo') ?? collect();
    }

    /** "del 25 al 27 de septiembre de 2026" o "el 27 de diciembre de 2026". */
    private function fechasEventoTexto(Cotizacion $cotizacion): string
    {
        Carbon::setLocale('es');
        $ini = Carbon::parse($cotizacion->fecha_ini);
        $fin = Carbon::parse($cotizacion->fecha_fin ?: $cotizacion->fecha_ini);
        $larga = fn(Carbon $f) => $f->translatedFormat('j \d\e F \d\e Y');

        return $ini->isSameDay($fin)
            ? 'el ' . $larga($ini)
            : 'del ' . $ini->translatedFormat('j') . ($ini->isSameMonth($fin) ? '' : ' de ' . $ini->translatedFormat('F')) . ' al ' . $larga($fin);
    }

    private function hora($h): string
    {
        return $h ? substr((string) $h, 0, 5) : '';
    }

    private function rangoFechas($desde, $hasta): string
    {
        if (!$desde) {
            return '';
        }
        $d = Carbon::parse($desde);
        $h = $hasta ? Carbon::parse($hasta) : $d;

        return $h->isSameDay($d) ? $d->format('d/m/Y') : $d->format('d/m/Y') . ' al ' . $h->format('d/m/Y');
    }

    private function fechasCondicion($c): string
    {
        return $c ? $this->rangoFechas($c->fecha_desde, $c->fecha_hasta) : '';
    }

    /** "11/09/2026 de Hrs. 11:00 a Hrs. 15:00" */
    private function rangoHoras($c): string
    {
        return $c && $c->fecha_desde ? trim($this->fechasCondicion($c) . ' de Hrs. ' . $this->hora($c->hora_inicio) . ' a Hrs. ' . $this->hora($c->hora_conclusion)) : '';
    }

    /** "11/09/2026 Hrs. 11:00": inicio (primer día, hora de inicio) o fin (último día, hora de conclusión). */
    private function momento($c, string $extremo): string
    {
        if (!$c || !$c->fecha_desde) {
            return '';
        }
        $fecha = $extremo === 'fin' && $c->fecha_hasta ? $c->fecha_hasta : $c->fecha_desde;
        $hora = $extremo === 'fin' ? $c->hora_conclusion : $c->hora_inicio;

        return Carbon::parse($fecha)->format('d/m/Y') . ' Hrs. ' . $this->hora($hora);
    }

    private function fechaDoc(?CotizacionDocumento $doc): string
    {
        return $doc?->fecha ? $doc->fecha->format('Y-m-d') : Carbon::today()->format('Y-m-d');
    }
}
