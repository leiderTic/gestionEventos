<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActaAsistente extends Model
{
    protected $table = 'acta_asistentes';

    protected $fillable = [
        'acta_id',
        'tipo',
        'orden',
        'nombre',
        'cargo_entidad',
        'telefono',
    ];

    protected $casts = [
        'orden' => 'integer',
    ];

    public function acta()
    {
        return $this->belongsTo(Acta::class, 'acta_id');
    }
}
