<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Cada depósito es una fila (detalle de la cotización). Un pago rechazado se conserva con su motivo;
 * el depósito correcto se registra como una nueva fila con la siguiente cuota.
 */
class Pago extends Model
{
    use HasFactory;

    protected $fillable = [
        'cotizacion_id',
        'tipo_pago_id',
        'etapa_id',
        'emision_factura_id',
        'nro_cuota',
        'monto_pagado',
        'fecha_deposito',
        'nro_comprobante',
        'boucher_path',
        'banco_id',
        'estado_id',
        'user_id',
        'username',
        'verificado_por',
        'fecha_verificacion',
        'motivo_rechazo',
    ];

    protected $casts = [
        'nro_cuota' => 'integer',
    ];

    protected $with = ['tipoPago', 'estado'];

    public function estaEn(string $codigo): bool
    {
        return (int) $this->estado_id === EstadoPago::id($codigo);
    }

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class);
    }

    public function estado()
    {
        return $this->belongsTo(EstadoPago::class);
    }

    /** Etapa de cobro en que se registró: decide qué revisión de UAF lo valida y qué nota de factura lo remite. */
    public function etapa()
    {
        return $this->belongsTo(Estado::class, 'etapa_id');
    }

    /** Nota de Emisión de Factura que remitió este depósito (null mientras no se facture). */
    public function emisionFactura()
    {
        return $this->belongsTo(CotizacionDocumento::class, 'emision_factura_id');
    }

    public function tipoPago()
    {
        return $this->belongsTo(TipoPago::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function banco()
    {
        return $this->belongsTo(Banco::class);
    }

    public function verificadoPor()
    {
        return $this->belongsTo(User::class, 'verificado_por');
    }
}
