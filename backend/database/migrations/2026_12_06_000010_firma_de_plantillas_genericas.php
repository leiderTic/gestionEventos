<?php

use App\Models\PlantillaDocumento;
use Illuminate\Database\Migrations\Migration;

/**
 * La firma de las plantillas genéricas (en_blanco / nota_externa) ya no tiene valores de respaldo en el canvas:
 * se completan en la plantilla los datos vacíos con lo mismo que se imprimía. Lo ya cargado se conserva.
 */
return new class extends Migration
{
    private const FIRMA = [
        'cargo_firma' => 'FIRMA AUTORIZADA',
        'institucion_firma' => 'Unidad de Coordinación de Programas y Proyectos - UCPP',
        'ministerio_firma' => 'Ministerio de Economía y Finanzas Públicas',
    ];

    public function up(): void
    {
        PlantillaDocumento::all()->each(function (PlantillaDocumento $plantilla) {
            $estatico = $plantilla->contenido_estatico ?? [];
            if (!in_array($estatico['tipo_estructura'] ?? null, ['en_blanco', 'nota_externa'], true)) {
                return;
            }
            foreach (self::FIRMA as $clave => $valor) {
                // El cargo vacío con remitente cargado imprimía el remitente: se respeta
                if ($clave === 'cargo_firma' && !empty($estatico['remitente_nombre'])) {
                    continue;
                }
                if (empty($estatico[$clave])) {
                    $estatico[$clave] = $valor;
                }
            }
            $plantilla->contenido_estatico = $estatico;
            $plantilla->save();
        });
    }

    public function down(): void
    {
        // Sin reversa: solo completa datos vacíos con lo que ya se imprimía.
    }
};
