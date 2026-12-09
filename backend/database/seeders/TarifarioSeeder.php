<?php

namespace Database\Seeders;

use App\Models\Espacio;
use App\Models\EspacioEvento;
use App\Models\Evento;
use App\Models\Tarifa;
use App\Models\Temporada;
use Illuminate\Database\Seeder;

/**
 * Tarifario oficial de arrendamiento de espacios (Anexos, gestión 2027): superficie, tipos de evento en que se
 * ofrece cada espacio y precio por día [temporada baja, temporada alta]. Un tipo de evento ausente = el espacio no
 * se ofrece para ese tipo. `evaluacion`: tipos sujetos a evaluación técnica, operativa y normativa previa (*).
 *
 * Idempotente: solo toca los espacios y tipos de evento nombrados aquí (busca por nombre y descripción).
 */
class TarifarioSeeder extends Seeder
{
    private const TEMPORADAS = ['Temporada baja', 'Temporada alta'];

    private const TARIFARIO = [
        'Teatro Auditorio Illimani' => ['m2' => 1218, 'tarifas' => [
            'Evento Social' => [8500, 9900], 'Evento Corporativo' => [8300, 9800], 'Conciertos y Espectáculos' => [8500, 10100],
        ]],
        'Salón La Paz' => ['m2' => 2405, 'tarifas' => [
            'Evento Social' => [13600, 16000], 'Evento Corporativo' => [13300, 15700], 'Feria y Exposición' => [12700, 13800], 'Conciertos y Espectáculos' => [13600, 16200],
        ]],
        'Salón Potosí' => ['m2' => 2213, 'tarifas' => [
            'Evento Social' => [12400, 14600], 'Evento Corporativo' => [12100, 14300], 'Feria y Exposición' => [11600, 12600], 'Conciertos y Espectáculos' => [12400, 14800],
        ]],
        'Salón Cochabamba' => ['m2' => 2366, 'tarifas' => [
            'Evento Social' => [12400, 14500], 'Evento Corporativo' => [12000, 14300], 'Feria y Exposición' => [11600, 12600], 'Conciertos y Espectáculos' => [12400, 14800],
        ]],
        'Salón Chuquisaca' => ['m2' => 2424, 'tarifas' => [
            'Evento Social' => [12700, 15000], 'Evento Corporativo' => [12500, 14800], 'Feria y Exposición' => [11900, 13000], 'Conciertos y Espectáculos' => [12700, 15200],
        ]],
        // El tarifario cita 1.409 m² en Sociales y Corporativos (la cifra de Plaza Integración) y 439 m² en los demás
        'Salón Pedro Domingo Murillo' => ['m2' => 439, 'tarifas' => [
            'Evento Social' => [4700, 5500], 'Evento Corporativo' => [4700, 5500], 'Feria y Exposición' => [2400, 2500], 'Conciertos y Espectáculos' => [4700, 5600],
        ]],
        'Salón Santa Cruz' => ['m2' => 1671, 'evaluacion' => ['Conciertos y Espectáculos'], 'tarifas' => [
            'Evento Social' => [8500, 10000], 'Evento Corporativo' => [8300, 9700], 'Feria y Exposición' => [7900, 8600], 'Conciertos y Espectáculos' => [8500, 10100],
        ]],
        'Plaza Integración' => ['m2' => 1409, 'evaluacion' => ['Conciertos y Espectáculos'], 'tarifas' => [
            'Evento Social' => [3100, 3700], 'Evento Corporativo' => [3000, 3600], 'Feria y Exposición' => [2900, 3100], 'Conciertos y Espectáculos' => [1900, 3700],
        ]],
        'Plaza Encuentro' => ['m2' => 1105, 'evaluacion' => ['Conciertos y Espectáculos'], 'tarifas' => [
            'Evento Social' => [2600, 3100], 'Evento Corporativo' => [2600, 3500], 'Feria y Exposición' => [2450, 2700], 'Conciertos y Espectáculos' => [2600, 3100],
        ]],
        'Sala Oruro' => ['m2' => 467, 'tarifas' => [
            'Evento Social' => [2000, 2300], 'Evento Corporativo' => [1900, 2200],
        ]],
        'Sala Beni' => ['m2' => 219, 'tarifas' => [
            'Evento Social' => [800, 900], 'Evento Corporativo' => [800, 900],
        ]],
        'Sala Litoral' => ['m2' => 372, 'tarifas' => [
            'Evento Social' => [1400, 1750], 'Evento Corporativo' => [1400, 1750],
        ]],
        'Sala Tarija' => ['m2' => 315, 'tarifas' => [
            'Evento Social' => [1400, 1700], 'Evento Corporativo' => [1400, 1700],
        ]],
    ];

    // Tipos de evento que cubre el tarifario (los demás no se tocan)
    private const EVENTOS = ['Evento Social', 'Evento Corporativo', 'Feria y Exposición', 'Conciertos y Espectáculos'];

    public function run(): void
    {
        self::aplicar();
    }

    /**
     * Superficie, disponibilidad (espacio_evento) y precios de cada espacio del tarifario. Donde un tipo de evento
     * no se ofrece, quita la disponibilidad y las tarifas que ninguna cotización usa (las usadas quedan como
     * historial: sin disponibilidad ya no se pueden cotizar).
     */
    public static function aplicar(): void
    {
        $eventos = Evento::whereIn('descripcion', self::EVENTOS)->pluck('id', 'descripcion');
        $temporadas = Temporada::whereIn('descripcion', self::TEMPORADAS)->pluck('id', 'descripcion');
        if ($temporadas->count() < count(self::TEMPORADAS)) {
            return;
        }

        foreach (self::TARIFARIO as $nombre => $datos) {
            $espacio = Espacio::where('nombre', $nombre)->first();
            if (!$espacio) {
                continue;
            }
            $espacio->update(['area_m2' => $datos['m2']]);

            foreach ($eventos as $descripcion => $eventoId) {
                $precios = $datos['tarifas'][$descripcion] ?? null;
                $clave = ['espacio_id' => $espacio->id, 'evento_id' => $eventoId];

                if (!$precios) {
                    $espacio->retirarEvento($eventoId);
                    continue;
                }

                EspacioEvento::updateOrCreate($clave, ['requiere_evaluacion' => in_array($descripcion, $datos['evaluacion'] ?? [], true)]);
                foreach (self::TEMPORADAS as $i => $temporada) {
                    Tarifa::updateOrCreate([...$clave, 'temporada_id' => $temporadas[$temporada]], ['precio_dia' => $precios[$i]]);
                }
            }
        }
    }
}
