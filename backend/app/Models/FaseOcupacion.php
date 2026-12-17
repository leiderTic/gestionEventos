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

    /** Nombre de una fase por su código (catálogo leído una vez por petición). */
    public static function nombreDe(string $codigo): ?string
    {
        return once(fn() => self::pluck('nombre', 'codigo'))[$codigo] ?? null;
    }

    /**
     * Valida las fases de una cotización ($datos: fecha_ini, fecha_fin del evento y fases[]: fase_ocupacion_id,
     * fecha_inicio, fecha_fin) y devuelve en orden del catálogo las que tienen fechas. Una fase puede quedar vacía
     * (las obligatorias se exigen al generar el Acta), pero no a medias. Reglas: cada fase empieza cuando termina la anterior o después, las de "antes" terminan a más tardar el día que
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
            'fases' => 'nullable|array',
            'fases.*.fase_ocupacion_id' => 'required|distinct|in:' . $catalogo->keys()->implode(','),
            'fases.*.fecha_inicio' => 'nullable|required_with:fases.*.fecha_fin|date',
            'fases.*.fecha_fin' => 'nullable|required_with:fases.*.fecha_inicio|date',
        ], [
            'required' => 'Este campo es obligatorio.',
            'required_with' => 'Registre las dos fechas de la fase o deje ambas vacías.',
            'date' => 'Ingrese una fecha válida.',
            'in' => 'Fase no válida.',
            'distinct' => 'La fase está repetida.',
            'fecha_fin.after_or_equal' => 'Debe ser igual o posterior a la fecha de inicio.',
        ]);

        $conFechas = fn() => collect($datos['fases'] ?? [])->filter(fn($f) => !empty($f['fecha_inicio']) && !empty($f['fecha_fin']));

        $validador->after(function ($v) use ($datos, $catalogo, $fecha, $conFechas) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $fases = $conFechas()->map(fn($f, $idx) => $f + ['idx' => $idx, 'fase' => $catalogo[$f['fase_ocupacion_id']]])
                ->sortBy(fn($f) => $f['fase']->orden)->values();

            $inicioEvento = Carbon::parse($datos['fecha_ini'])->startOfDay();
            $finEvento = Carbon::parse($datos['fecha_fin'])->startOfDay();
            $anterior = null;
            foreach ($fases as $f) {
                $inicio = Carbon::parse($f['fecha_inicio'])->startOfDay();
                $fin = Carbon::parse($f['fecha_fin'])->startOfDay();
                if ($fin->lt($inicio)) {
                    $v->errors()->add("fases.{$f['idx']}.fecha_fin", 'Debe ser igual o posterior al inicio.');
                }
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

        return $conFechas()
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
