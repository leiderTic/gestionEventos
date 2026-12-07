<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cuentas bancarias institucionales donde el cliente deposita cada tipo de pago. */
class CuentaBancaria extends Model
{
    protected $table = 'cuentas_bancarias';

    protected $fillable = ['banco_id', 'numero', 'nombre', 'titular', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function banco()
    {
        return $this->belongsTo(Banco::class);
    }

    public function tiposPago()
    {
        return $this->hasMany(TipoPago::class);
    }
}
