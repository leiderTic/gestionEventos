<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de resultados de la Verificación de Habilitación. Las reglas (avanzar a la reserva,
 * exigir justificación) son columnas del catálogo: el código no nombra ningún resultado.
 */
class ResultadoHabilitacion extends Model
{
    protected $table = 'resultados_habilitacion';

    protected $fillable = ['codigo', 'nombre', 'texto_dictamen', 'permite_avanzar', 'requiere_justificacion', 'orden', 'activo'];

    protected $casts = [
        'permite_avanzar' => 'boolean',
        'requiere_justificacion' => 'boolean',
        'activo' => 'boolean',
    ];

    public static function activos()
    {
        return self::where('activo', true)->orderBy('orden')->get(['id', 'codigo', 'nombre', 'texto_dictamen', 'permite_avanzar', 'requiere_justificacion']);
    }
}
