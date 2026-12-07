<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NaturalezaJuridica extends Model
{
    use HasFactory;

    /** Naturaleza asumida cuando una persona no tiene una asignada. */
    public const PERSONA_NATURAL = 'PERSONA_NATURAL';

    protected $table = 'naturalezas_juridicas';

    protected $fillable = [
        'codigo',
        'nombre',
        'inciso',
        'titulo_documento',
        'activo',
    ];

    protected $casts = [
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

    /**
     * Requisitos activos en el formato que citan las notas (inciso, título y lista).
     * Única fuente: tabla requisitos_legales_naturaleza, la misma que exige los documentos legales.
     */
    public function requisitosNota(): array
    {
        return [
            'inciso' => $this->inciso,
            'titulo' => $this->titulo_documento,
            'requisitos' => $this->requisitosLegales->where('activo', true)->pluck('descripcion')->values()->all(),
        ];
    }
}
