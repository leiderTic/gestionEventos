<?php

use App\Models\PlantillaDocumento;
use Illuminate\Database\Migrations\Migration;

/**
 * Plantilla base = hoja carta, márgenes y paginación (código del canvas). Todo lo demás es de cada plantilla:
 * logo del encabezado, marca de agua y las imágenes del pie de página. Las imágenes que el canvas ponía por
 * defecto pasan a contenido_estatico con el mismo archivo, así ningún documento cambia. Solo agrega claves que faltan.
 */
return new class extends Migration
{
    private const IMAGENES = [
        'logo_url' => '/image/plantilla/logo-ucpp-oficial.png',
        'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
        'pie_logo_izquierdo_url' => '/image/plantilla/logo-mefp.png',
        'pie_logo_derecho_url' => '/image/plantilla/info-oficina.png',
    ];

    public function up(): void
    {
        PlantillaDocumento::all()->each(function (PlantillaDocumento $plantilla) {
            $estatico = $plantilla->contenido_estatico ?? [];
            foreach (self::IMAGENES as $clave => $ruta) {
                if (empty($estatico[$clave])) {
                    $estatico[$clave] = $ruta;
                }
            }
            $plantilla->contenido_estatico = $estatico;
            $plantilla->save();
        });
    }

    public function down(): void
    {
        // Sin reversa: solo completa imágenes con las que el canvas ya imprimía.
    }
};
