<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NaturalezaJuridica extends Model
{
    use HasFactory;

    protected $table = 'naturalezas_juridicas';

    protected $fillable = [
        'codigo',
        'nombre',
        'inciso',
        'titulo_documento',
        'requisitos',
        'activo',
    ];

    protected $casts = [
        'requisitos' => 'array',
        'activo' => 'boolean',
    ];

    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class, 'naturaleza_juridica_id');
    }

    public function requisitosLegales()
    {
        return $this->hasMany(RequisitoLegalNaturaleza::class, 'naturaleza_juridica_id')->orderBy('orden');
    }
}
