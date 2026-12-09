<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Fila de horarios de la Nota Interna a Seguridad. `codigo_actividad` es la actividad del Acta de la que se precargó
 * (ActaCondicion); grupo y actividad son copia del texto de la plantilla al guardar.
 */
class HorarioSeguridad extends Model
{
    protected $table = 'horarios_seguridad';

    protected $fillable = [
        'cotizacion_documento_id', 'orden', 'codigo_actividad', 'grupo', 'actividad', 'ambiente',
        'fecha_desde', 'fecha_hasta', 'lugar_acceso', 'hora_ingreso', 'hora_salida',
    ];

    protected $casts = [
        'orden' => 'integer',
        'fecha_desde' => 'date',
        'fecha_hasta' => 'date',
    ];
}
