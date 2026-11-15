<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bitacora extends Model
{
    use HasFactory;

    protected $table = 'bitacoras';

    public $timestamps = false; // Manejado automáticamente con created_at

    protected $fillable = [
        'tabla',
        'registro_id',
        'accion',
        'dato_viejo',
        'dato_nuevo',
        'user_id',
        'sesion_id',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'dato_viejo' => 'array',
        'dato_nuevo' => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sesion()
    {
        return $this->belongsTo(SesionUsuario::class, 'sesion_id');
    }
}
