<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Cotizacion;
use App\Models\EstadoPago;
use App\Models\Pago;
use App\Models\TipoPago;
use App\Support\NumeroLiteral;
use Carbon\Carbon;
use App\Models\Estado;
use App\Models\NaturalezaJuridica;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Reglas compartidas por los controladores que registran documentos de la cotización.
 */
trait DocumentosDeCotizacion
{
    /**
     * Determina el sujeto jurídico responsable de la solicitud:
     * - Si la cotización tiene Institución (directa o vía contacto->institucion), usa la Institución.
     * - Si es una Persona sin Institución, usa la Persona (por defecto Persona Natural si no tiene naturaleza asignada).
     */
    private function resolverSujetoJuridico(Cotizacion $cotizacion): array
    {
        $cotizacion->loadMissing('clientes.institucion');

        $institucionDirecta = $cotizacion->clientes->firstWhere('tipo_cliente_id', 1);
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2);
        $primerCliente = $cotizacion->clientes->first();

        $institucion = $institucionDirecta ?: $contacto?->institucion;

        if ($institucion) {
            return [
                'es_institucion' => true,
                'solicitante_tipo' => 'INSTITUCION',
                'solicitante_nombre' => $institucion->nombre,
                'cliente' => $institucion,
                'naturaleza' => $institucion->naturalezaJuridica,
            ];
        }

        $persona = $contacto ?: $primerCliente;

