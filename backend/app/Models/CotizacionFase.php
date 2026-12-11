<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Inicio y fin de una fase de ocupación de la cotización. */
class CotizacionFase extends Model
{
    protected $table = 'cotizacion_fases';

    protected $fillable = ['cotizacion_id', 'fase_ocupacion_id', 'fecha_inicio', 'fecha_fin'];

    protected $casts = ['fecha_inicio' => 'date:Y-m-d', 'fecha_fin' => 'date:Y-m-d'];

    public function fase()
    {
        return $this->belongsTo(FaseOcupacion::class, 'fase_ocupacion_id');
    }
}
