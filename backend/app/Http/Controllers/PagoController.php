<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cotizacion;
use App\Models\Estado;
use App\Models\Pago;
use App\Models\TipoPago;
use App\Models\EstadoPago;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class PagoController extends Controller
{
    /**
     * Registrar un nuevo pago manual (voucher/boucher).
     */
    public function registrarPago(Request $request, $id)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($id);

        if (!$cotizacion->esPropietario(Auth::user())) {
            return response()->json([
                'message' => 'Solo el ejecutivo que creó la cotización puede registrar pagos.',
            ], 403);
        }

        $request->validate([
            'tipo_pago' => 'required|string|exists:tipos_pago,codigo',
            'monto_pagado' => 'required|numeric|min:0.01',
            'fecha_deposito' => 'required|date',
            'nro_comprobante' => 'required|string|max:100',
            'banco_id' => 'required|exists:bancos,id',
            'boucher' => 'required|file|mimes:jpeg,png,jpg|max:4096',
        ], [
            'required' => 'Este campo es obligatorio.',
            'numeric' => 'Ingrese un monto válido.',
            'monto_pagado.min' => 'El monto debe ser mayor a cero.',
            'date' => 'Ingrese una fecha válida.',
            'max' => 'No puede superar :max caracteres.',
            'exists' => 'Seleccione una opción de la lista.',
            'boucher.mimes' => 'El boucher debe ser una imagen JPG o PNG.',
            'boucher.max' => 'El boucher no puede superar 4 MB.',
        ]);

        $tipo = TipoPago::porCodigo($request->tipo_pago);

        // Solo en las etapas de cobro de Comercial y mientras su nota de factura no esté firmada
        if (!$tipo->activo || !$cotizacion->estaEnAlguno(Estado::ETAPAS_COBRO)) {
            return response()->json([
                'message' => 'No es posible registrar este pago en la etapa actual del expediente.',
            ], 422);
        }
        if ($cotizacion->emisionFacturaDe()?->pdf_firmado_path) {
            return response()->json([
                'message' => 'La Nota de Emisión de Factura de esta etapa ya está firmada: no se pueden registrar más depósitos.',
            ], 422);
        }

        // Errores de regla de negocio en su campo, como los de validación
        if ($error = $cotizacion->validarMontoPago($tipo, (float) $request->monto_pagado)) {
            throw ValidationException::withMessages(['monto_pagado' => $error]);
        }

        $existe = Pago::where('nro_comprobante', trim($request->nro_comprobante))
            ->where('banco_id', $request->banco_id)
            ->exists();
        if ($existe) {
            throw ValidationException::withMessages(['nro_comprobante' => 'Ya existe un pago con este número de comprobante para el banco elegido.']);
        }

        return DB::transaction(function () use ($request, $cotizacion, $tipo) {
            $pago = $cotizacion->registrarPago($tipo, [
                'monto_pagado' => $request->monto_pagado,
                'fecha_deposito' => $request->fecha_deposito,
                'nro_comprobante' => trim($request->nro_comprobante),
                'boucher_path' => $request->file('boucher')->store("expedientes/{$cotizacion->id}/pagos", 'public'),
                'banco_id' => $request->banco_id,
            ], Auth::user());

            return response()->json([
                'message' => 'Pago registrado correctamente y pendiente de verificación.',
                'pago' => $pago,
            ], 201);
        });
    }

    /**
     * Anular un depósito pendiente registrado por error en la etapa de cobro actual (antes de firmar su nota de factura).
     */
    public function eliminarPago($id, $pagoId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($id);
        $pago = $cotizacion->pagos()->findOrFail($pagoId);

        if ((int) $pago->user_id !== (int) Auth::id()) {
            return response()->json(['message' => 'Solo quien registró el depósito puede anularlo.'], 403);
        }
        if (!$pago->estaEn(EstadoPago::PENDIENTE) || (int) $pago->etapa_id !== (int) $cotizacion->estado_id
            || !$cotizacion->estaEnAlguno(Estado::ETAPAS_COBRO) || $cotizacion->emisionFacturaDe()?->pdf_firmado_path) {
            return response()->json([
                'message' => 'Solo se anula un depósito pendiente de esta etapa mientras su nota de factura no esté firmada.',
            ], 422);
        }

        DB::transaction(function () use ($pago) {
            $pago->delete();
        });
        if ($pago->boucher_path && Storage::disk('public')->exists($pago->boucher_path)) {
            Storage::disk('public')->delete($pago->boucher_path);
        }

        return response()->json(['message' => 'Depósito anulado.']);
    }

    /**
     * Enviar el expediente de En espera a Liquidación: precio y garantía cubiertos al 100 %
     * y los depósitos de la etapa remitidos en su Nota de Emisión de Factura firmada.
     */
    public function enviarALiquidacion($id)
    {
        $cotizacion = Cotizacion::with('pagos')->visiblePara(Auth::user())->findOrFail($id);

        if (!$cotizacion->esPropietario(Auth::user())) {
            return response()->json(['message' => 'Solo el ejecutivo que creó la cotización puede enviarla a UAF.'], 403);
        }
        if (!$cotizacion->estaEn(Estado::EN_ESPERA)) {
            return response()->json(['message' => 'El expediente no se encuentra ' . Estado::porCodigo(Estado::EN_ESPERA)->nombre . '.'], 422);
        }

        $faltantes = collect($cotizacion->resumenFinanciero()['tipos'])->filter(fn($t) => $t['pendiente'] > 0.01);
        if ($faltantes->isNotEmpty()) {
            return response()->json([
                'message' => 'Falta registrar: ' . $faltantes->map(fn($t) => "{$t['nombre']} Bs " . number_format($t['pendiente'], 2, '.', ','))->join(', ', ' y ') . '.',
            ], 422);
        }

        $nota = $cotizacion->emisionFacturaDe();
        if (!$nota?->pdf_firmado_path) {
            return response()->json(['message' => 'Debe generar y subir firmada la Nota de Emisión de Factura de los nuevos depósitos.'], 422);
        }

        $sinFacturar = $cotizacion->pagos
            ->where('etapa_id', $cotizacion->estado_id)
            ->where('estado_id', '!=', EstadoPago::id(EstadoPago::RECHAZADO))
            ->where('emision_factura_id', '!=', $nota->id);
        if ($sinFacturar->isNotEmpty()) {
            return response()->json(['message' => 'Hay depósitos de esta etapa que la Nota de Emisión de Factura no remite.'], 422);
        }

        $cotizacion->cambiarEstado(Estado::LIQUIDACION, Auth::user(), 'Enviado a UAF por Comercial');

        return response()->json([
            'message' => 'Expediente enviado a UAF (' . Estado::porCodigo(Estado::LIQUIDACION)->nombre . ').',
            'estado' => $cotizacion->estado,
        ]);
    }

    /**
     * Listar pagos pendientes para tesorería.
     */
    public function pagosPendientes()
    {
        $pagos = Pago::with(['banco', 'cotizacion', 'user:id,name'])
            ->where('estado_id', EstadoPago::id(EstadoPago::PENDIENTE))
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($pagos);
    }

    /**
     * Verificar o rechazar un pago.
     */
    public function verificarPago(Request $request, $id)
    {
        $pago = Pago::with('cotizacion')->findOrFail($id);

        // Cada revisión de UAF valida solo los depósitos de la etapa de cobro que revisa
        $revision = $pago->cotizacion?->revisionUafActual();
        if (!$revision || (int) $pago->etapa_id !== Estado::idDe($revision['revisa'])) {
            return response()->json([
                'message' => 'Este boucher no se revisa en la etapa actual del expediente.',
            ], 422);
        }

        $request->validate([
            'estado' => 'required|string|exists:estados_pago,codigo',
            'motivo_rechazo' => 'required_if:estado,' . EstadoPago::RECHAZADO . '|nullable|string',
        ]);

        return DB::transaction(function () use ($request, $pago) {
            $estabaVerificado = $pago->estaEn(EstadoPago::VERIFICADO);
            $nuevo = $request->estado;
            $esPendiente = $nuevo === EstadoPago::PENDIENTE;

            $pago->update([
                'estado_id' => EstadoPago::id($nuevo),
                'verificado_por' => $esPendiente ? null : Auth::id(),
                'fecha_verificacion' => $esPendiente ? null : Carbon::now(),
                'motivo_rechazo' => $nuevo === EstadoPago::RECHAZADO ? $request->motivo_rechazo : null,
            ]);
            $pago->load(['estado', 'verificadoPor:id,name']);

            // Recalcular lo pagado del precio (la garantía no suma) si entra o sale de estado verificado
            if ($nuevo === EstadoPago::VERIFICADO || $estabaVerificado) {
                $pago->cotizacion->recalcularPagado();
            }

            return response()->json([
                'message' => $esPendiente
                    ? 'Validación del comprobante revertida a pendiente.'
                    : "Pago {$pago->estado->nombre} correctamente.",
                'pago' => $pago
            ]);
        });
    }
}
