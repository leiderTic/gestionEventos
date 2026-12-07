<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActaCondicion extends Model
{
    protected $table = 'acta_condiciones';

    protected $fillable = [
        'acta_id',
        'codigo',
        'orden',
        'actividad_nombre',
        'fecha_desde',
        'fecha_hasta',
        'hora_inicio',
        'hora_conclusion',
    ];

    protected $casts = [
        'orden' => 'integer',
        'fecha_desde' => 'date',
        'fecha_hasta' => 'date',
    ];

    public function acta()
    {
        return $this->belongsTo(Acta::class, 'acta_id');
    }
}
