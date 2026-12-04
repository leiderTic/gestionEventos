<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BitacoraComercial extends Model
{
    use HasFactory;

    protected $table = 'bitacoras_comerciales';

    protected $fillable = [
        'cotizacion_id',
        'user_id',
        'tipo_interaccion_id',
        'fecha',
        'descripcion',
    ];

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tipoInteraccion()
    {
        return $this->belongsTo(TipoInteraccionComercial::class, 'tipo_interaccion_id');
    }
}
