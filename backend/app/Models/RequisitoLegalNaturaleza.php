<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequisitoLegalNaturaleza extends Model
{
    protected $table = 'requisitos_legales_naturaleza';

    protected $fillable = [
        'naturaleza_juridica_id',
        'codigo',
        'nombre',
        'descripcion',
        'obligatorio',
        'orden',
        'activo',
    ];

    protected $casts = [
        'obligatorio' => 'boolean',
        'activo' => 'boolean',
        'orden' => 'integer',
    ];

    public function naturalezaJuridica()
    {
        return $this->belongsTo(NaturalezaJuridica::class, 'naturaleza_juridica_id');
    }
}