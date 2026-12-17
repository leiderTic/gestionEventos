<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cotizacion extends Model
{
    use SoftDeletes;
    protected $table = "cotizaciones";

    // Datos de la cotización que cita cada documento: al firmarlo dejan de poder editarse (datosBloqueados)
    private const DATOS_POR_DOCUMENTO = [
        'VERIFICACION_HABILITACION' => ['evento_id', 'nombre_evento', 'fechas', 'espacios'],
        'RESPUESTA_ARRENDAMIENTO' => ['evento_id', 'nombre_evento', 'fechas', 'espacios', FaseOcupacion::MONTAJE, FaseOcupacion::DESMONTAJE],
        'RESPUESTA_SERVICIOS_ADICIONALES' => ['evento_id', 'nombre_evento', 'fechas', 'servicios'],
        // Cita los montos: días y cantidades cambian el total
        'EMISION_FACTURA' => ['evento_id', 'nombre_evento', 'fechas', 'espacios', 'dias', 'servicios'],
    ];

    protected $fillable = [
        "codigo",
        "correlativo",
        "descripcion",
        "nombre_evento",
        "fecha_ini",
        "fecha_fin",
        "estado_id",
        "vencido",
        "user_id",
        "evento_id",
        "solicitud_arrendamiento_path",
        "verificacion_habilitacion_path",
        "monto_tarifas",
        "monto_servicios",
        "monto_total",
        "monto_total_pagado",
    ];

    /** El estado vigente (con su área responsable) acompaña siempre al expediente. */
    protected $with = ['estado'];

    protected $casts = [
        "fecha_ini" => "date",
        "fecha_fin" => "date",
        "vencido" => "boolean",
        "monto_tarifas" => "decimal:2",
        "monto_servicios" => "decimal:2",
        "monto_total" => "decimal:2",
        "monto_total_pagado" => "decimal:2",
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function estado()
    {
        return $this->belongsTo(Estado::class);
    }

    public function historialEstados()
    {
        return $this->hasMany(CotizacionEstadoHistorial::class)->orderBy('fecha_inicio');
    }

    /** ¿El expediente está exactamente en este estado? */
    public function estaEn(string $codigo): bool
    {
        return (int) $this->estado_id === Estado::idDe($codigo);
    }

    /** ¿El expediente está en alguno de estos estados? */
    public function estaEnAlguno(array $codigos): bool
    {
        return in_array(Estado::codigoDe((int) $this->estado_id), $codigos, true);
    }

    /** Revisión de UAF en curso (['revisa' => etapa de cobro, 'devuelve_a' => etapa de Comercial]) o null. */
    public function revisionUafActual(): ?array
    {
        return Estado::REVISIONES_UAF[Estado::codigoDe((int) $this->estado_id)] ?? null;
    }

    /** Nota de Emisión de Factura registrada en una etapa de cobro (por defecto, la etapa actual). */
    public function emisionFacturaDe(?string $etapa = null): ?CotizacionDocumento
    {
        return CotizacionDocumento::where('cotizacion_id', $this->id)
            ->where('codigo_tipo', 'EMISION_FACTURA')
            ->where('estado_id', $etapa ? Estado::idDe($etapa) : $this->estado_id)
            ->first();
    }

    /** ¿El expediente ya llegó a este estado o lo superó? */
    public function alcanzo(string $codigo): bool
    {
        return (int) ($this->estado?->orden ?? 0) >= Estado::ordenDe($codigo);
    }

    /**
     * Mueve el expediente a otro estado cerrando el tramo vigente del historial.
     */
    public function cambiarEstado(string $codigo, ?User $user, ?string $observacion = null): void
    {
        $nuevoEstadoId = Estado::idDe($codigo);
        $ahora = now();

        \Illuminate\Support\Facades\DB::transaction(function () use ($nuevoEstadoId, $user, $observacion, $ahora) {
            $this->historialEstados()->whereNull('fecha_fin')->update(['fecha_fin' => $ahora]);

            $this->estado_id = $nuevoEstadoId;
            $this->save();

            $this->historialEstados()->create([
                'estado_id' => $nuevoEstadoId,
                'user_id' => $user?->id,
                'fecha_inicio' => $ahora,
                'observacion' => $observacion,
            ]);
        });

        $this->load('estado');
    }

    public function scopeEnEstado($query, string $codigo)
    {
        return $query->where('cotizaciones.estado_id', Estado::idDe($codigo));
    }

    public function scopeDesdeEstado($query, string $codigo)
    {
        return $query->whereIn('cotizaciones.estado_id', Estado::idsDesde($codigo));
    }

    public function scopeAntesDeEstado($query, string $codigo)
    {
        return $query->whereIn('cotizaciones.estado_id', Estado::idsAntesDe($codigo));
    }

    public function evento()
    {
        return $this->belongsTo(Evento::class);
    }

    public function clientes()
    {
        return $this->belongsToMany(Cliente::class, 'cotizacion_cliente')
                    ->withPivot('estado')
                    ->withTimestamps()
                    ->withTrashed();
    }

    public function servicios()
    {
        return $this->belongsToMany(Servicio::class, 'cotizacion_servicio')
                    ->using(CotizacionServicio::class)
                    ->withPivot('cantidad', 'dias', 'precio_aplicado', 'estado')
                    ->withTimestamps();
    }

    public function tarifas()
    {
        return $this->belongsToMany(Tarifa::class, 'cotizacion_tarifa')
                    ->using(CotizacionTarifa::class)
                    ->withPivot('dias', 'precio_aplicado', 'estado')
                    ->withTimestamps();
    }

    public function verificacionHabilitacion()
    {
        return $this->hasOne(VerificacionHabilitacion::class, 'cotizacion_id');
    }

    public function documentos()
    {
        return $this->hasMany(CotizacionDocumento::class, 'cotizacion_id');
    }

    /** Fechas de premontaje, montaje, desmontaje y postmontaje (catálogo fases_ocupacion). */
    public function fases()
    {
        return $this->hasMany(CotizacionFase::class, 'cotizacion_id');
    }

    /** Fases en orden del catálogo, con su código y nombre (Y-m-d). */
    public function fasesOrdenadas(): array
    {
        return $this->fases->loadMissing('fase')->sortBy(fn($f) => $f->fase?->orden)->map(fn($f) => [
            'fase_ocupacion_id' => $f->fase_ocupacion_id,
            'codigo' => $f->fase?->codigo,
            'nombre' => $f->fase?->nombre,
            'respecto_evento' => $f->fase?->respecto_evento,
            'fecha_inicio' => $f->fecha_inicio?->toDateString(),
            'fecha_fin' => $f->fecha_fin?->toDateString(),
        ])->values()->all();
    }

    /** Inicio y fin de una fase por su código (Y-m-d), o null si la cotización no la tiene. */
    public function fechasDeFase(string $codigo): ?array
    {
        $fase = collect($this->fasesOrdenadas())->firstWhere('codigo', $codigo);

        return $fase ? [$fase['fecha_inicio'], $fase['fecha_fin']] : null;
    }

    /**
     * Datos que ya no se pueden editar => título del documento firmado que los cita. Montaje y Desmontaje solo si
     * tienen fechas: vacíos se pueden registrar todavía.
     */
    public function datosBloqueados(): array
    {
        $bloqueados = [];
        $firmados = $this->documentos()->whereIn('codigo_tipo', array_keys(self::DATOS_POR_DOCUMENTO))
            ->whereNotNull('pdf_firmado_path')->with('plantilla')->orderBy('id')->get();
        foreach ($firmados as $doc) {
            foreach (self::DATOS_POR_DOCUMENTO[$doc->codigo_tipo] as $dato) {
                $bloqueados[$dato] ??= $doc->plantilla?->titulo ?? $doc->codigo_tipo;
            }
        }

        return array_filter($bloqueados, fn($_, $dato) => !in_array($dato, [FaseOcupacion::MONTAJE, FaseOcupacion::DESMONTAJE], true)
            || $this->fechasDeFase($dato), ARRAY_FILTER_USE_BOTH);
    }

    /** Títulos de los documentos generados y aún sin firmar que citan datos de la cotización (hay que regenerarlos si cambian). */
    public function documentosPorActualizar(): array
    {
        return $this->documentos()->whereIn('codigo_tipo', array_keys(self::DATOS_POR_DOCUMENTO))
            ->whereNull('pdf_firmado_path')->with('plantilla')->orderBy('id')->get()
            ->map(fn($d) => $d->plantilla?->titulo ?? $d->codigo_tipo)->all();
    }

    /** Reemplaza las fases de la cotización (ya validadas por FaseOcupacion::validar). */
    public function guardarFases(array $fases): void
    {
        $this->fases()->delete();
        $this->fases()->createMany($fases);
        $this->unsetRelation('fases');
    }

    /**
     * SQL del primer y último día en que la cotización {$alias} ocupa sus espacios: de la primera fase
     * de antes del evento a la última de después; el lado que no tenga fases, un día de margen.
     */
    public static function sqlVentanaOcupacion(string $alias = 'c'): array
    {
        $fases = fn(string $agregado, string $columna, string $lado) => "(SELECT {$agregado}(cf.{$columna}) FROM cotizacion_fases cf"
            . " JOIN fases_ocupacion fo ON fo.id = cf.fase_ocupacion_id WHERE cf.cotizacion_id = {$alias}.id AND fo.respecto_evento = '{$lado}')";

        return [
            'COALESCE(' . $fases('MIN', 'fecha_inicio', FaseOcupacion::ANTES) . ", ({$alias}.fecha_ini - INTERVAL '1 day')::date)",
            'COALESCE(' . $fases('MAX', 'fecha_fin', FaseOcupacion::DESPUES) . ", ({$alias}.fecha_fin + INTERVAL '1 day')::date)",
        ];
    }

    /** Ventana pedida al cotizar (Y-m-d): de la primera a la última fase; el lado sin fases, un día de margen. */
    public static function ventanaSolicitada(string $fechaIni, string $fechaFin, array $fases = []): array
    {
        $ymd = fn($f) => \Carbon\Carbon::parse($f)->toDateString();
        $lados = $fases ? FaseOcupacion::pluck('respecto_evento', 'id') : collect();
        $del = fn(string $lado) => collect($fases)->filter(fn($f) => $lados[$f['fase_ocupacion_id']] === $lado);

        return [
            $del(FaseOcupacion::ANTES)->map(fn($f) => $ymd($f['fecha_inicio']))->min() ?? \Carbon\Carbon::parse($fechaIni)->subDay()->toDateString(),
            $del(FaseOcupacion::DESPUES)->map(fn($f) => $ymd($f['fecha_fin']))->max() ?? \Carbon\Carbon::parse($fechaFin)->addDay()->toDateString(),
        ];
    }

    /**
     * Espacios ocupados (reservados: anticipo validado) por otras cotizaciones vigentes cuya ventana de
     * ocupación cruza [$desde, $hasta]. Consulta base: cada uso agrega sus columnas.
     */
    public static function consultaEspaciosOcupados(string $desde, string $hasta, ?int $excluirId = null)
    {
        [$inicio, $fin] = self::sqlVentanaOcupacion('c');

        return \Illuminate\Support\Facades\DB::table('cotizacion_tarifa as ct')
            ->join('tarifas as t', 'ct.tarifa_id', '=', 't.id')
            ->join('espacios as e', 't.espacio_id', '=', 'e.id')
            ->join('cotizaciones as c', 'ct.cotizacion_id', '=', 'c.id')
            ->whereNull('c.deleted_at')
            ->where('c.vencido', false)
            ->where(self::condicionOcupacion('c'))
            ->whereRaw("{$inicio} <= ?", [$hasta])
            ->whereRaw("{$fin} >= ?", [$desde])
            ->when($excluirId, fn($q) => $q->where('c.id', '!=', $excluirId));
    }

    /** Mensaje si algún espacio de esas tarifas ya está reservado por otra cotización en la ventana [desde, hasta], o null. */
    public static function choqueDeEspacios(array $tarifaIds, array $ventana, ?int $excluirId = null): ?string
    {
        if (!$tarifaIds) {
            return null;
        }
        $colisiones = self::consultaEspaciosOcupados($ventana[0], $ventana[1], $excluirId)
            ->whereIn('t.espacio_id', Tarifa::whereIn('id', $tarifaIds)->pluck('espacio_id')->unique()->all())
            ->select(['e.nombre as espacio_nombre', 'c.codigo as cotizacion_codigo'])
            ->distinct()
            ->get();

        return $colisiones->isEmpty() ? null : 'El/Los espacio(s) [' . $colisiones->pluck('espacio_nombre')->unique()->implode(', ')
            . '] se encuentra(n) reservado(s) entre el premontaje y el postmontaje por [' . $colisiones->pluck('cotizacion_codigo')->unique()->implode(', ') . '].';
    }

    /**
     * Días que el expediente ocupa sus espacios (Y-m-d) y sus `tramos` para el calendario. Cada lado del evento
     * sale de las fases registradas al cotizar; si no tiene, de las fechas del Acta o de la nota de arrendamiento
     * y, sin ninguna, es el día de margen que se bloquea ("Sin fecha definida"). Requiere fases.fase y
     * documentos.acta.condiciones.
     */
    public function periodoOcupacion(): array
    {
        $ymd = fn($f) => $f ? \Carbon\Carbon::parse($f)->toDateString() : null;
        $dia = fn(string $f, int $dias) => \Carbon\Carbon::parse($f)->addDays($dias)->toDateString();
        $inicioEvento = $ymd($this->fecha_ini);
        $finEvento = $ymd($this->fecha_fin);

        $condiciones = $this->documentos->firstWhere('codigo_tipo', 'ACTA_REUNION_OPERATIVA')?->acta?->condiciones ?? collect();
        $nota = $this->documentos->firstWhere('codigo_tipo', 'RESPUESTA_ARRENDAMIENTO')?->snapshot_datos ?? [];
        $delActa = fn(string $fase) => $condiciones->whereIn('codigo', ActaCondicion::codigosDeFase($fase))->filter(fn($c) => $c->fecha_desde);
        $tramo = fn(?string $fase, string $desde, string $hasta) => [
            'codigo' => $fase,
            'nombre' => $fase ? FaseOcupacion::nombreDe($fase) : 'Sin fecha definida',
            'fecha_inicio' => $desde,
            'fecha_fin' => $hasta,
        ];

        $fases = collect($this->fasesOrdenadas());
        $antes = $fases->where('respecto_evento', FaseOcupacion::ANTES);
        if ($antes->isEmpty()) {
            $fecha = $ymd($delActa('montaje')->min('fecha_desde')) ?? $ymd($nota['fecha_montaje'] ?? null);
            $desde = $fecha ?? $dia($inicioEvento, -1);
            $antes = $desde < $inicioEvento ? collect([$tramo($fecha ? FaseOcupacion::MONTAJE : null, $desde, $dia($inicioEvento, -1))]) : $antes;
        }
        $despues = $fases->where('respecto_evento', FaseOcupacion::DESPUES);
        if ($despues->isEmpty()) {
            $fecha = $ymd($delActa('desmontaje')->map(fn($c) => $c->fecha_hasta ?? $c->fecha_desde)->max()) ?? $ymd($nota['fecha_desmontaje'] ?? null);
            $hasta = $fecha ?? $dia($finEvento, 1);
            $despues = $hasta > $finEvento ? collect([$tramo($fecha ? FaseOcupacion::DESMONTAJE : null, $dia($finEvento, 1), $hasta)]) : $despues;
        }

        return [
            'montaje' => min($inicioEvento, $antes->min('fecha_inicio') ?? $inicioEvento),
            'desmontaje' => max($finEvento, $despues->max('fecha_fin') ?? $finEvento),
            'tramos' => $antes->concat($despues)->values()->all(),
        ];
    }

    /**
     * Expedientes cuyo periodo de ocupación (periodoOcupacion) puede cruzar el rango: compara con la fecha
     * más temprana y la más tardía entre evento (con su día de margen), fases, Acta y nota (filtro amplio; el exacto lo hace periodoOcupacion).
     */
    public function scopeOcupacionCruza($query, string $desde, string $hasta)
    {
        $documento = fn(string $tipo) => "FROM cotizacion_documentos d WHERE d.cotizacion_id = cotizaciones.id AND d.codigo_tipo = '{$tipo}'";
        $acta = fn(string $fase, string $columna) => "(SELECT {$columna} FROM acta_condiciones ac JOIN actas a ON a.id = ac.acta_id JOIN cotizacion_documentos d ON d.id = a.cotizacion_documento_id"
            . " WHERE d.cotizacion_id = cotizaciones.id AND ac.codigo IN ('" . implode("','", ActaCondicion::codigosDeFase($fase)) . "'))";
        $nota = fn(string $clave, string $agregado) => "(SELECT {$agregado}(NULLIF(d.snapshot_datos->>'{$clave}', '')::date) " . $documento('RESPUESTA_ARRENDAMIENTO') . ')';

        $fases = fn(string $agregado, string $columna) => "(SELECT {$agregado}(cf.{$columna}) FROM cotizacion_fases cf WHERE cf.cotizacion_id = cotizaciones.id)";

        return $query
            ->whereRaw("LEAST((cotizaciones.fecha_ini - INTERVAL '1 day')::date, " . $fases('MIN', 'fecha_inicio') . ', ' . $acta('montaje', 'MIN(ac.fecha_desde)') . ', ' . $nota('fecha_montaje', 'MIN') . ') <= ?', [$hasta])
            ->whereRaw("GREATEST((cotizaciones.fecha_fin + INTERVAL '1 day')::date, " . $fases('MAX', 'fecha_fin') . ', ' . $acta('desmontaje', 'MAX(COALESCE(ac.fecha_hasta, ac.fecha_desde))') . ', ' . $nota('fecha_desmontaje', 'MAX') . ') >= ?', [$desde]);
    }

    /**
     * Calcula los montos sin persistirlos.
     * Útil para vistas previas o auditoría previa al guardado.
     */
    public function calculateTotals()
    {
        $montoTarifas = $this->tarifas()
            ->wherePivot('estado', true)
            ->get()
            ->sum(function ($tarifa) {
                return (float)$tarifa->pivot->dias * (float)$tarifa->pivot->precio_aplicado;
            });

        $montoServicios = $this->servicios()
            ->wherePivot('estado', true)
            ->get()
            ->sum(function ($servicio) {
                return (float)$servicio->pivot->cantidad * (float)$servicio->pivot->dias * (float)$servicio->pivot->precio_aplicado;
            });

        return [
            'monto_tarifas' => $montoTarifas,
            'monto_servicios' => $montoServicios,
            'monto_total' => $montoTarifas + $montoServicios
        ];
    }

    /**
     * Recalcula y persiste los montos desnormalizados.
     */
    public function refreshTotals()
    {
        $totals = $this->calculateTotals();
        
        $this->monto_tarifas = $totals['monto_tarifas'];
        $this->monto_servicios = $totals['monto_servicios'];
        $this->monto_total = $totals['monto_total'];

        $this->saveQuietly();
    }

    public function historial()
    {
        return $this->hasMany(CotizacionHistorial::class);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class)->orderBy('tipo_pago_id')->orderBy('nro_cuota');
    }

    /**
     * Recalcula lo pagado del precio con los pagos validados por UAF de los tipos que cubren el precio
     * (la garantía es un depósito aparte y no suma).
     */
    public function recalcularPagado(): void
    {
        $this->update([
            'monto_total_pagado' => $this->pagos()
                ->where('estado_id', EstadoPago::id(EstadoPago::VERIFICADO))
                ->whereHas('tipoPago', fn($q) => $q->where('cubre_precio', true))
                ->sum('monto_pagado'),
        ]);
    }

    /**
     * Condición de ocupación de espacios (para consultas con alias de `cotizaciones`):
     * el espacio se bloquea solo cuando UAF validó al menos el anticipo mínimo.
     */
    public static function condicionOcupacion(string $alias = 'c'): \Closure
    {
        $minimo = TipoPago::porCodigo(TipoPago::ARRENDAMIENTO)->porcentaje_minimo_inicial / 100;

        return fn($q) => $q->where("{$alias}.monto_total_pagado", '>', 0)
            ->whereRaw("{$alias}.monto_total_pagado >= ({$alias}.monto_total * ?)", [$minimo]);
    }

    /**
     * Situación financiera por tipo de pago, con porcentajes, plazos y cuenta desde `tipos_pago`.
     * Los pagos rechazados no cuentan. Desde el estado Acta todos los tipos son obligatorios.
     */
    public function resumenFinanciero(): array
    {
        $total = round((float) $this->monto_total, 2);
        $vigentes = $this->pagos->where('estado_id', '!=', EstadoPago::id(EstadoPago::RECHAZADO));
        $obligatorio = $this->alcanzo(Estado::REUNION_OPERATIVA);

        $tipos = TipoPago::where('activo', true)->orderBy('orden')->get()->map(function (TipoPago $tipo) use ($total, $vigentes) {
            $pagosTipo = $vigentes->where('tipo_pago_id', $tipo->id);
            $requerido = round($total * $tipo->porcentaje_requerido / 100, 2);
            $registrado = round((float) $pagosTipo->sum('monto_pagado'), 2);
            $cuenta = $tipo->cuentaBancaria;

            return [
                'codigo' => $tipo->codigo,
                'nombre' => $tipo->nombre,
                'cubre_precio' => $tipo->cubre_precio,
                'porcentaje_requerido' => $tipo->porcentaje_requerido,
                'porcentaje_minimo_inicial' => $tipo->porcentaje_minimo_inicial,
                'monto_requerido' => $requerido,
                'monto_minimo_inicial' => $tipo->porcentaje_minimo_inicial !== null ? round($total * $tipo->porcentaje_minimo_inicial / 100, 2) : null,
                'registrado' => $registrado,
                'verificado' => round((float) $pagosTipo->where('estado_id', EstadoPago::id(EstadoPago::VERIFICADO))->sum('monto_pagado'), 2),
                'pendiente' => max(0, round($requerido - $registrado, 2)),
                'cuotas' => $pagosTipo->count(),
                'fecha_limite' => $tipo->dias_limite_antes_evento !== null
                    ? $this->fecha_ini?->copy()->subDays($tipo->dias_limite_antes_evento)->toDateString()
                    : null,
                'cuenta' => $cuenta ? ['banco' => $cuenta->banco?->nombre, 'numero' => $cuenta->numero, 'nombre' => $cuenta->nombre, 'titular' => $cuenta->titular] : null,
            ];
        })->values();

        return [
            'monto_total' => $total,
            'tipos' => $tipos,
            'pagos_obligatorios' => $obligatorio,
            'completo' => $tipos->every(fn($t) => $t['pendiente'] <= 0.01),
        ];
    }

    /**
     * Valida el monto de un pago (o del reemplazo de uno pendiente) contra el rango de su tipo:
     * la primera cuota debe alcanzar el mínimo inicial y el acumulado nunca supera lo requerido.
     * Devuelve el mensaje de error o null si es válido.
     */
    public function validarMontoPago(TipoPago $tipo, float $monto, ?Pago $reemplaza = null): ?string
    {
        $total = round((float) $this->monto_total, 2);
        $previos = $this->pagos()
            ->where('tipo_pago_id', $tipo->id)
            ->where('estado_id', '!=', EstadoPago::id(EstadoPago::RECHAZADO))
            ->when($reemplaza, fn($q) => $q->where('id', '!=', $reemplaza->id))
            ->get();
        $monto = round($monto, 2);
        $requerido = round($total * $tipo->porcentaje_requerido / 100, 2);
        $disponible = round($requerido - $previos->sum('monto_pagado'), 2);
        $fmt = fn($v) => number_format($v, 2, '.', ',');

        if ($monto <= 0) {
            return 'El monto debe ser mayor a cero.';
        }
        if ($monto - 0.01 > $disponible) {
            return "{$tipo->nombre}: el monto supera lo requerido (Bs {$fmt($requerido)}); queda por cubrir Bs {$fmt(max(0, $disponible))}.";
        }
        if (!$tipo->permite_parcial && $monto + 0.01 < $disponible) {
            return "{$tipo->nombre}: debe cubrirse en un solo depósito de Bs {$fmt($disponible)}.";
        }
        if ($previos->isEmpty() && $tipo->porcentaje_minimo_inicial !== null) {
            $minimo = round($total * $tipo->porcentaje_minimo_inicial / 100, 2);
            if ($monto + 0.01 < $minimo) {
                return "{$tipo->nombre}: el primer pago (anticipo) debe ser al menos el {$tipo->porcentaje_minimo_inicial}% (Bs {$fmt($minimo)}) y como máximo Bs {$fmt($requerido)}.";
            }
        }

        return null;
    }

    /**
     * El anticipo es el primer pago de arrendamiento no rechazado (si UAF rechaza la cuota 1,
     * el nuevo depósito ocupa la cuota siguiente y pasa a ser el anticipo).
     */
    public function pagoAnticipo(): ?Pago
    {
        $tipo = TipoPago::porCodigo(TipoPago::ARRENDAMIENTO);

        return $this->pagos
            ->where('tipo_pago_id', $tipo->id)
            ->where('estado_id', '!=', EstadoPago::id(EstadoPago::RECHAZADO))
            ->sortBy('nro_cuota')
            ->first();
    }

    /**
     * Registra un depósito como nueva fila con la siguiente cuota de su tipo y el usuario que lo registra.
     */
    public function registrarPago(TipoPago $tipo, array $datos, User $user): Pago
    {
        $siguienteCuota = (int) Pago::where('cotizacion_id', $this->id)->where('tipo_pago_id', $tipo->id)->max('nro_cuota') + 1;

        return $this->pagos()->create($datos + [
            'tipo_pago_id' => $tipo->id,
            'etapa_id' => $this->estado_id,
            'nro_cuota' => $siguienteCuota,
            'estado_id' => EstadoPago::id(EstadoPago::PENDIENTE),
            'user_id' => $user->id,
            'username' => $user->username,
        ]);
    }

    public function respaldos()
    {
        return $this->hasMany(Respaldo::class);
    }

    public function bitacorasComerciales()
    {
        return $this->hasMany(BitacoraComercial::class, 'cotizacion_id');
    }

    public function reserva()
    {
        return $this->hasOne(Reserva::class);
    }

    public function documentosUaf()
    {
        return $this->hasMany(DocumentoUafCotizacion::class, 'cotizacion_id');
    }

    /**
     * El ejecutivo comercial que creó el expediente es su propietario.
     * Ningún rol (ni Administrador) puede modificar archivos de un expediente ajeno.
     */
    public function esPropietario(?User $user): bool
    {
        return $user !== null && (int) $this->user_id === (int) $user->id;
    }

    /**
     * Los datos y archivos del estado Cotización solo pueden modificarse por el propietario
     * mientras el expediente no haya sido enviado a Verificación UAF.
     */
    public function puedeModificarPaso1(?User $user): bool
    {
        return $this->estaEn(Estado::COTIZACION) && $this->esPropietario($user);
    }

    /**
     * Alcance exclusivo para la cartera personal del Ejecutivo Comercial (Mis Cotizaciones).
     * Retorna únicamente las cotizaciones creadas por el usuario autenticado.
     */
    public function scopePropias($query, ?User $user)
    {
        if (!$user || (!$user->can('cotizaciones.ver_propias') && !$user->can('cotizaciones.crear') && !$user->can('cotizaciones.ver_todas'))) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('cotizaciones.user_id', $user->id);
    }

    /**
     * Alcance para la bandeja institucional de seguimiento y revisión por áreas
     * (Administración, Tesorería/UAF, Asesoría Jurídica desde Revisión legal).
     */
    public function scopeBandejaInstitucional($query, ?User $user)
    {
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->can('cotizaciones.ver_todas')) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->whereRaw('1 = 0');

            if ($user->can('uaf.ver_con_boucher')) {
                $q->orWhereIn('cotizaciones.estado_id', Estado::idsDesde(Estado::VERIFICACION_UAF));
            }
            if ($user->can('legal.ver_pagadas')) {
                $q->orWhereIn('cotizaciones.estado_id', Estado::idsDesde(Estado::REVISION_LEGAL));
            }
        });
    }

    /**
     * Visibilidad general combinada (Row-Level Security para detalle y métricas globales).
     *  - cotizaciones.ver_todas   → sin filtro (Administrador)
     *  - cotizaciones.ver_propias → creadas por el usuario (Técnico Comercial)
     *  - uaf.ver_con_boucher      → desde Verificación UAF (Técnico UAF)
     *  - legal.ver_pagadas        → desde Revisión legal (Técnico Legal)
     */
    public function scopeVisiblePara($query, ?User $user)
    {
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->can('cotizaciones.ver_todas')) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->whereRaw('1 = 0');

            if ($user->can('cotizaciones.ver_propias')) {
                $q->orWhere('cotizaciones.user_id', $user->id);
            }
            if ($user->can('uaf.ver_con_boucher')) {
                $q->orWhereIn('cotizaciones.estado_id', Estado::idsDesde(Estado::VERIFICACION_UAF));
            }
            if ($user->can('legal.ver_pagadas')) {
                $q->orWhereIn('cotizaciones.estado_id', Estado::idsDesde(Estado::REVISION_LEGAL));
            }
        });
    }

    public function documentosLegales()
    {
        return $this->hasMany(DocumentoLegalCotizacion::class, 'cotizacion_id');
    }
}
