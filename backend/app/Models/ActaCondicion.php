<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActaCondicion extends Model
{
    protected $table = 'acta_condiciones';

    // Fase del evento que ocupa cada actividad de la plantilla del acta (por su código)
    public const FASE = [
        'ENTREGA_AMBIENTES' => 'montaje',
        'MONTAJE' => 'montaje',
        'INGRESO_ORGANIZADORES' => 'evento',
        'INGRESO_PUBLICO' => 'evento',
        'DESARROLLO_EVENTO' => 'evento',
        'DESMONTAJE' => 'desmontaje',
        'DEVOLUCION' => 'desmontaje',
    ];

    /** Códigos de las actividades de una fase. */
    public static function codigosDeFase(string $fase): array
    {
        return array_keys(array_filter(self::FASE, fn($f) => $f === $fase));
    }

    protected $fillable = [
        'acta_id',
        'codigo',
        'orden',
        'actividad_nombre',
        'fecha_desde',
        'fecha_hasta',
        'hora_inicio',
        'hora_conclusion',
    ];

    protected $casts = [
        'orden' => 'integer',
        'fecha_desde' => 'date',
        'fecha_hasta' => 'date',
    ];

    public function acta()
    {
        return $this->belongsTo(Acta::class, 'acta_id');
    }
}
