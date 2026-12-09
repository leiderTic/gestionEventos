<?php

use Database\Seeders\AreaEstadoSeeder;
use Database\Seeders\CargoSeeder;
use Database\Seeders\PlantillaDocumentoSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Informe de Cierre, último documento de Montaje y desmontaje. Al subirlo firmado el expediente pasa al estado final
 * Concluido. Lo que se escribe en el informe va en informes_cierre (1:1 con su documento) y la evaluación del cliente
 * (Anexo 2) en informe_cierre_evaluaciones (una calificación por pregunta de la plantilla). Destinatario: cargo
 * DIRECTOR_GENERAL y su titular (firmante sin acceso).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new AreaEstadoSeeder())->run();
        (new CargoSeeder())->run();
        UserSeeder::registrar(UserSeeder::DIRECTOR_GENERAL);

        Schema::create('informes_cierre', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cotizacion_documento_id')->unique()->constrained('cotizacion_documentos')->cascadeOnDelete();
            $table->text('novedades')->nullable();
            $table->text('detalle_montaje');
            $table->text('detalle_desmontaje');
            $table->text('detalle_acta_entrega');
            $table->text('detalle_acta_devolucion');
            $table->text('danos');
            $table->integer('cantidad_visitantes');
            $table->integer('cantidad_organizadores');
            $table->text('sugerencias')->nullable();
            $table->timestamps();
        });

        Schema::create('informe_cierre_evaluaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('informe_cierre_id')->constrained('informes_cierre')->cascadeOnDelete();
            $table->string('codigo', 60);
            $table->string('pregunta', 255);
            $table->smallInteger('calificacion');
            $table->timestamps();
            $table->unique(['informe_cierre_id', 'codigo']);
        });

        PlantillaDocumentoSeeder::sembrarInformeCierre();
    }

    public function down(): void
    {
        DB::table('cotizacion_documentos')->where('codigo_tipo', 'INFORME_CIERRE')->delete();
        DB::table('plantillas_documentos')->where('codigo', 'INFORME_CIERRE')->delete();

        Schema::dropIfExists('informe_cierre_evaluaciones');
        Schema::dropIfExists('informes_cierre');

        // Los expedientes concluidos vuelven a Montaje y desmontaje
        $concluido = DB::table('estados')->where('codigo', 'CONCLUIDO')->value('id');
        if ($concluido) {
            $montaje = DB::table('estados')->where('codigo', 'MONTAJE_DESMONTAJE')->value('id');
            $concluidas = DB::table('cotizaciones')->where('estado_id', $concluido)->pluck('id');
            DB::table('cotizacion_estado_historial')->whereIn('cotizacion_id', $concluidas)->where('estado_id', $montaje)->update(['fecha_fin' => null]);
            DB::table('cotizaciones')->whereIn('id', $concluidas)->update(['estado_id' => $montaje]);
            DB::table('cotizacion_estado_historial')->where('estado_id', $concluido)->delete();
            DB::table('estados')->where('id', $concluido)->delete();
        }

        DB::table('users')->where('username', UserSeeder::DIRECTOR_GENERAL['username'])->update(['cargo_id' => null]);
        DB::table('cargos')->where('codigo', 'DIRECTOR_GENERAL')->delete();
    }
};
