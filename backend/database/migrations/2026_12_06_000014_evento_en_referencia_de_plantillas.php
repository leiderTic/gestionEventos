<?php

use App\Models\PlantillaDocumento;
use Illuminate\Database\Migrations\Migration;

/**
 * El canvas agregaba " - {EVENTO}" a toda referencia (REF.:). Ahora es un tramo opcional del propio texto de la
 * plantilla: lo conservan las que ya lo imprimían (Arrendamiento) y la nota de Servicios Adicionales no lo lleva
 * (formato oficial 4B). Las genéricas no tienen evento, así que no cambian.
 */
return new class extends Migration
{
    private const SUFIJO = '[ - {evento_nombre_mayusculas}]';

    public function up(): void
    {
        PlantillaDocumento::all()->each(function (PlantillaDocumento $plantilla) {
            $estatico = $plantilla->contenido_estatico ?? [];
            if (($estatico['tipo_estructura'] ?? null) !== 'arrendamiento' || empty($estatico['referencia'])
                || str_contains($estatico['referencia'], '{evento_nombre')) {
                return;
            }
            $estatico['referencia'] .= self::SUFIJO;
            $plantilla->contenido_estatico = $estatico;
            $plantilla->save();
        });
    }

    public function down(): void
    {
        // Sin reversa: el texto conserva lo que la nota ya imprimía.
    }
};
