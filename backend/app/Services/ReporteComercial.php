<?php

namespace App\Services;

use App\Models\Cotizacion;
use App\Models\Estado;
use App\Models\EstadoPago;
use App\Models\Evento;
use App\Models\TipoPago;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Desempeño comercial por técnico: indicadores, embudo por etapa y comparativo. El período es la fecha del evento
 * (gestión = año de cotizaciones.fecha_ini). Se calcula en el servidor y el navegador solo recibe lo agregado y la
 * lista liviana de expedientes para el detalle de cada gráfico.
 */
class ReporteComercial
{
    public function __construct(
        private ?int $gestion = null,
        private ?int $tecnicoId = null,
        private ?int $eventoId = null,
    ) {}

    public function generar(): array
    {
        $estados = Estado::orderBy('orden')->get(['id', 'codigo', 'nombre', 'orden']);
        $expedientes = $this->expedientes();
        $clientes = $this->institucionesPorCotizacion($expedientes->pluck('id'));
        $diasAnticipo = $this->diasHastaAnticipo($expedientes->pluck('id'));

        $expedientes = $expedientes->map(function ($e) use ($clientes, $diasAnticipo) {
            $e->instituciones = $clientes->get($e->id, collect())->pluck('nombre')->unique()->values();
            $e->dias_anticipo = $diasAnticipo->get($e->id);
            return $e;
        });

        return [
            'filtros' => $this->opcionesFiltro(),
            'estados' => $estados,
            'resumen' => $this->indicadores($expedientes, $clientes),
            'embudo' => $this->embudo($expedientes, $estados),
            'tecnicos' => $this->tecnicos($expedientes)->map(function ($t) use ($expedientes, $estados, $clientes) {
                $propios = $expedientes->where('user_id', $t->id);
                return [
                    'id' => $t->id,
                    'nombre' => $t->name,
                    ...$this->indicadores($propios, $clientes),
                    'embudo' => $this->embudo($propios, $estados)->pluck('cantidad', 'codigo'),
                    'por_estado' => $estados->mapWithKeys(fn($estado) => [
                        $estado->codigo => $propios->where('estado_id', $estado->id)->count(),
                    ]),
                ];
            })->values(),
            'expedientes' => $expedientes->values(),
        ];
    }

    /** Cuántos expedientes llegaron a cada etapa: hoy están en ella o más adelante (Cotizacion::alcanzo). */
    private function embudo(Collection $expedientes, Collection $estados): Collection
    {
        return $estados->map(fn($estado) => [
            'codigo' => $estado->codigo,
            'nombre' => $estado->nombre,
            'cantidad' => $expedientes->where('estado_orden', '>=', $estado->orden)->count(),
        ])->values();
    }

    /** Cotizaciones del período con lo que necesitan los gráficos y el detalle. */
    private function expedientes(): Collection
    {
        // Pagó el anticipo mínimo y UAF lo validó: la misma regla que bloquea el espacio (Cotizacion::condicionOcupacion)
        $anticipo = DB::query()->selectRaw('1');
        Cotizacion::condicionOcupacion('c')($anticipo);

        return DB::table('cotizaciones as c')
            ->join('estados as e', 'e.id', '=', 'c.estado_id')
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->leftJoin('eventos as ev', 'ev.id', '=', 'c.evento_id')
            ->whereNull('c.deleted_at')
            ->when($this->gestion, fn($q) => $q->whereYear('c.fecha_ini', $this->gestion))
            ->when($this->tecnicoId, fn($q) => $q->where('c.user_id', $this->tecnicoId))
            ->when($this->eventoId, fn($q) => $q->where('c.evento_id', $this->eventoId))
            ->select([
                'c.id', 'c.codigo', 'c.nombre_evento', 'c.fecha_ini', 'c.fecha_fin', 'c.vencido', 'c.user_id',
                'c.estado_id', 'e.codigo as estado_codigo', 'e.nombre as estado_nombre', 'e.orden as estado_orden',
                'u.name as tecnico', 'ev.descripcion as tipo_evento', 'c.monto_total', 'c.monto_total_pagado',
            ])
            ->selectRaw('exists(' . $anticipo->toSql() . ') as con_anticipo', $anticipo->getBindings())
            // Depósitos que UAF aún no valida (arrendamiento) y garantías validadas: no son recaudación del precio
            ->selectSub($this->sumaPagos(EstadoPago::PENDIENTE, true), 'pendiente_validacion')
            ->selectSub($this->sumaPagos(EstadoPago::VERIFICADO, false), 'garantia_validada')
            ->orderBy('c.fecha_ini')
            ->get()
            ->map(function ($e) {
                $e->monto_total = (float) $e->monto_total;
                $e->monto_total_pagado = (float) $e->monto_total_pagado;
                $e->pendiente_validacion = (float) $e->pendiente_validacion;
                $e->garantia_validada = (float) $e->garantia_validada;
                $e->con_anticipo = (bool) $e->con_anticipo;
                $e->vencido = (bool) $e->vencido;
                return $e;
            });
    }

    /** Suma de los pagos de la cotización en un estado, de los tipos que cubren (o no) el precio. */
    private function sumaPagos(string $estado, bool $cubrePrecio)
    {
        return DB::table('pagos as p')
            ->join('tipos_pago as tp', 'tp.id', '=', 'p.tipo_pago_id')
            ->whereColumn('p.cotizacion_id', 'c.id')
            ->where('p.estado_id', EstadoPago::id($estado))
            ->where('tp.cubre_precio', $cubrePrecio)
            ->selectRaw('coalesce(sum(p.monto_pagado), 0)');
    }

