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

    /**
     * Fecha que precarga cada actividad desde las fases de la cotización: la entrega de ambientes el día que
     * empieza el premontaje (sin premontaje, el montaje), montaje y desmontaje de inicio a fin, la devolución el
     * día que termina el postmontaje (sin postmontaje, el desmontaje). [fases en orden de preferencia, parte].
     */
    public const FASE_COTIZACION = [
        'ENTREGA_AMBIENTES' => [[FaseOcupacion::PREMONTAJE, FaseOcupacion::MONTAJE], 'inicio'],
        'MONTAJE' => [[FaseOcupacion::MONTAJE], 'rango'],
        'DESMONTAJE' => [[FaseOcupacion::DESMONTAJE], 'rango'],
        'DEVOLUCION' => [[FaseOcupacion::POSTMONTAJE, FaseOcupacion::DESMONTAJE], 'fin'],
    ];

    /** [desde, hasta] de una actividad según las fases de la cotización, o null si no aplica o no hay fase. */
    public static function fechasDesdeFases(string $codigo, Cotizacion $cotizacion): ?array
    {
        [$fases, $parte] = self::FASE_COTIZACION[$codigo] ?? [[], null];
        $fechas = collect($fases)->map(fn($f) => $cotizacion->fechasDeFase($f))->filter()->first();
        if (!$fechas) {
            return null;
        }
        [$inicio, $fin] = $fechas;

        return match ($parte) {
            'inicio' => [$inicio, null],
            'fin' => [$fin, null],
            default => [$inicio, $fin !== $inicio ? $fin : null],
        };
    }

    /** Fase de la cotización cuyas fechas completas registra una actividad (montaje, desmontaje), o null. */
    public static function faseQueRegistra(string $codigo): ?string
    {
        [$fases, $parte] = self::FASE_COTIZACION[$codigo] ?? [[], null];

        return $parte === 'rango' ? $fases[0] : null;
    }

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
