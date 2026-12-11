<?php

namespace Database\Seeders;

use App\Models\FaseOcupacion;
use Illuminate\Database\Seeder;

/** Fases de ocupación de un espacio alrededor del evento. Idempotente; también lo invoca su migración. */
class FaseOcupacionSeeder extends Seeder
{
    public function run(): void
    {
        $fases = [
            ['codigo' => 'PREMONTAJE', 'nombre' => 'Premontaje', 'orden' => 1, 'respecto_evento' => FaseOcupacion::ANTES],
            ['codigo' => 'MONTAJE', 'nombre' => 'Montaje', 'orden' => 2, 'respecto_evento' => FaseOcupacion::ANTES],
            ['codigo' => 'DESMONTAJE', 'nombre' => 'Desmontaje', 'orden' => 3, 'respecto_evento' => FaseOcupacion::DESPUES],
            ['codigo' => 'POSTMONTAJE', 'nombre' => 'Postmontaje', 'orden' => 4, 'respecto_evento' => FaseOcupacion::DESPUES],
        ];

        foreach ($fases as $fase) {
            FaseOcupacion::updateOrCreate(['codigo' => $fase['codigo']], $fase + ['obligatoria' => true, 'activo' => true]);
        }
    }
}
