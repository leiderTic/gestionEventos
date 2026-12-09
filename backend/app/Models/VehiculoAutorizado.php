<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Vehículo autorizado en el Formulario de Registro de Vehículos del evento. */
class VehiculoAutorizado extends Model
{
    protected $table = 'vehiculos_autorizados';

    protected $fillable = ['cotizacion_documento_id', 'orden', 'placa', 'fecha_ingreso', 'fecha_salida'];

    protected $casts = [
        'orden' => 'integer',
        'fecha_ingreso' => 'date',
        'fecha_salida' => 'date',
    ];
}
