<?php

namespace Database\Seeders;

use App\Models\Evento;
use Illuminate\Database\Seeder;

class EventoSeeder extends Seeder
{
    public function run(): void
    {
        $eventos = [
            ['descripcion' => 'Evento Social', 'plazo_formalizacion_dias' => 3],
            ['descripcion' => 'Evento Corporativo', 'plazo_formalizacion_dias' => 3],
            ['descripcion' => 'Feria y Exposición', 'plazo_formalizacion_dias' => 7],
            ['descripcion' => 'Conciertos y Espectáculos', 'plazo_formalizacion_dias' => 3],
        ];

        foreach ($eventos as $ev) {
            Evento::updateOrCreate(
                ['descripcion' => $ev['descripcion']],
                ['plazo_formalizacion_dias' => $ev['plazo_formalizacion_dias']]
            );
        }
    }
}