        return [
            'es_institucion' => false,
            'solicitante_tipo' => 'PERSONA',
            'solicitante_nombre' => $persona?->nombre ?? 'Solicitante',
            'cliente' => $persona,
            'naturaleza' => $persona?->naturalezaJuridica
                ?? NaturalezaJuridica::where('codigo', NaturalezaJuridica::PERSONA_NATURAL)->first(),
        ];
    }

    /**
     * Cada documento se registra, modifica y firma solo en el estado al que pertenece (por defecto Cotización),
     * y únicamente por el ejecutivo propietario del expediente.
     * Ningún rol (incluido Administrador) puede alterar archivos de un expediente ajeno.
     */
    private function bloqueoEdicion(Cotizacion $cotizacion, string|array $estadoEditable = Estado::COTIZACION): ?JsonResponse
    {
        if (!Cotizacion::visiblePara(Auth::user())->whereKey($cotizacion->id)->exists()) {
            abort(403, 'No tiene acceso a esta cotización.');
        }

        $etapas = (array) $estadoEditable;
        if (!$cotizacion->estaEnAlguno($etapas)) {
            return response()->json([
                'message' => 'Este documento solo puede registrarse o modificarse en la etapa '
                    . collect($etapas)->map(fn($e) => Estado::porCodigo($e)->nombre)->join(', ', ' o ') . '.',
            ], 422);
        }

        if (!$cotizacion->esPropietario(Auth::user())) {
            return response()->json([
                'message' => 'Solo el ejecutivo que creó la cotización puede registrar o modificar sus documentos.',
            ], 403);
        }

        return null;
    }

    /**
     * Actividades del Acta (por su `codigo`) de las que salen los horarios del Informe de Inicio.
     * La entrega de ambientes se cita con la fecha y hora de inicio del montaje.
     */
    private const CONDICIONES_INFORME = [
        'entrega' => 'MONTAJE',
        'montaje' => 'MONTAJE',
        'desmontaje' => 'DESMONTAJE',
        'devolucion' => 'DEVOLUCION',
        'evento' => 'DESARROLLO_EVENTO',
    ];

    /**
     * Datos del Informe de Inicio que salen del expediente: solicitud y nota de respuesta, depósitos validados
     * (de todas las etapas), montos en letras, cuentas de los tipos de pago y horarios del Acta.
     */
    private function datosSistemaInforme(Cotizacion $cotizacion): array
    {
        $cotizacion->loadMissing(['tarifas.espacio', 'clientes.institucion', 'documentos.plantilla', 'documentos.acta.condiciones', 'verificacionHabilitacion']);
        Carbon::setLocale('es');
        $fechaLarga = fn($f) => $f ? Carbon::parse($f)->translatedFormat('j \d\e F \d\e Y') : '';
        $monto = fn(float $m) => number_format($m, 2, ',', '.');

        $ini = Carbon::parse($cotizacion->fecha_ini);
        $fin = Carbon::parse($cotizacion->fecha_fin ?: $cotizacion->fecha_ini);
        $fechasEvento = $ini->isSameDay($fin)
            ? $fechaLarga($ini)
            : 'del ' . $ini->translatedFormat('j') . ($ini->isSameMonth($fin) ? '' : ' de ' . $ini->translatedFormat('F')) . ' al ' . $fechaLarga($fin);

        $respuesta = $cotizacion->documentos->firstWhere('codigo_tipo', 'RESPUESTA_ARRENDAMIENTO');
        $acta = $cotizacion->documentos->firstWhere('codigo_tipo', 'ACTA_REUNION_OPERATIVA');
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2) ?: $cotizacion->clientes->first();
        $arrendatario = $this->resolverSujetoJuridico($cotizacion)['cliente'] ?? null;

        $pagos = Pago::with('tipoPago.cuentaBancaria')
            ->where('cotizacion_id', $cotizacion->id)
            ->where('estado_id', EstadoPago::id(EstadoPago::VERIFICADO))
            ->orderBy('fecha_deposito')->orderBy('id')
            ->get();
        $arrendamiento = $pagos->filter(fn($p) => $p->tipoPago->cubre_precio);
        $garantia = $pagos->reject(fn($p) => $p->tipoPago->cubre_precio);
        $montoTotal = (float) $cotizacion->monto_total;
        $montoPagado = (float) $arrendamiento->sum('monto_pagado');
        $montoGarantia = (float) $garantia->sum('monto_pagado');
        $tipoArrendamiento = TipoPago::with('cuentaBancaria')->where('activo', true)->where('cubre_precio', true)->orderBy('orden')->first();
        $tipoGarantia = TipoPago::with('cuentaBancaria')->where('activo', true)->where('cubre_precio', false)->orderBy('orden')->first();

        // Horarios del Acta por el código de cada actividad
        $condiciones = $acta?->acta?->condiciones?->keyBy('codigo') ?? collect();
        $hora = fn($h) => $h ? substr($h, 0, 5) : '';
        $fechaCondicion = function ($c) {
            if (!$c?->fecha_desde) {
                return '';
            }
            $desde = Carbon::parse($c->fecha_desde)->format('d/m/Y');

            return $c->fecha_hasta && !Carbon::parse($c->fecha_hasta)->isSameDay(Carbon::parse($c->fecha_desde))
                ? $desde . ' al ' . Carbon::parse($c->fecha_hasta)->format('d/m/Y')
                : $desde;
        };
        $rango = fn($c) => $c ? trim($fechaCondicion($c) . ' de Hrs. ' . $hora($c->hora_inicio) . ' a Hrs. ' . $hora($c->hora_conclusion)) : '';
        $momento = fn($c) => $c ? trim($fechaCondicion($c) . ' Hrs. ' . $hora($c->hora_inicio)) : '';
        $condicion = fn(string $clave) => $condiciones->get(self::CONDICIONES_INFORME[$clave]);

        return [
            'codigo_cotizacion' => $cotizacion->codigo,
            'evento_nombre' => $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?: ''),
            'fechas_evento_texto' => $fechasEvento,
            'espacios_texto' => $cotizacion->tarifas->map(fn($t) => $t->espacio?->nombre)->filter()->unique()->implode(', '),
            'fecha_solicitud_texto' => $fechaLarga($cotizacion->verificacionHabilitacion?->fecha_solicitud),
            'solicitante' => $contacto?->nombre ?? '',
            'arrendatario_nombre' => mb_strtoupper($arrendatario?->nombre ?? ''),
            'arrendatario_ci' => (string) ($arrendatario?->ci_nit ?? ''),
            'contacto_nombre' => mb_strtoupper($contacto?->nombre ?? ''),
            'contacto_celular' => (string) ($contacto?->telefono ?? ''),
            'cite_respuesta' => $respuesta ? preg_replace('/\s+/', ' ', trim(($respuesta->plantilla?->prefijo_cite ?? '') . ' ' . $respuesta->cite . '/' . $respuesta->fecha?->format('Y'))) : '',
            'fecha_respuesta_texto' => $fechaLarga($respuesta?->fecha),
            'monto_total' => $monto($montoTotal),
            'monto_total_literal' => NumeroLiteral::bolivianos($montoTotal),
            'monto_pagado' => $monto($montoPagado),
            'monto_pagado_literal' => NumeroLiteral::bolivianos($montoPagado),
            'porcentaje_pagado' => $montoTotal > 0 ? (string) round($montoPagado / $montoTotal * 100) : '0',
            'fecha_deposito_texto' => $fechaLarga($arrendamiento->max('fecha_deposito')),
            'monto_garantia' => $monto($montoGarantia),
            'monto_garantia_literal' => NumeroLiteral::bolivianos($montoGarantia),
            'porcentaje_garantia' => $tipoGarantia ? rtrim(rtrim(number_format((float) $tipoGarantia->porcentaje_requerido, 2, '.', ''), '0'), '.') : '',
            'cuenta_garantia_numero' => $tipoGarantia?->cuentaBancaria?->numero ?? '',
            'cuenta_garantia_titular' => $tipoGarantia?->cuentaBancaria?->titular ?? '',
            'cuenta_arrendamiento_numero' => $tipoArrendamiento?->cuentaBancaria?->numero ?? '',
            'cuenta_arrendamiento_titular' => $tipoArrendamiento?->cuentaBancaria?->titular ?? '',
            'fecha_acta_texto' => $fechaLarga($acta?->fecha),
            'hora_evento_inicio' => $hora($condicion('evento')?->hora_inicio),
            'hora_evento_fin' => $hora($condicion('evento')?->hora_conclusion),
            'entrega_texto' => $momento($condicion('entrega')),
            'montaje_texto' => $rango($condicion('montaje')),
            'desmontaje_texto' => $rango($condicion('desmontaje')),
            'devolucion_texto' => $momento($condicion('devolucion')),
            'depositos' => $pagos->map(fn($p) => [
                'cuenta' => $this->cuentaDeposito($p),
                'concepto' => $this->conceptoDeposito($p, $montoTotal),
                'fecha' => $p->fecha_deposito ? Carbon::parse($p->fecha_deposito)->format('d/m/Y') : '',
                'comprobante' => (string) ($p->nro_comprobante ?? ''),
                'monto' => $monto((float) $p->monto_pagado),
            ])->values()->all(),
        ];
    }

    /** Concepto con que las notas citan un depósito: «PAGO POR 20% DE ARRENDAMIENTO DE ESPACIO», «PAGO POR GARANTÍA». */
    private function conceptoDeposito(Pago $pago, float $montoTotal): string
    {
        if (!$pago->tipoPago->cubre_precio) {
            return 'PAGO POR ' . mb_strtoupper($pago->tipoPago->nombre);
        }
        $porc = $montoTotal > 0 ? round(((float) $pago->monto_pagado / $montoTotal) * 100) : 0;

        return $porc >= 99 ? 'PAGO POR 100% DE ARRENDAMIENTO DE ESPACIO' : "PAGO POR {$porc}% DE ARRENDAMIENTO DE ESPACIO";
    }

    /** Cuenta institucional del tipo de pago: «10000041434220 – MEFP-UCPP-RECURSOS PROPIOS». */
    private function cuentaDeposito(Pago $pago): string
    {
        $cuenta = $pago->tipoPago->cuentaBancaria;

        return $cuenta ? trim("{$cuenta->numero} – {$cuenta->titular}", ' –') : '';
    }
}
