<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Trazabilidad del recorrido del expediente: cuándo entró y salió de cada estado y quién lo movió.
 */
class CotizacionEstadoHistorial extends Model
{
    protected $table = 'cotizacion_estado_historial';

    protected $fillable = ['cotizacion_id', 'estado_id', 'user_id', 'fecha_inicio', 'fecha_fin', 'observacion'];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
    ];

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class);
    }

    public function estado()
    {
        return $this->belongsTo(Estado::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