    /** Institución atendida por cotización: la persona de contacto cuenta como su institución. */
    private function institucionesPorCotizacion(Collection $ids): Collection
    {
        return DB::table('cotizacion_cliente as cc')
            ->join('clientes as cl', 'cl.id', '=', 'cc.cliente_id')
            ->leftJoin('clientes as inst', 'inst.id', '=', 'cl.cliente_id')
            ->whereIn('cc.cotizacion_id', $ids)
            ->whereNull('cc.deleted_at')
            ->selectRaw('cc.cotizacion_id, coalesce(inst.id, cl.id) as id, coalesce(inst.nombre, cl.nombre) as nombre')
            ->get()
            ->groupBy('cotizacion_id');
    }

    /** Días desde que se emitió la cotización hasta que UAF validó su primer pago de arrendamiento. */
    private function diasHastaAnticipo(Collection $ids): Collection
    {
        return DB::table('pagos as p')
            ->join('cotizaciones as c', 'c.id', '=', 'p.cotizacion_id')
            ->whereIn('p.cotizacion_id', $ids)
            ->where('p.tipo_pago_id', TipoPago::porCodigo(TipoPago::ARRENDAMIENTO)->id)
            ->where('p.estado_id', EstadoPago::id(EstadoPago::VERIFICADO))
            ->whereNotNull('p.fecha_verificacion')
            ->groupBy('p.cotizacion_id', 'c.created_at')
            ->selectRaw('p.cotizacion_id, greatest(0, min(p.fecha_verificacion)::date - c.created_at::date) as dias')
            ->pluck('dias', 'cotizacion_id')
            ->map(fn($d) => (int) $d);
    }

    private function indicadores(Collection $expedientes, Collection $clientes): array
    {
        $cantidad = $expedientes->count();
        $conAnticipo = $expedientes->where('con_anticipo', true)->count();
        $dias = $expedientes->pluck('dias_anticipo')->filter(fn($d) => $d !== null);

        return [
            'cotizaciones' => $cantidad,
            'clientes' => $expedientes->flatMap(fn($e) => $clientes->get($e->id, collect())->pluck('id'))->unique()->count(),
            'con_anticipo' => $conAnticipo,
            'sin_anticipo' => $cantidad - $conAnticipo,
            'porcentaje_anticipo' => $cantidad ? round($conAnticipo * 100 / $cantidad, 1) : 0,
            'concluidos' => $concluidos = $expedientes->where('estado_codigo', Estado::CONCLUIDO)->count(),
            'vencidas' => $vencidas = $expedientes->where('vencido', true)->count(),
            'en_curso' => $cantidad - $concluidos - $vencidas,
            // Cuadre: cotizado = sin confirmar + confirmado; confirmado = recaudado de confirmados + por cobrar
            'monto_cotizado' => round($expedientes->sum('monto_total'), 2),
            'monto_confirmado' => $confirmado = round($expedientes->where('con_anticipo', true)->sum('monto_total'), 2),
            'monto_sin_confirmar' => round($expedientes->where('con_anticipo', false)->sum('monto_total'), 2),
            'monto_recaudado' => round($expedientes->sum('monto_total_pagado'), 2),
            'recaudado_confirmado' => $cobrado = round($expedientes->where('con_anticipo', true)->sum('monto_total_pagado'), 2),
            'recaudado_sin_confirmar' => round($expedientes->where('con_anticipo', false)->sum('monto_total_pagado'), 2),
            // Lo que falta del precio en las no confirmadas (su anticipo parcial ya está en recaudado)
            'saldo_sin_confirmar' => round($expedientes->where('con_anticipo', false)->sum(fn($e) => $e->monto_total - $e->monto_total_pagado), 2),
            'monto_por_cobrar' => round($confirmado - $cobrado, 2),
            'porcentaje_cobrado' => $confirmado > 0 ? round($cobrado * 100 / $confirmado, 1) : 0,
            'pendiente_validacion' => round($expedientes->sum('pendiente_validacion'), 2),
            'garantia_validada' => round($expedientes->sum('garantia_validada'), 2),
            'dias_anticipo' => $dias->isEmpty() ? null : round($dias->avg(), 1),
        ];
    }

    /** Técnicos comerciales activos y, además, quien tenga cotizaciones en el período (aunque hoy no tenga el rol). */
    private function tecnicos(Collection $expedientes): Collection
    {
        return User::where(fn($q) => $q
                ->whereIn('id', $expedientes->pluck('user_id')->unique())
                ->orWhere(fn($q) => $this->tecnicosActivos($q)))
            ->when($this->tecnicoId, fn($q) => $q->where('id', $this->tecnicoId))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function opcionesFiltro(): array
    {
        $conEventos = DB::table('cotizaciones')->whereNull('deleted_at')
            ->selectRaw('distinct extract(year from fecha_ini)::int as anio')->pluck('anio');
        $actual = (int) now()->year;

        return [
            'gestiones' => $conEventos->concat([$actual])->unique()->sortDesc()->values(),
            // Gestión con la que se abre la hoja: la actual si tiene eventos; si no, la más reciente que tenga
            'gestion_sugerida' => $conEventos->contains($actual) || $conEventos->isEmpty() ? $actual : $conEventos->max(),
            'tecnicos' => User::whereIn('id', DB::table('cotizaciones')->whereNull('deleted_at')->select('user_id'))
                ->orWhere(fn($q) => $this->tecnicosActivos($q))
                ->orderBy('name')->get(['id', 'name']),
            'eventos' => Evento::orderBy('descripcion')->get(['id', 'descripcion']),
        ];
    }

    private function tecnicosActivos($query)
    {
        return $query->where('activo', true)->role(RolePermissionSeeder::COMERCIAL);
    }
}
