<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Calificación del cliente a una pregunta de la evaluación de calidad y satisfacción (Anexo 2 del Informe de Cierre).
 * `codigo` es la llave de la pregunta en la plantilla y `pregunta` la copia de su texto al calificar.
 */
class InformeCierreEvaluacion extends Model
{
    protected $table = 'informe_cierre_evaluaciones';

    protected $fillable = ['informe_cierre_id', 'codigo', 'pregunta', 'calificacion'];

    protected $casts = ['calificacion' => 'integer'];

    public function informe()
    {
        return $this->belongsTo(InformeCierre::class, 'informe_cierre_id');
    }
}
