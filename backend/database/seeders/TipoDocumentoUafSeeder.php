<?php

namespace Database\Seeders;

use App\Models\TipoDocumentoUaf;
use Illuminate\Database\Seeder;

/**
 * Documentos financieros que carga UAF y cuáles son obligatorios para devolver a Comercial. Idempotente.
 */
class TipoDocumentoUafSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            ['codigo' => 'C31', 'nombre' => 'Comprobante C31', 'nombre_corto' => 'C31', 'descripcion' => 'Registro presupuestario / contable UAF', 'obligatorio' => true, 'orden' => 1],
            ['codigo' => 'FACTURA', 'nombre' => 'Factura emitida', 'nombre_corto' => 'Factura', 'descripcion' => 'Factura fiscal emitida por Tesorería', 'obligatorio' => true, 'orden' => 2],
        ];

        foreach ($tipos as $tipo) {
            TipoDocumentoUaf::updateOrCreate(['codigo' => $tipo['codigo']], $tipo + ['activo' => true]);
        }
    }
}
