<?php

use App\Models\PlantillaDocumento;
use Database\Seeders\PlantillaDocumentoSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Los textos fijos que el canvas tenía escritos en el código pasan a contenido_estatico de cada plantilla
 * (editables en el diseñador), con el mismo texto que se imprimía. Además:
 *  - textos que estaban en parametros_default (adjuntos/copia de la factura, lugar y nota del acta) pasan a contenido_estatico;
 *  - se quitan claves que ningún documento usa (referencia_base, cargo_firmante, institucion_firmante y los
 *    fragmentos viejos de servicios, que siguen en la vista Blade de documentos antiguos).
 * Solo se agregan claves que faltan; lo editado en el diseñador se conserva.
 */
return new class extends Migration
{
    private const SIN_USO = ['referencia_base', 'cargo_firmante', 'institucion_firmante', 'parrafo_intro', 'parrafo_orden_servicios', 'facturacion_texto'];

    public function up(): void
    {
        PlantillaDocumento::all()->each(function (PlantillaDocumento $plantilla) {
            $estatico = $plantilla->contenido_estatico ?? [];
            $params = $plantilla->parametros_default ?? [];

            switch ($estatico['tipo_estructura'] ?? null) {
                case 'arrendamiento':
                case 'servicios':
                    // El fragmento viejo de servicios no tenía {plazo}: se reemplaza por el texto que imprime la nota
                    if (($estatico['tipo_estructura'] ?? null) === 'servicios') {
                        unset($estatico['parrafo_formalizacion']);
                    }
                    $estatico = array_diff_key($estatico, array_flip(self::SIN_USO));
                    $estatico += PlantillaDocumentoSeeder::TEXTOS_NOTA_RESPUESTA;
                    break;
                case 'emision_factura':
                    $estatico += [
                        'columna_banco' => 'BANCO UNION',
                        'adjuntos' => $params['adjuntos'] ?? 'Adj. Boucher de Deposito Bancario',
                        'copia' => $params['copia'] ?? 'CC: Arch',
                    ];
                    unset($params['adjuntos'], $params['copia']);
                    break;
                case 'acta_reunion_operativa':
                    $estatico += [
                        'lugar_default' => $params['lugar_default'] ?? 'CFCM',
                        'nota_horarios' => $params['nota_horarios'] ?? '(*) HORARIOS APROXIMADOS',
                    ];
                    unset($params['lugar_default'], $params['nota_horarios']);
                    break;
                case 'informe_tecnico':
                case 'nota_interna':
                case 'memorandum':
                    $estatico += ['formula_cierre' => 'Es cuanto informo para fines consiguientes.'];
                    break;
                case 'nota_externa':
                case 'en_blanco':
                    $estatico += ['formula_cierre' => 'Atentamente,'];
                    break;
            }

            $plantilla->contenido_estatico = $estatico;
            $plantilla->parametros_default = $params;
            $plantilla->save();
        });
    }

    public function down(): void
    {
        // Sin reversa: respaldo previo de la BD (los textos eran los mismos que el canvas tenía en el código).
    }
};
