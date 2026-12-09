<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tipo de evento para el que se ofrece un espacio (tarifario oficial). Sin fila, el espacio no se cotiza para ese
 * tipo de evento ni admite tarifas. requiere_evaluacion: sujeto a evaluación técnica, operativa y normativa previa.
 */
class EspacioEvento extends Model
{
    protected $table = 'espacio_evento';

    protected $fillable = ['espacio_id', 'evento_id', 'requiere_evaluacion'];

    protected $casts = ['requiere_evaluacion' => 'boolean'];

    public function espacio()
    {
        return $this->belongsTo(Espacio::class);
    }

    public function evento()
    {
        return $this->belongsTo(Evento::class);
    }
}
