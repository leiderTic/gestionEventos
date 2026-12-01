<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Evento extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'eventos';

    protected $fillable = [
        'descripcion',
        'plazo_formalizacion_dias',
    ];

    protected $casts = [
        'plazo_formalizacion_dias' => 'integer',
    ];

    public function cotizaciones()
    {
        return $this->hasMany(Cotizacion::class);
    }

    public function tarifas()
    {
        return $this->hasMany(Tarifa::class);
    }
}
