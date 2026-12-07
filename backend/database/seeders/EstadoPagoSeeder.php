<?php

namespace Database\Seeders;

use App\Models\EstadoPago;
use Illuminate\Database\Seeder;

/**
 * Catálogo de estados del pago. Idempotente.
 */
class EstadoPagoSeeder extends Seeder
{
    public function run(): void
    {
        $estados = [
            ['codigo' => EstadoPago::PENDIENTE, 'nombre' => 'Pendiente', 'orden' => 1],
            ['codigo' => EstadoPago::VERIFICADO, 'nombre' => 'Validado', 'orden' => 2],
            ['codigo' => EstadoPago::RECHAZADO, 'nombre' => 'Rechazado', 'orden' => 3],
        ];

        foreach ($estados as $estado) {
            EstadoPago::updateOrCreate(['codigo' => $estado['codigo']], $estado + ['activo' => true]);
        }
    }
}
