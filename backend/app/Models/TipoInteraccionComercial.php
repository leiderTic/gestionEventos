<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoInteraccionComercial extends Model
{
    use HasFactory;

    protected $table = 'tipo_interacciones_comerciales';

    protected $fillable = ['descripcion'];

    public function bitacorasComerciales()
    {
        return $this->hasMany(BitacoraComercial::class, 'tipo_interaccion_id');
    }
}
