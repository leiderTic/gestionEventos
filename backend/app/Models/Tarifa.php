<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tarifa extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tarifas';

    protected $fillable = [
        'precio_dia',
        'evento_id',
        'temporada_id',
        'espacio_id',
    ];

    protected $casts = [
        'precio_dia' => 'decimal:2',
    ];

    public function evento()
    {
        return $this->belongsTo(Evento::class);
    }

    public function temporada()
    {
        return $this->belongsTo(Temporada::class);
    }

    // Incluye espacios eliminados: las cotizaciones que los usaron siguen mostrando su nombre
    public function espacio()
    {
        return $this->belongsTo(Espacio::class)->withTrashed();
    }

    /**
     * Nombres de los espacios cuyas tarifas no sirven para el tipo de evento: tarifa de otro tipo de evento o
     * espacio que no se ofrece para ese tipo (espacio_evento).
     */
    public static function espaciosFueraDeOferta(array $tarifaIds, int $eventoId): array
    {
        $disponibles = EspacioEvento::where('evento_id', $eventoId)->pluck('espacio_id');

        return self::with('espacio')->whereIn('id', $tarifaIds)->get()
            ->filter(fn(self $t) => (int) $t->evento_id !== $eventoId || !$disponibles->contains($t->espacio_id))
            ->map(fn(self $t) => $t->espacio?->nombre)->filter()->unique()->values()->all();
    }
}
