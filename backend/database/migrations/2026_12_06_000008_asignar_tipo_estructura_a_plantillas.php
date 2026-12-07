<?php

use App\Models\PlantillaDocumento;
use Illuminate\Database\Migrations\Migration;

/**
 * contenido_estatico.tipo_estructura es la única forma de saber qué editor y qué estructura usa una plantilla
 * (antes se adivinaba buscando fragmentos dentro del código). Las notas de respuesta y las plantillas
 * que no lo tenían reciben su valor; solo se agrega la clave, el resto del contenido no cambia.
 */
return new class extends Migration
{
    private const TIPOS = [
        'RESPUESTA_ARRENDAMIENTO' => 'arrendamiento',
        'RESPUESTA_SERVICIOS_ADICIONALES' => 'servicios',
    ];

    public function up(): void
    {
        PlantillaDocumento::all()->each(function (PlantillaDocumento $plantilla) {
            $estatico = $plantilla->contenido_estatico ?? [];
            if (!empty($estatico['tipo_estructura'])) {
                return;
            }
            $estatico['tipo_estructura'] = self::TIPOS[$plantilla->codigo] ?? 'en_blanco';
            $plantilla->contenido_estatico = $estatico;
            $plantilla->save();
        });
    }

    public function down(): void
    {
        // Sin reversa: la clave solo hace explícito el tipo que antes se deducía del código.
    }
};
