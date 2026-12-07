<?php

use App\Models\PlantillaDocumento;
use Illuminate\Database\Migrations\Migration;

/**
 * Los requisitos legales que cita una nota viven solo en requisitos_legales_naturaleza
 * (la misma tabla que exige los documentos legales). Se quita la copia que guardaban
 * las plantillas en contenido_estatico.requisitos_legales_por_naturaleza.
 */
return new class extends Migration
{
    public function up(): void
    {
        PlantillaDocumento::all()->each(function (PlantillaDocumento $plantilla) {
            $estatico = $plantilla->contenido_estatico ?? [];
            if (!array_key_exists('requisitos_legales_por_naturaleza', $estatico)) {
                return;
            }
            unset($estatico['requisitos_legales_por_naturaleza']);
            $plantilla->contenido_estatico = $estatico;
            $plantilla->save();
        });
    }

    public function down(): void
    {
        // Sin reversa: la copia era idéntica a requisitos_legales_naturaleza, que sigue siendo la fuente.
    }
};
