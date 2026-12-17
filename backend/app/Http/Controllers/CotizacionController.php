<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\Estado;
use App\Models\FaseOcupacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Evento;
use App\Models\Cliente;
use App\Models\Servicio;
use App\Models\Tarifa;
use App\Models\CotizacionServicio;
use App\Models\CotizacionTarifa;
use App\Models\CotizacionHistorial;

class CotizacionController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $scope = $request->query('scope');

        $query = Cotizacion::with(['user', 'evento', 'clientes', 'servicios', 'tarifas.evento', 'tarifas.espacio', 'pagos.banco', 'reserva']);

        if ($scope === 'propias') {
            $query->propias($user);
        } elseif ($scope === 'bandeja') {
            $query->bandejaInstitucional($user);
        } elseif ($scope === 'uaf') {
            // Específico para UAF: cotizaciones desde Verificación UAF, limitadas a lo que el rol puede ver
            $query->bandejaInstitucional($user)->desdeEstado(Estado::VERIFICACION_UAF);
        } elseif ($scope === 'legal') {
            // Asesoría Jurídica: expedientes desde Revisión legal, limitados a lo que el rol puede ver
            $query->bandejaInstitucional($user)->desdeEstado(Estado::REVISION_LEGAL);
        } else {
            $query->visiblePara($user);
        }

        $cotizaciones = $query->orderBy('created_at', 'desc')->get();
        return response()->json($cotizaciones);
    }

    public function store(Request $request)
    {
        foreach (['clientes', 'servicios', 'tarifas', 'fases'] as $field) {
            if ($request->has($field) && is_string($request->$field)) {
                $decoded = json_decode($request->$field, true);
                if (is_array($decoded)) {
                    $request->merge([$field => $decoded]);
                }
            }
        }

        $validationRules = [
            'nombre_evento' => 'required|string|max:200',
            'descripcion' => 'nullable|string|max:1000',
            'fecha_ini' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_ini',
            'evento_id' => 'required|exists:eventos,id',
            'solicitud_arrendamiento' => [
                'nullable', 'file', 'extensions:pdf', 'max:10240',
                function ($attribute, $value, $fail) {
                    if ($value && $value->isValid()) {
                        $header = @file_get_contents($value->getRealPath(), false, null, 0, 100);
                        if ($header !== false && (str_contains(strtolower($header), '<!doctype') || str_contains(strtolower($header), '<html'))) {
                            $fail('El archivo de Solicitud de Arrendamiento es una página web (HTML) y no un documento PDF válido.');
                        }
                    }
                }
            ],
            'verificacion_habilitacion' => [
                'nullable', 'file', 'extensions:pdf', 'max:10240',
                function ($attribute, $value, $fail) {
                    if ($value && $value->isValid()) {
                        $header = @file_get_contents($value->getRealPath(), false, null, 0, 100);
                        if ($header !== false && (str_contains(strtolower($header), '<!doctype') || str_contains(strtolower($header), '<html'))) {
                            $fail('El archivo de Verificación de Habilitación es una página web (HTML) y no un documento PDF válido.');
                        }
                    }
                }
            ],
            'clientes' => 'nullable|array',
            'servicios' => 'nullable|array',
            'servicios.*.id' => 'required|exists:servicios,id',
            'servicios.*.cantidad' => 'required|numeric|min:0',
            'servicios.*.dias' => 'required|numeric|min:1',
            'servicios.*.precio_aplicado' => 'required|numeric|min:0',
            'tarifas' => 'nullable|array',
            'tarifas.*.id' => 'required|exists:tarifas,id',
            'tarifas.*.dias' => 'required|numeric|min:0',
            'tarifas.*.precio_aplicado' => 'required|numeric|min:0',
        ];

        $mensajesValidacion = [
            'solicitud_arrendamiento.extensions' => 'El archivo de Solicitud de Arrendamiento debe ser de formato PDF (.pdf).',
            'solicitud_arrendamiento.max' => 'La Solicitud de Arrendamiento no puede superar los 10 MB.',
            'verificacion_habilitacion.extensions' => 'El archivo de Verificación de Habilitación debe ser de formato PDF (.pdf).',
        ];

        if ($request->has('clientes') && is_array($request->clientes)) {
            foreach ($request->clientes as $idx => $cli) {
                $isNew = !empty($cli['is_new']) || (isset($cli['id']) && str_starts_with((string)$cli['id'], 'temp_'));
                if ($isNew) {
                    $validationRules["clientes.{$idx}.nombre"] = 'required|string|max:255';
                    $validationRules["clientes.{$idx}.correo"] = 'nullable|email|max:255|unique:clientes,correo';
                    $validationRules["clientes.{$idx}.email"] = 'nullable|email|max:255|unique:clientes,correo';
                    $mensajesValidacion["clientes.{$idx}.correo.unique"] = "El correo electrónico ya ha sido registrado por otro cliente o institución.";
                    $mensajesValidacion["clientes.{$idx}.email.unique"] = "El correo electrónico ya ha sido registrado por otro cliente o institución.";
                    $mensajesValidacion["clientes.{$idx}.nombre.required"] = "El nombre o razón social del cliente es obligatorio.";
                } else {
                    $validationRules["clientes.{$idx}.id"] = 'required|exists:clientes,id';
                }
            }
        }

        $request->validate($validationRules, $mensajesValidacion);

        if ($rechazo = $this->rechazoEspaciosFueraDeOferta(collect($request->tarifas ?? [])->pluck('id')->filter()->all(), (int) $request->evento_id)) {
            return $rechazo;
        }

        // Premontaje, montaje, desmontaje y postmontaje: opcionales al cotizar, en orden (FaseOcupacion::validar)
        $fases = FaseOcupacion::validar($request->only(['fecha_ini', 'fecha_fin', 'fases']));

        // Los espacios no deben estar reservados por otra cotización en la ventana de las fases
        $tarifaIds = collect($request->tarifas ?? [])->pluck('id')->filter()->all();
        if ($rechazo = $this->rechazoEspaciosOcupados($tarifaIds, Cotizacion::ventanaSolicitada($request->fecha_ini, $request->fecha_fin, $fases))) {
            return $rechazo;
        }

        return DB::transaction(function () use ($request, $fases) {
            $userId = Auth::id() ?? 1;
            $user = User::find($userId);
            $alias = $user && !empty($user->alias) ? $user->alias : 'XX';
            $anioActual = date('Y');

            // 1. Obtener correlativo máximo considerando también cotizaciones eliminadas (withTrashed)
            // y cualquier cotización con el mismo alias para evitar colisiones globales
            $maxCorrelativo = Cotizacion::withTrashed()
                ->where(function ($q) use ($userId, $alias, $anioActual) {
                    $q->where('user_id', $userId)
                      ->orWhere('codigo', 'LIKE', "COT-{$alias}-%/{$anioActual}");
                })
                ->whereYear('created_at', $anioActual)
                ->max('correlativo');

            $siguienteCorrelativo = $maxCorrelativo ? ((int) $maxCorrelativo + 1) : 1;

            // 2. Garantizar que el código generado sea único en la base de datos (incluso trashed)
            do {
                $correlativoFormateado = str_pad($siguienteCorrelativo, 3, '0', STR_PAD_LEFT);
                $codigo = 'COT-' . $alias . '-' . $correlativoFormateado . '/' . $anioActual;
                $existe = Cotizacion::withTrashed()->where('codigo', $codigo)->exists();
                if ($existe) {
                    $siguienteCorrelativo++;
                }
            } while ($existe);

            // 3. Precalcular totales de servicios y tarifas antes de insertar la cotización
            $montoServicios = 0;
            $syncServicios = [];
            if ($request->has('servicios') && is_array($request->servicios)) {
                foreach ($request->servicios as $servicio) {
                    $montoServicios += (float)($servicio['cantidad'] ?? 1) * (float)($servicio['dias'] ?? 1) * (float)($servicio['precio_aplicado'] ?? 0);
                    $syncServicios[$servicio['id']] = [
                        'cantidad' => $servicio['cantidad'],
                        'dias' => $servicio['dias'],
                        'precio_aplicado' => $servicio['precio_aplicado'],
                        'estado' => true
                    ];
                }
            }

            $montoTarifas = 0;
            $syncTarifas = [];
            if ($request->has('tarifas') && is_array($request->tarifas)) {
                foreach ($request->tarifas as $tarifa) {
                    $montoTarifas += (float)($tarifa['dias'] ?? 1) * (float)($tarifa['precio_aplicado'] ?? 0);
                    $syncTarifas[$tarifa['id']] = [
                        'dias' => $tarifa['dias'],
                        'precio_aplicado' => $tarifa['precio_aplicado'],
                        'estado' => true
                    ];
                }
            }

            $montoTotal = $montoTarifas + $montoServicios;

            // 4. Reservar el ID de la secuencia para almacenar los documentos en su carpeta definitiva
            $nextId = DB::selectOne("SELECT nextval('cotizaciones_id_seq') AS id")->id;

            $solicitudPath = null;
            if ($request->hasFile('solicitud_arrendamiento')) {
                $ext = strtolower($request->file('solicitud_arrendamiento')->getClientOriginalExtension() ?: 'pdf');
                $filename = \Illuminate\Support\Str::random(40) . '.' . $ext;
                $solicitudPath = $request->file('solicitud_arrendamiento')
                    ->storeAs("expedientes/{$nextId}/documentos", $filename, 'public');
            }

            $habilitacionPath = null;
            if ($request->hasFile('verificacion_habilitacion')) {
                $ext = strtolower($request->file('verificacion_habilitacion')->getClientOriginalExtension() ?: 'pdf');
                $filename = \Illuminate\Support\Str::random(40) . '.' . $ext;
                $habilitacionPath = $request->file('verificacion_habilitacion')
                    ->storeAs("expedientes/{$nextId}/documentos", $filename, 'public');
            }

            // 5. Creación completa en UN ÚNICO INSERT atómico con todos los datos y montos consolidados
            $cotizacion = new Cotizacion([
                'codigo' => $codigo,
                'correlativo' => $siguienteCorrelativo,
                'nombre_evento' => $request->nombre_evento,
                'descripcion' => $request->descripcion,
                'fecha_ini' => $request->fecha_ini,
                'fecha_fin' => $request->fecha_fin,
                'estado_id' => Estado::idDe(Estado::COTIZACION),
                'user_id' => $userId,
                'evento_id' => $request->evento_id,
                'monto_tarifas' => $montoTarifas,
                'monto_servicios' => $montoServicios,
                'monto_total' => $montoTotal,
                'solicitud_arrendamiento_path' => $solicitudPath,
                'verificacion_habilitacion_path' => $habilitacionPath,
            ]);
            $cotizacion->id = $nextId;
            $cotizacion->save();
            $cotizacion->guardarFases($fases);

            $cotizacion->historialEstados()->create([
                'estado_id' => $cotizacion->estado_id,
                'user_id' => $userId,
                'fecha_inicio' => now(),
                'observacion' => 'Registro de la cotización',
            ]);

            // 6. Sincronizar clientes
            if ($request->has('clientes')) {
                $syncData = [];
                $nuevaInstitucionId = null;
                $tempIdToRealId = [];

                // Ordenar para procesar primero instituciones (tipo_cliente_id = 1) y luego contactos (tipo_cliente_id = 2)
                $clientesList = is_array($request->clientes) ? $request->clientes : [];
                usort($clientesList, function ($a, $b) {
                    $tipoA = ($a['tipo'] ?? '') === 'institucion' ? 1 : 2;
                    $tipoB = ($b['tipo'] ?? '') === 'institucion' ? 1 : 2;
                    return $tipoA <=> $tipoB;
                });

                foreach ($clientesList as $cliente) {
                    $isNew = !empty($cliente['is_new']) || (isset($cliente['id']) && str_starts_with((string)$cliente['id'], 'temp_'));
                    if ($isNew) {
                        $tipoId = ($cliente['tipo'] ?? '') === 'institucion' ? 1 : 2;
                        $correo = !empty($cliente['email']) ? strtolower(trim($cliente['email'])) : (!empty($cliente['correo']) ? strtolower(trim($cliente['correo'])) : null);
                        
                        $padreId = $cliente['cliente_id'] ?? null;
                        // Si el padreId es un ID temporal de frontend (ej: temp_1795566023788), resolverlo al ID real creado
                        if ($padreId && isset($tempIdToRealId[$padreId])) {
                            $padreId = $tempIdToRealId[$padreId];
                        } elseif ($padreId && is_string($padreId) && str_starts_with($padreId, 'temp_')) {
                            $padreId = $nuevaInstitucionId ?? null;
                        } elseif ($tipoId === 2 && !$padreId && $nuevaInstitucionId) {
                            $padreId = $nuevaInstitucionId;
                        }

                        // Asegurar que cliente_id sea un número entero o null (evitar SyntaxError de bigint en PostgreSQL)
                        if ($padreId !== null && !is_numeric($padreId)) {
                            $padreId = null;
                        }

                        $nuevoCli = Cliente::create([
                            'nombre' => trim($cliente['nombre']),
                            'ci_nit' => $cliente['nit'] ?? ($cliente['ci_nit'] ?? null),
                            'correo' => $correo,
                            'telefono' => $cliente['telefono'] ?? null,
                            'telefono_codigo' => $cliente['telefono_codigo'] ?? '591',
                            'telefono_fijo' => $cliente['telefono_fijo'] ?? null,
                            'direccion' => $cliente['direccion'] ?? null,
                            'naturaleza_juridica_id' => $cliente['naturaleza_juridica_id'] ?? null,
                            'tipo_cliente_id' => $tipoId,
                            'cliente_id' => $padreId ? (int) $padreId : null
                        ]);

                        if (!empty($cliente['id'])) {
                            $tempIdToRealId[$cliente['id']] = $nuevoCli->id;
                        }

                        if ($tipoId === 1) {
                            $nuevaInstitucionId = $nuevoCli->id;
                        }

                        $syncData[$nuevoCli->id] = ['estado' => true];
                    } elseif (isset($cliente['id']) && $cliente['id']) {
                        $syncData[$cliente['id']] = ['estado' => true];
                    }
                }
                $cotizacion->clientes()->sync($syncData);
            }

            // 7. Sincronizar servicios y tarifas sin disparar eventos redundantes que generen UPDATEs intermedios
            if (!empty($syncServicios)) {
                CotizacionServicio::withoutEvents(function () use ($cotizacion, $syncServicios) {
                    $cotizacion->servicios()->sync($syncServicios);
                });
            }

            if (!empty($syncTarifas)) {
                CotizacionTarifa::withoutEvents(function () use ($cotizacion, $syncTarifas) {
                    $cotizacion->tarifas()->sync($syncTarifas);
                });
            }

            return response()->json($cotizacion->load(['clientes', 'servicios', 'tarifas', 'fases']), 201);
        });
    }

    public function show(string $id)
    {
        $cotizacion = Cotizacion::with([
            'user',
            'evento',
            'clientes.institucion',
            'servicios',
            'tarifas.evento',
            'tarifas.espacio',
            'pagos.banco',
            'pagos.verificadoPor:id,name',
            'respaldos.tipoRespaldo',
            'bitacorasComerciales.tipoInteraccion',
            'bitacorasComerciales.user:id,name,area_id',
            'bitacorasComerciales.user.area:id,codigo,nombre',
            'bitacorasComerciales.user.roles:id,name',
            'reserva.user',
            'documentos',
            'documentosUaf.user',
            'verificacionHabilitacion.usuario',
            'historialEstados.estado',
            'historialEstados.user:id,name',
            'fases.fase',
        ])->visiblePara(Auth::user())->find($id);

        if (!$cotizacion) {
            abort(Cotizacion::whereKey($id)->exists() ? 403 : 404, 'No tiene acceso a esta cotización.');
        }

        $userId = (int) Auth::id();

        // Lo que sube un usuario en Cotización no lo ven otros hasta enviarlo a Verificación UAF
        if ($cotizacion->estaEn(Estado::COTIZACION)) {
            $cotizacion->setRelation(
                'documentos',
                $cotizacion->documentos->filter(fn($d) => (int) $d->usuario_id === $userId)->values()
            );

            if ((int) $cotizacion->user_id !== $userId) {
                $cotizacion->solicitud_arrendamiento_path = null;
                $cotizacion->verificacion_habilitacion_path = null;
                $cotizacion->setRelation('pagos', collect());
                $cotizacion->setRelation('respaldos', collect());
            }
        }

        // El contrato que sube Legal en la revisión en curso no lo ven otros hasta devolver el expediente
        if ($cotizacion->estaEn(Estado::REVISION_LEGAL)) {
            $cotizacion->setRelation(
                'documentos',
                $cotizacion->documentos
                    ->reject(fn($d) => (int) $d->estado_id === (int) $cotizacion->estado_id && (int) $d->usuario_id !== $userId)
                    ->values()
            );
        }

        // Lo que sube UAF (C31 y Factura) en la revisión en curso no lo ven otros hasta devolverlo a Comercial
        $cotizacion->setRelation(
            'documentosUaf',
            $cotizacion->documentosUaf
                ->filter(fn($d) => (int) $d->estado_id !== (int) $cotizacion->estado_id || (int) $d->user_id === $userId)
                ->values()
        );

        // Situación financiera calculada en el servidor (precio y garantía por separado)
        $cotizacion->setAttribute('resumen_financiero', $cotizacion->resumenFinanciero());

        // Qué puede editarse todavía en "Gestionar Cotización" (solo en el estado Cotización)
        if ($cotizacion->puedeModificarPaso1(Auth::user())) {
            $cotizacion->setAttribute('datos_bloqueados', (object) $cotizacion->datosBloqueados());
            $cotizacion->setAttribute('documentos_por_actualizar', $cotizacion->documentosPorActualizar());
        }

        return response()->json($cotizacion);
    }

    /**
     * 422 si la edición cambia un dato que ya cita un documento firmado (Cotizacion::datosBloqueados). Lo que no se
     * envía, o llega igual a lo guardado, no es un cambio.
     */
    private function rechazoDatosBloqueados(Request $request, Cotizacion $cotizacion, ?array $fases)
    {
        $bloqueados = $cotizacion->datosBloqueados();
        if (!$bloqueados) {
            return null;
        }

        $ymd = fn($f) => Carbon::parse($f)->toDateString();
        $espacios = fn($tarifas) => Tarifa::whereIn('id', collect($tarifas)->pluck('id'))->pluck('espacio_id', 'id');
        $dias = function ($tarifas) use ($espacios) {
            $porEspacio = [];
            $espacioDe = $espacios($tarifas);
            foreach ($tarifas as $t) {
                $porEspacio[$espacioDe[$t['id']] ?? 0] = ($porEspacio[$espacioDe[$t['id']] ?? 0] ?? 0) + (float) $t['dias'];
            }
            ksort($porEspacio);
            return $porEspacio;
        };
        $cantidades = fn($servicios) => collect($servicios)->mapWithKeys(fn($s) => [(int) $s['id'] => [(float) $s['cantidad'], (int) $s['dias']]])->sortKeys()->all();
        $tarifasActuales = $cotizacion->tarifas->map(fn($t) => ['id' => $t->id, 'dias' => $t->pivot->dias])->all();
        $serviciosActuales = $cotizacion->servicios->map(fn($s) => ['id' => $s->id, 'cantidad' => $s->pivot->cantidad, 'dias' => $s->pivot->dias])->all();
        $fechasFase = function (string $codigo) use ($cotizacion, $fases) {
            $actual = collect($cotizacion->fasesOrdenadas())->firstWhere('codigo', $codigo);
            $nueva = collect($fases)->firstWhere('fase_ocupacion_id', $actual['fase_ocupacion_id'] ?? null);
            return $fases !== null && [$nueva['fecha_inicio'] ?? null, $nueva['fecha_fin'] ?? null] !== [$actual['fecha_inicio'] ?? null, $actual['fecha_fin'] ?? null];
        };

        // dato => [nombre para el mensaje, ¿cambia?]
        $cambios = [
            'evento_id' => ['el tipo de evento', fn() => $request->has('evento_id') && (int) $request->evento_id !== (int) $cotizacion->evento_id],
            'nombre_evento' => ['el nombre del evento', fn() => $request->has('nombre_evento')
                && trim($request->nombre_evento) !== trim($cotizacion->nombre_evento ?: (string) $cotizacion->descripcion)],
            'fechas' => ['las fechas del evento', fn() => $ymd($request->input('fecha_ini', $cotizacion->fecha_ini)) !== $ymd($cotizacion->fecha_ini)
                || $ymd($request->input('fecha_fin', $cotizacion->fecha_fin)) !== $ymd($cotizacion->fecha_fin)],
            'espacios' => ['los espacios', fn() => $request->has('tarifas') && array_keys($dias($request->tarifas)) !== array_keys($dias($tarifasActuales))],
            'dias' => ['los días de uso', fn() => $request->has('tarifas') && $dias($request->tarifas) !== $dias($tarifasActuales)],
            'servicios' => ['los servicios', fn() => $request->has('servicios') && $cantidades($request->servicios) !== $cantidades($serviciosActuales)],
            FaseOcupacion::MONTAJE => ['las fechas de montaje', fn() => $fechasFase(FaseOcupacion::MONTAJE)],
            FaseOcupacion::DESMONTAJE => ['las fechas de desmontaje', fn() => $fechasFase(FaseOcupacion::DESMONTAJE)],
        ];
        foreach ($bloqueados as $dato => $documento) {
            [$nombre, $cambia] = $cambios[$dato];
            if ($cambia()) {
                return response()->json(['message' => "No se permite cambiar {$nombre}: ya figura en un documento firmado ({$documento})."], 422);
            }
        }

        return null;
    }

    /** 422 si algún espacio elegido está reservado por otra cotización en la ventana [desde, hasta]. */
    private function rechazoEspaciosOcupados(array $tarifaIds, array $ventana, ?int $excluirId = null)
    {
        $mensaje = Cotizacion::choqueDeEspacios($tarifaIds, $ventana, $excluirId);

        return $mensaje ? response()->json(['message' => $mensaje], 422) : null;
    }

    /** 422 si algún espacio elegido no se ofrece para el tipo de evento (o su tarifa es de otro tipo). */
    private function rechazoEspaciosFueraDeOferta(array $tarifaIds, int $eventoId)
    {
        $espacios = $tarifaIds ? Tarifa::espaciosFueraDeOferta($tarifaIds, $eventoId) : [];

        return $espacios
            ? response()->json(['message' => 'No disponible para este tipo de evento: ' . implode(', ', $espacios) . '.'], 422)
            : null;
    }

    public function update(Request $request, string $id)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($id);

        if (!$cotizacion->puedeModificarPaso1(Auth::user())) {
            return response()->json([
                'message' => $cotizacion->alcanzo(Estado::VERIFICACION_UAF)
                    ? 'La cotización está bloqueada porque el expediente ya fue enviado al siguiente paso.'
                    : 'Solo el ejecutivo que creó la cotización puede modificarla.',
            ], $cotizacion->alcanzo(Estado::VERIFICACION_UAF) ? 422 : 403);
        }

        $request->validate([
            'nombre_evento' => 'sometimes|required|string|max:200',
            'descripcion' => 'nullable|string|max:1000',
            'fecha_ini' => 'sometimes|required|date',
            'fecha_fin' => 'sometimes|required|date|after_or_equal:fecha_ini',
            'evento_id' => 'sometimes|required|exists:eventos,id',
            'vencido' => 'sometimes|boolean',
            'motivo' => 'nullable|string|min:3',
            'servicios.*.dias' => 'required|integer|min:1',
        ]);

        if ($request->has('tarifas') || $request->has('evento_id')) {
            $tarifaIds = $request->has('tarifas')
                ? collect($request->tarifas)->pluck('id')->filter()->all()
                : $cotizacion->tarifas()->pluck('tarifas.id')->all();
            if ($rechazo = $this->rechazoEspaciosFueraDeOferta($tarifaIds, (int) $request->input('evento_id', $cotizacion->evento_id))) {
                return $rechazo;
            }
        }

        // Al cambiar fechas o fases se validan de nuevo las fases (las enviadas o, si no, las guardadas)
        $fases = null;
        if ($request->hasAny(['fecha_ini', 'fecha_fin', 'fases'])) {
            $fases = FaseOcupacion::validar([
                'fecha_ini' => $request->input('fecha_ini', $cotizacion->fecha_ini),
                'fecha_fin' => $request->input('fecha_fin', $cotizacion->fecha_fin),
                'fases' => $request->input('fases', $cotizacion->fasesOrdenadas()),
            ]);
        }

        if ($rechazo = $this->rechazoDatosBloqueados($request, $cotizacion, $fases)) {
            return $rechazo;
        }

        // Si se actualizan tarifas, fechas o fases, los espacios deben seguir disponibles
        if ($request->has('tarifas') || $fases !== null) {
            $tarifaIds = $request->has('tarifas')
                ? collect($request->tarifas)->pluck('id')->filter()->all()
                : $cotizacion->tarifas()->pluck('tarifas.id')->all();
            $ventana = Cotizacion::ventanaSolicitada(
                $request->input('fecha_ini', $cotizacion->fecha_ini),
                $request->input('fecha_fin', $cotizacion->fecha_fin),
                $fases ?? $cotizacion->fasesOrdenadas()
            );
            if ($rechazo = $this->rechazoEspaciosOcupados($tarifaIds, $ventana, $cotizacion->id)) {
                return $rechazo;
            }
        }

        return DB::transaction(function () use ($request, $cotizacion, $fases) {
            // Guardamos los cambios realizados (opcionalmente)
            $oldData = $cotizacion->toArray() + ['fases' => $cotizacion->fasesOrdenadas()];
            
            $cotizacion->update($request->only(['nombre_evento', 'descripcion', 'fecha_ini', 'fecha_fin', 'vencido', 'evento_id']));
            if ($fases !== null) {
                $cotizacion->guardarFases($fases);
            }

            if ($request->has('clientes')) {
                $syncData = [];
                foreach ($request->clientes as $cliente) {
                    $syncData[$cliente['id']] = ['estado' => true];
                }
                $cotizacion->clientes()->sync($syncData);
            }

            if ($request->has('servicios')) {
                $syncData = [];
                foreach ($request->servicios as $servicio) {
                    $syncData[$servicio['id']] = [
                        'cantidad' => $servicio['cantidad'],
                        'dias' => $servicio['dias'],
                        'precio_aplicado' => $servicio['precio_aplicado'],
                        'estado' => $servicio['estado'] ?? true
                    ];
                }
                CotizacionServicio::withoutEvents(function () use ($cotizacion, $syncData) {
                    $cotizacion->servicios()->sync($syncData);
                });
            }

            if ($request->has('tarifas')) {
                $syncData = [];
                foreach ($request->tarifas as $tarifa) {
                    $syncData[$tarifa['id']] = [
                        'dias' => $tarifa['dias'],
                        'precio_aplicado' => $tarifa['precio_aplicado'],
                        'estado' => $tarifa['estado'] ?? true
                    ];
                }
                CotizacionTarifa::withoutEvents(function () use ($cotizacion, $syncData) {
                    $cotizacion->tarifas()->sync($syncData);
                });
            }

            // Recalcular totales una sola vez después de sincronizar relaciones
            $cotizacion->refreshTotals();

            // Registrar en el historial
            CotizacionHistorial::create([
                'cotizacion_id' => $cotizacion->id,
                'user_id' => Auth::id() ?? 1, // Fallback si no hay sesión para pruebas
                'accion' => 'actualizacion',
                'motivo' => $request->motivo ?? 'Actualización de cotización',
                'cambios' => [
                    'antes' => $oldData,
                    'despues' => $cotizacion->fresh()->toArray() + ['fases' => $cotizacion->fresh()->fasesOrdenadas()]
                ]
            ]);

            return response()->json($cotizacion->load(['clientes', 'servicios', 'tarifas', 'fases', 'historial.user']));
        });
    }

    public function destroy(string $id)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($id);

        if (!$cotizacion->puedeModificarPaso1(Auth::user())) {
            return response()->json([
                'message' => $cotizacion->alcanzo(Estado::VERIFICACION_UAF)
                    ? 'La cotización está bloqueada porque el expediente ya fue enviado al siguiente paso.'
                    : 'Solo el ejecutivo que creó la cotización puede modificarla.',
            ], $cotizacion->alcanzo(Estado::VERIFICACION_UAF) ? 422 : 403);
        }
        $cotizacion->delete();
        return response()->json(['message' => 'Cotización eliminada correctamente']);
    }

    public function preview(Request $request)
    {
        try {
            app()->setLocale('es');
            $cotizacion = $request->all();
            
            if(!isset($cotizacion['codigo'])) {
                $cotizacion['codigo'] = 'NO REGISTRADO - VISTA PREVIA';
                $cotizacion['is_preview'] = true;
            }

            // 1. Hidratar Evento
            $evento = Evento::find($cotizacion['evento_id'] ?? null);
            $cotizacion['tipo_evento_nombre'] = $evento ? $evento->descripcion : 'Evento Desconocido';
            $cotizacion['nombre_evento'] = $cotizacion['nombre_evento'] ?? ($cotizacion['descripcion'] ?? 'Evento');
            
            // Rango de fechas
            $fIni = isset($cotizacion['fecha_ini']) ? Carbon::parse($cotizacion['fecha_ini'])->translatedFormat('d \d\e F \d\e Y') : date('d \d\e F \d\e Y');
            $fFin = isset($cotizacion['fecha_fin']) ? Carbon::parse($cotizacion['fecha_fin'])->translatedFormat('d \d\e F \d\e Y') : date('d \d\e F \d\e Y');
            $cotizacion['fecha_rango'] = $fIni . ' al ' . $fFin;
            $cotizacion['temporada_label'] = 'Vista Previa';
            $cotizacion['fecha_emision'] = Carbon::now()->translatedFormat('d \d\e F \d\e Y');
            $cotizacion['anio_gestion'] = Carbon::now()->format('Y');
            $cotizacion['user_nombre'] = Auth::user()?->name ?? 'Ejecutivo Comercial';

            // 2. Hidratar Clientes (Buscar temporal o numérico)
            $clientePrincipal = null;
            $contactoInfo = null;

            if (!empty($cotizacion['clientes'])) {
                $cData = $cotizacion['clientes'][0];
                if (isset($cData['id']) && is_numeric($cData['id'])) {
                    $clientePrincipal = Cliente::find($cData['id']);
                } else {
                    $clientePrincipal = (object) $cData; // Soporte para clientes inyectados en vista previa
                }
                
                if (isset($cotizacion['clientes'][1])) {
                    $contData = $cotizacion['clientes'][1];
                    if (isset($contData['id']) && is_numeric($contData['id'])) {
                        $contactoInfo = Cliente::find($contData['id']);
                    } else {
                        $contactoInfo = (object) $contData;
                    }
                } else {
                    $contactoInfo = $clientePrincipal;
                }
            }

            if ($clientePrincipal && isset($clientePrincipal->nombre)) {
                $cotizacion['entidad_nombre'] = $clientePrincipal->nombre;
                $cotizacion['nit'] = $clientePrincipal->ci_nit ?? $clientePrincipal->nit ?? '-';
                
                // Buscar telefono en el contacto o en el cliente
                $telObj = (isset($contactoInfo->telefono) && $contactoInfo->telefono) ? $contactoInfo : $clientePrincipal;
                $tel = $telObj->telefono ?? $telObj->telefono_fijo ?? '';
                if ($tel && !empty($telObj->telefono_codigo)) {
                    $tel = '+' . $telObj->telefono_codigo . ' ' . $tel;
                } elseif ($tel && is_numeric($telObj->id ?? '')) {
                    $tel = '+591 ' . $tel; // Fallback
                }
                $cotizacion['telefono'] = $tel ?: '-';
                
                $cotizacion['contacto_nombre'] = $contactoInfo->nombre ?? 'Contacto';
            } else {
                $cotizacion['entidad_nombre'] = 'Cliente (En borrador)';
                $cotizacion['nit'] = '-';
                $cotizacion['telefono'] = '-';
                $cotizacion['contacto_nombre'] = 'Contacto (En borrador)';
            }

            // 3. Hidratar Espacios a partir de Tarifas
            $totalDias = 0;
            $subtotalEspacios = 0;
            $espaciosMapeados = [];
            if (!empty($cotizacion['tarifas'])) {
                foreach ($cotizacion['tarifas'] as $tarifa) {
                    $tarifaModel = Tarifa::with('espacio')->find($tarifa['id'] ?? null);
                    $nombreEspacio = ($tarifaModel && $tarifaModel->espacio) ? $tarifaModel->espacio->nombre : 'Espacio Borrador';
                    
                    $dias = floatval($tarifa['dias'] ?? 1);
                    $precio = floatval($tarifa['precio_aplicado'] ?? 0);
                    $sub = $dias * $precio;
                    $subtotalEspacios += $sub;
                    if ($dias > $totalDias) $totalDias = $dias;

                    $espaciosMapeados[] = [
                        'nombre' => $nombreEspacio,
                        'precio_dia' => $precio,
                        'dias' => $dias,
                        'subtotal' => $sub
                    ];
                }
            }
            $cotizacion['espacios'] = $espaciosMapeados;
            $cotizacion['total_dias'] = $totalDias > 0 ? $totalDias : 1;
            $cotizacion['subtotal_espacios'] = $subtotalEspacios;

            // 4. Hidratar Servicios
            $subtotalServicios = 0;
            $serviciosMapeados = [];
            if (!empty($cotizacion['servicios'])) {
                foreach ($cotizacion['servicios'] as $servicio) {
                    $servicioModel = Servicio::find($servicio['id'] ?? null);
                    $nombreServicio = $servicioModel ? $servicioModel->nombre : 'Servicio Borrador';
                    
                    $cantidad = floatval($servicio['cantidad'] ?? 1);
                    $dias = floatval($servicio['dias'] ?? 1);
                    $precio = floatval($servicio['precio_aplicado'] ?? 0);
                    $sub = $cantidad * $dias * $precio;
                    $subtotalServicios += $sub;

                    $serviciosMapeados[] = [
                        'nombre' => $nombreServicio,
                        'cantidad' => $cantidad,
                        'dias' => $dias,
                        'precio' => $precio,
                        'subtotal' => $sub
                    ];
                }
            }
            $cotizacion['servicios'] = $serviciosMapeados;
            $cotizacion['subtotal_servicios'] = $subtotalServicios;
            $cotizacion['total'] = $subtotalEspacios + $subtotalServicios;
            
            // Cargar Logo como Base64 para máxima compatibilidad con DomPDF
            $logoPath = public_path('image/logo.png');
            $logoBase64 = '';
            if (file_exists($logoPath)) {
                $type = pathinfo($logoPath, PATHINFO_EXTENSION);
                $data = file_get_contents($logoPath);
                $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
            }

            // Configuración para optimizar rendimiento y compatibilidad
            $pdf = Pdf::loadView('cotizaciones.pdf', compact('cotizacion', 'logoBase64'))
                ->setPaper('a4', 'portrait')
                ->setOptions([
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'defaultFont' => 'sans-serif'
                ]);

            return $pdf->stream('preview.pdf');
        } catch (\Exception $e) {
            \Log::error("Error en PDF Preview: " . $e->getMessage());
            return response()->json([
                'error' => 'Error al generar el PDF',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function imprimir($id)
    {
        try {
            app()->setLocale('es');
            $cotModel = Cotizacion::with(['user', 'evento', 'clientes', 'servicios', 'tarifas.espacio'])->findOrFail($id);
            
            $cotizacion = [
                'codigo' => $cotModel->codigo,
                'is_preview' => false,
                'nombre_evento' => $cotModel->nombre_evento ?: $cotModel->descripcion,
                'tipo_evento_nombre' => $cotModel->evento ? $cotModel->evento->descripcion : 'Evento Desconocido',
                'temporada_label' => 'Cotización Oficial',
                'descripcion' => $cotModel->descripcion,
                'fecha_emision' => $cotModel->created_at ? Carbon::parse($cotModel->created_at)->translatedFormat('d \d\e F \d\e Y') : Carbon::now()->translatedFormat('d \d\e F \d\e Y'),
                'anio_gestion' => $cotModel->created_at ? Carbon::parse($cotModel->created_at)->format('Y') : Carbon::now()->format('Y'),
                'user_nombre' => $cotModel->user ? $cotModel->user->name : (Auth::user()?->name ?? 'Ejecutivo Comercial'),
            ];
            
            $fIni = Carbon::parse($cotModel->fecha_ini)->translatedFormat('d \d\e F \d\e Y');
            $fFin = Carbon::parse($cotModel->fecha_fin)->translatedFormat('d \d\e F \d\e Y');
            $cotizacion['fecha_rango'] = $fIni . ' al ' . $fFin;
            
            $clientePrincipal = $cotModel->clientes->firstWhere('tipo_cliente_id', 1) ?? $cotModel->clientes->first();
            $contactoInfo = $cotModel->clientes->first(function ($c) {
                return $c->tipo_cliente_id === 2 && ($c->pivot->estado ?? true);
            }) ?? $cotModel->clientes->firstWhere('tipo_cliente_id', 2) ?? $clientePrincipal;
            
            if ($clientePrincipal) {
                $cotizacion['entidad_nombre'] = $clientePrincipal->nombre;
                $cotizacion['nit'] = $clientePrincipal->ci_nit ?? $clientePrincipal->nit ?? '-';
                
                $telObj = ($contactoInfo && $contactoInfo->telefono) ? $contactoInfo : $clientePrincipal;
                $tel = $telObj->telefono ?? $telObj->telefono_fijo ?? '';
                if ($tel && !empty($telObj->telefono_codigo)) {
                    $tel = '+' . $telObj->telefono_codigo . ' ' . $tel;
                }
                $cotizacion['telefono'] = $tel ?: '-';
                $cotizacion['contacto_nombre'] = $contactoInfo ? $contactoInfo->nombre : 'Contacto';
            }
            
            $totalDias = 0;
            $espaciosMapeados = [];
            foreach ($cotModel->tarifas as $tarifa) {
                $dias = floatval($tarifa->pivot->dias ?? 1);
                $precio = floatval($tarifa->pivot->precio_aplicado ?? 0);
                $sub = $dias * $precio;
                if ($dias > $totalDias) $totalDias = $dias;

                $espaciosMapeados[] = [
                    'nombre' => $tarifa->espacio ? $tarifa->espacio->nombre : 'Espacio',
                    'precio_dia' => $precio,
                    'dias' => $dias,
                    'subtotal' => $sub
                ];
            }
            $cotizacion['espacios'] = $espaciosMapeados;
            $cotizacion['total_dias'] = $totalDias > 0 ? $totalDias : 1;
            $cotizacion['subtotal_espacios'] = $cotModel->monto_tarifas;
            
            $serviciosMapeados = [];
            foreach ($cotModel->servicios as $servicio) {
                $cantidad = floatval($servicio->pivot->cantidad ?? 1);
                $dias = floatval($servicio->pivot->dias ?? 1);
                $precio = floatval($servicio->pivot->precio_aplicado ?? 0);
                $sub = $cantidad * $dias * $precio;

                $serviciosMapeados[] = [
                    'nombre' => $servicio->nombre,
                    'cantidad' => $cantidad,
                    'dias' => $dias,
                    'precio' => $precio,
                    'subtotal' => $sub
                ];
            }
            $cotizacion['servicios'] = $serviciosMapeados;
            $cotizacion['subtotal_servicios'] = $cotModel->monto_servicios;
            $cotizacion['total'] = $cotModel->monto_total;
            
            $logoPath = public_path('image/logo.png');
            $logoBase64 = '';
            if (file_exists($logoPath)) {
                $type = pathinfo($logoPath, PATHINFO_EXTENSION);
                $data = file_get_contents($logoPath);
                $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
            }

            $pdf = Pdf::loadView('cotizaciones.pdf', compact('cotizacion', 'logoBase64'))
                ->setPaper('a4', 'portrait')
                ->setOptions([
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'defaultFont' => 'sans-serif'
                ]);

            // Reemplazar la barra inclinada '/' por un guion '-' para el nombre del archivo
            $nombreArchivo = str_replace('/', '-', $cotModel->codigo) . '.pdf';
            return $pdf->stream($nombreArchivo);
        } catch (\Exception $e) {
            \Log::error("Error en PDF Imprimir: " . $e->getMessage());
            return response()->json(['error' => 'Error al generar el PDF', 'message' => $e->getMessage()], 500);
        }
    }

    public function subirDocumentosBase(Request $request, string $id)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($id);

        if (!$cotizacion->puedeModificarPaso1(Auth::user())) {
            return response()->json([
                'message' => $cotizacion->alcanzo(Estado::VERIFICACION_UAF)
                    ? 'Los documentos base están bloqueados porque el expediente ya fue enviado al siguiente paso.'
                    : 'Solo el ejecutivo que creó la cotización puede modificar sus documentos base.',
            ], $cotizacion->alcanzo(Estado::VERIFICACION_UAF) ? 422 : 403);
        }

        $request->validate([
            'solicitud_arrendamiento' => [
                'nullable', 'file', 'extensions:pdf', 'max:10240',
                function ($attribute, $value, $fail) {
                    if ($value && $value->isValid()) {
                        $header = @file_get_contents($value->getRealPath(), false, null, 0, 100);
                        if ($header !== false && (str_contains(strtolower($header), '<!doctype') || str_contains(strtolower($header), '<html'))) {
                            $fail('El archivo de Solicitud de Arrendamiento es una página web (HTML) y no un documento PDF válido.');
                        }
                    }
                }
            ],
            'verificacion_habilitacion' => [
                'nullable', 'file', 'extensions:pdf', 'max:10240',
                function ($attribute, $value, $fail) {
                    if ($value && $value->isValid()) {
                        $header = @file_get_contents($value->getRealPath(), false, null, 0, 100);
                        if ($header !== false && (str_contains(strtolower($header), '<!doctype') || str_contains(strtolower($header), '<html'))) {
                            $fail('El archivo de Verificación de Habilitación es una página web (HTML) y no un documento PDF válido.');
                        }
                    }
                }
            ],
        ], [
            'solicitud_arrendamiento.extensions' => 'El archivo de Solicitud de Arrendamiento debe ser de formato PDF (.pdf).',
            'solicitud_arrendamiento.max' => 'La Solicitud de Arrendamiento no puede superar los 10 MB.',
            'verificacion_habilitacion.extensions' => 'El archivo de Verificación de Habilitación debe ser de formato PDF (.pdf).',
            'verificacion_habilitacion.max' => 'La Verificación de Habilitación no puede superar los 10 MB.',
        ]);

        $updates = [];
        if ($request->hasFile('solicitud_arrendamiento')) {
            $ext = strtolower($request->file('solicitud_arrendamiento')->getClientOriginalExtension() ?: 'pdf');
            $filename = \Illuminate\Support\Str::random(40) . '.' . $ext;
            $updates['solicitud_arrendamiento_path'] = $request->file('solicitud_arrendamiento')
                ->storeAs("expedientes/{$cotizacion->id}/documentos", $filename, 'public');
        }

        if ($request->hasFile('verificacion_habilitacion')) {
            $ext = strtolower($request->file('verificacion_habilitacion')->getClientOriginalExtension() ?: 'pdf');
            $filename = \Illuminate\Support\Str::random(40) . '.' . $ext;
            $updates['verificacion_habilitacion_path'] = $request->file('verificacion_habilitacion')
                ->storeAs("expedientes/{$cotizacion->id}/documentos", $filename, 'public');
        }

        if (!empty($updates)) {
            $cotizacion->update($updates);
        }

        // Si se subió el PDF firmado de Verificación de Habilitación, bloquear edición del formulario
        if (!empty($updates['verificacion_habilitacion_path'])) {
            \App\Models\VerificacionHabilitacion::where('cotizacion_id', $cotizacion->id)
                ->update(['bloqueado' => true]);
            \App\Models\CotizacionDocumento::where('cotizacion_id', $cotizacion->id)
                ->where('codigo_tipo', 'VERIFICACION_HABILITACION')
                ->update([
                    'pdf_firmado_path' => $updates['verificacion_habilitacion_path'],
                    'fecha_firma' => \Carbon\Carbon::now(),
                    'bloqueado' => true,
                ]);
        }

        return response()->json([
            'message' => 'Documentos base actualizados exitosamente.',
            'solicitud_arrendamiento_path' => $cotizacion->solicitud_arrendamiento_path,
            'verificacion_habilitacion_path' => $cotizacion->verificacion_habilitacion_path,
            'cotizacion' => $cotizacion->fresh(['user', 'evento', 'clientes', 'servicios', 'tarifas.evento', 'tarifas.espacio', 'documentos', 'verificacionHabilitacion.usuario'])
        ]);
    }
}

