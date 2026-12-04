<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActaActividadTipo extends Model
{
    protected $table = 'acta_actividades_tipo';

    protected $fillable = [
        'orden',
        'codigo',
        'nombre',
        'activo',
    ];

    protected $casts = [
        'orden' => 'integer',
        'activo' => 'boolean',
    ];
}
