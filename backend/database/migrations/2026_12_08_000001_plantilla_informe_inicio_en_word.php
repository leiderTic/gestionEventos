<?php

use Database\Seeders\PlantillaDocumentoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Formato en que se entrega cada plantilla: `pdf` (DomPDF imprime el html_canvas) o `docx` (PhpWord lo convierte).
 * Las plantillas existentes quedan en pdf; nace la plantilla del Informe de Inicio, que se entrega en Word.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plantillas_documentos', function (Blueprint $table) {
            $table->string('formato_salida', 10)->default('pdf')->after('prefijo_cite');
        });

        PlantillaDocumentoSeeder::sembrarInformeInicio();
    }

    public function down(): void
    {
        DB::table('plantillas_documentos')->where('codigo', 'INFORME_INICIO')->delete();

        Schema::table('plantillas_documentos', function (Blueprint $table) {
            $table->dropColumn('formato_salida');
        });
    }
};
