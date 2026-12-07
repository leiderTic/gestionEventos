<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActaAsistente extends Model
{
    /** Grupos de firma del acta (columna `tipo`). */
    public const ORGANIZADOR = 'ORGANIZADOR';
    public const CFCM = 'CFCM';

    protected $table = 'acta_asistentes';

    protected $fillable = [
        'acta_id',
        'tipo',
        'precargado',
        'cliente_id',
        'user_id',
        'orden',
        'nombre',
        'cargo_entidad',
        'telefono',
    ];

    protected $casts = [
        'orden' => 'integer',
        // Contacto del cliente o autor del acta: lo resuelve el backend, no el formulario
        'precargado' => 'boolean',
    ];

    public function acta()
    {
        return $this->belongsTo(Acta::class, 'acta_id');
    }

    /** Contacto de la institución que firma por el organizador. */
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    /** Personal del Campo Ferial que firma. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
