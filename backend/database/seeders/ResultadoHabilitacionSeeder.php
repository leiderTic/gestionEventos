<?php

namespace Database\Seeders;

use App\Models\ResultadoHabilitacion;
use Illuminate\Database\Seeder;

/**
 * Resultados de la Verificación de Habilitación con sus reglas (avanzar a reserva, exigir justificación). Idempotente.
 */
class ResultadoHabilitacionSeeder extends Seeder
{
    public function run(): void
    {
        $resultados = [
            ['codigo' => 'HABILITADO', 'nombre' => 'Habilitado', 'texto_dictamen' => 'HABILITADO PARA CONTINUAR CON EL PROCESO DE COTIZACIÓN / ARRENDAMIENTO', 'permite_avanzar' => true, 'requiere_justificacion' => false, 'orden' => 1],
            ['codigo' => 'INHABILITADO', 'nombre' => 'Inhabilitado', 'texto_dictamen' => 'INHABILITADO PARA CONTINUAR CON EL PROCESO', 'permite_avanzar' => false, 'requiere_justificacion' => true, 'orden' => 2],
            ['codigo' => 'OBSERVADO', 'nombre' => 'Observado', 'texto_dictamen' => 'OBSERVADO – REQUIERE ACLARACIÓN, SUBSANACIÓN O VERIFICACIÓN COMPLEMENTARIA', 'permite_avanzar' => false, 'requiere_justificacion' => true, 'orden' => 3],
        ];

        foreach ($resultados as $resultado) {
            ResultadoHabilitacion::updateOrCreate(['codigo' => $resultado['codigo']], $resultado + ['activo' => true]);
        }
    }
}
