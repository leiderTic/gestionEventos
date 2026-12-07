<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reserva extends Model
{
    use SoftDeletes;

    protected $table = 'reservas';

    protected $fillable = [
        'cotizacion_id',
        'codigo',
        'correlativo',
        'fecha_reserva',
        'estado',
        'user_id',
        'jefe_user_id',
        'jefe_nombre',
        'observaciones',
    ];

    protected $casts = [
        'fecha_reserva' => 'date',
        'correlativo' => 'integer',
    ];

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function jefe()
    {
        return $this->belongsTo(User::class, 'jefe_user_id');
    }

    /**
     * Firma de la Jefatura al crear la reserva: titular vigente del cargo, con su nombre congelado.
     */
    public static function firmaJefe(): array
    {
        $jefe = Cargo::titular(Cargo::JEFE_UNIDAD);

        return ['jefe_user_id' => $jefe?->id, 'jefe_nombre' => $jefe?->name];
    }
}
