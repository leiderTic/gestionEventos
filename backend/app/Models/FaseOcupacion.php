<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

/** Catálogo de fases de ocupación (premontaje, montaje, desmontaje, postmontaje). */
class FaseOcupacion extends Model
{
    protected $table = 'fases_ocupacion';

    // Posición respecto de los días del evento
    public const ANTES = 'antes';
    public const DESPUES = 'despues';

    // Fases que usan una regla (precarga de la nota de arrendamiento y del Acta)
    public const PREMONTAJE = 'PREMONTAJE';
    public const MONTAJE = 'MONTAJE';
    public const DESMONTAJE = 'DESMONTAJE';
    public const POSTMONTAJE = 'POSTMONTAJE';

    protected $fillable = ['codigo', 'nombre', 'orden', 'respecto_evento', 'obligatoria', 'activo'];

    protected $casts = ['orden' => 'integer', 'obligatoria' => 'boolean', 'activo' => 'boolean'];

    public function scopeActivas($query)
    {
        return $query->where('activo', true)->orderBy('orden');
    }

    /**
     * Valida las fases de una cotización ($datos: fecha_ini, fecha_fin del evento y fases[]: fase_ocupacion_id,
     * fecha_inicio, fecha_fin) y las devuelve en orden del catálogo. Reglas: las obligatorias del catálogo,
     * cada fase empieza cuando termina la anterior o después, las de "antes" terminan a más tardar el día que
     * empieza el evento y las de "después" empiezan desde el día que termina. Errores con la clave del campo
     * (fases.N.fecha_inicio) para pintarlos en el formulario; lanza ValidationException.
     */
    public static function validar(array $datos): array
    {
        $catalogo = self::activas()->get()->keyBy('id');
        $fecha = fn($f) => Carbon::parse($f)->format('d/m/Y');

        $validador = Validator::make($datos, [
            'fecha_ini' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_ini',
            'fases' => 'required|array',
            'fases.*.fase_ocupacion_id' => 'required|distinct|in:' . $catalogo->keys()->implode(','),
            'fases.*.fecha_inicio' => 'required|date',
            'fases.*.fecha_fin' => 'required|date|after_or_equal:fases.*.fecha_inicio',
        ], [
            'required' => 'Este campo es obligatorio.',
            'date' => 'Ingrese una fecha válida.',
            'in' => 'Fase no válida.',
            'distinct' => 'La fase está repetida.',
            'fases.required' => 'Registre las fechas de: ' . $catalogo->pluck('nombre')->implode(', ') . '.',
            'fecha_fin.after_or_equal' => 'Debe ser igual o posterior a la fecha de inicio.',
            'fases.*.fecha_fin.after_or_equal' => 'Debe ser igual o posterior al inicio.',
        ]);

        $validador->after(function ($v) use ($datos, $catalogo, $fecha) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $fases = collect($datos['fases'])->map(fn($f, $idx) => $f + ['idx' => $idx, 'fase' => $catalogo[$f['fase_ocupacion_id']]])
                ->sortBy(fn($f) => $f['fase']->orden)->values();

            $faltan = $catalogo->where('obligatoria', true)->whereNotIn('id', $fases->pluck('fase_ocupacion_id'))->pluck('nombre');
            if ($faltan->isNotEmpty()) {
                $v->errors()->add('fases', 'Faltan las fechas de: ' . $faltan->implode(', ') . '.');
            }

            $inicioEvento = Carbon::parse($datos['fecha_ini'])->startOfDay();
            $finEvento = Carbon::parse($datos['fecha_fin'])->startOfDay();
            $anterior = null;
            foreach ($fases as $f) {
                $inicio = Carbon::parse($f['fecha_inicio'])->startOfDay();
                $fin = Carbon::parse($f['fecha_fin'])->startOfDay();
                if ($anterior && $inicio->lt($anterior['fin'])) {
                    $v->errors()->add("fases.{$f['idx']}.fecha_inicio", "Debe ser igual o posterior al fin de {$anterior['nombre']} ({$fecha($anterior['fin'])}).");
                }
                if ($f['fase']->respecto_evento === self::ANTES && $fin->gt($inicioEvento)) {
                    $v->errors()->add("fases.{$f['idx']}.fecha_fin", "Debe terminar hasta el inicio del evento ({$fecha($inicioEvento)}).");
                }
                if ($f['fase']->respecto_evento === self::DESPUES && $inicio->lt($finEvento)) {
                    $v->errors()->add("fases.{$f['idx']}.fecha_inicio", "Debe empezar desde el fin del evento ({$fecha($finEvento)}).");
                }
                $anterior = ['fin' => $fin, 'nombre' => $f['fase']->nombre];
            }
        });

        $validador->validate();

        return collect($datos['fases'])
            ->map(fn($f) => [
                'fase_ocupacion_id' => (int) $f['fase_ocupacion_id'],
                'fecha_inicio' => Carbon::parse($f['fecha_inicio'])->toDateString(),
                'fecha_fin' => Carbon::parse($f['fecha_fin'])->toDateString(),
            ])
            ->sortBy(fn($f) => $catalogo[$f['fase_ocupacion_id']]->orden)
            ->values()
            ->all();
    }
}
