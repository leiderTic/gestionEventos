<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActaCondicion extends Model
{
    protected $table = 'acta_condiciones';

    protected $fillable = [
        'acta_id',
        'actividad_tipo_id',
        'orden',
        'actividad_nombre',
        'fecha',
        'hora_inicio',
        'hora_conclusion',
    ];

    protected $casts = [
        'orden' => 'integer',
    ];

    public function acta()
    {
        return $this->belongsTo(Acta::class, 'acta_id');
    }

    public function actividadTipo()
    {
        return $this->belongsTo(ActaActividadTipo::class, 'actividad_tipo_id');
    }
}
