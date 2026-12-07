<?php

use App\Models\PlantillaDocumento;
use Database\Seeders\NaturalezaJuridicaSeeder;
use Database\Seeders\PlantillaDocumentoSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * 1. Nota de respuesta de Servicios Adicionales con su propio formato oficial (4B): reemplaza los textos que
 *    compartía con Arrendamiento y fija su plazo de formalización (3 días hábiles) en parametros_default.
 * 2. Requisitos de "Otros solicitantes" según las notas oficiales 4A/4B (el catálogo tenía otros tres).
 */
return new class extends Migration
{
    /** Textos de Arrendamiento que la nota de Servicios no usa. */
    private const CLAVES_SOLO_ARRENDAMIENTO = [
        'parrafo_agradecimiento', 'parrafo_disponibilidad', 'inciso_anticipo', 'inciso_documentacion',
        'inciso_facturacion', 'parrafo_saldo', 'inciso_saldo', 'inciso_garantia', 'normativa_reglamento',
    ];

    public function up(): void
    {
        $plantilla = PlantillaDocumento::where('codigo', 'RESPUESTA_SERVICIOS_ADICIONALES')->first();
        if ($plantilla) {
            $estatico = array_diff_key($plantilla->contenido_estatico ?? [], array_flip(self::CLAVES_SOLO_ARRENDAMIENTO));
            $plantilla->contenido_estatico = array_merge($estatico, PlantillaDocumentoSeeder::TEXTOS_NOTA_SERVICIOS);
            $plantilla->parametros_default = ($plantilla->parametros_default ?? []) + ['plazo_formalizacion_dias' => 3];
            $plantilla->save();
        }

        // Seeder idempotente: actualiza OTROS_1..3 y agrega OTROS_4 (ningún expediente los usaba)
        (new NaturalezaJuridicaSeeder())->run();
    }

    public function down(): void
    {
        // Sin reversa: corrige datos al formato oficial.
    }
};
