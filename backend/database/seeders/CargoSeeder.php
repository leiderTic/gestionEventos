<?php

namespace Database\Seeders;

use App\Models\Cargo;
use Illuminate\Database\Seeder;

/**
 * Catálogo de cargos institucionales (firmantes de notas y fichas). Idempotente.
 */
class CargoSeeder extends Seeder
{
    public function run(): void
    {
        $cargos = [
            ['codigo' => Cargo::JEFE_UNIDAD, 'nombre' => 'Jefe de la Unidad Campo Ferial Chuquiago Marka', 'orden' => 1],
            ['codigo' => Cargo::ENCARGADO_COMERCIALIZACION, 'nombre' => 'Encargado de Comercialización y Ventas', 'orden' => 2],
            ['codigo' => 'PROFESIONAL_COMERCIALIZACION', 'nombre' => 'Profesional en Comercialización y Ventas', 'orden' => 3],
            ['codigo' => Cargo::JEFE_UAF, 'nombre' => 'Jefe de la Unidad Administrativa Financiera', 'orden' => 4],
            ['codigo' => Cargo::JEFE_SEGURIDAD, 'nombre' => 'Jefe de Seguridad', 'orden' => 5],
            ['codigo' => Cargo::DIRECTOR_GENERAL, 'nombre' => 'Director General Ejecutivo', 'orden' => 6],
        ];

        foreach ($cargos as $cargo) {
            Cargo::updateOrCreate(['codigo' => $cargo['codigo']], $cargo + ['activo' => true]);
        }
    }
}
