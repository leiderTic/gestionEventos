<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Espacio extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'espacios';

    protected $fillable = [
        'nombre',
        'descripcion',
        'dias_max',
        'area_m2',
        'aforo',
        'tipo_espacio_id',
        'bloque_id',
    ];

    protected $casts = [
        'area_m2' => 'decimal:2',
        'dias_max' => 'integer',
        'aforo' => 'integer',
    ];

    public function tipoEspacio()
    {
        return $this->belongsTo(TipoEspacio::class);
    }

    public function bloque()
    {
        return $this->belongsTo(Bloque::class);
    }

    public function tarifas()
    {
        return $this->hasMany(Tarifa::class);
    }

    /** Tipos de evento para los que se ofrece el espacio (sin fila, no se cotiza para ese tipo). */
    public function eventosDisponibles()
    {
        return $this->hasMany(EspacioEvento::class);
    }

    /**
     * Deja de ofrecer el espacio para un tipo de evento: quita la disponibilidad y las tarifas que ninguna cotización
     * usa (las usadas quedan como historial de esas cotizaciones).
     */
    public function retirarEvento(int $eventoId): void
    {
        $clave = ['espacio_id' => $this->id, 'evento_id' => $eventoId];
        EspacioEvento::where($clave)->delete();
        Tarifa::where($clave)
            ->whereNotExists(fn($q) => $q->from('cotizacion_tarifa')->whereColumn('cotizacion_tarifa.tarifa_id', 'tarifas.id'))
            ->forceDelete();
    }

}
