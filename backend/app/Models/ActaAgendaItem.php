<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActaAgendaItem extends Model
{
    protected $table = 'acta_agenda_items';

    protected $fillable = [
        'orden',
        'codigo',
        'detalle',
        'requiere_detalle_extra',
        'activo',
    ];

    protected $casts = [
        'orden' => 'integer',
        'requiere_detalle_extra' => 'boolean',
        'activo' => 'boolean',
    ];
}
