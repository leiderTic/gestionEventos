<?php

use Database\Seeders\ResultadoHabilitacionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Resultados de la Verificación de Habilitación como catálogo: el texto del dictamen y las reglas
 * (si permite avanzar a la reserva y si exige justificación) son datos, no código.
 * Reemplaza la columna de texto verificaciones_habilitacion.resultado y las opciones guardadas en la plantilla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resultados_habilitacion', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 60);
            $table->string('texto_dictamen', 255);
            $table->boolean('permite_avanzar')->default(false);
            $table->boolean('requiere_justificacion')->default(true);
            $table->unsignedSmallInteger('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        (new ResultadoHabilitacionSeeder())->run();

        Schema::table('verificaciones_habilitacion', function (Blueprint $table) {
            $table->foreignId('resultado_id')->nullable()->after('criterios_respuestas')->constrained('resultados_habilitacion')->restrictOnDelete();
        });
        DB::statement('UPDATE verificaciones_habilitacion v SET resultado_id = r.id FROM resultados_habilitacion r WHERE r.codigo = v.resultado');
        DB::statement('ALTER TABLE verificaciones_habilitacion ALTER COLUMN resultado_id SET NOT NULL');
        Schema::table('verificaciones_habilitacion', fn (Blueprint $table) => $table->dropColumn('resultado'));

        // Las opciones y reglas ya no viven en la plantilla
        DB::statement("UPDATE plantillas_documentos SET
            contenido_estatico = (contenido_estatico::jsonb - 'opciones_resultado')::json,
            parametros_default = (parametros_default::jsonb - 'requiere_justificacion_si_observado' - 'requiere_justificacion_si_inhabilitado')::json
            WHERE codigo = 'VERIFICACION_HABILITACION'");
    }

    public function down(): void
    {
        Schema::table('verificaciones_habilitacion', fn (Blueprint $table) => $table->string('resultado', 30)->nullable()->index()->after('criterios_respuestas'));
        DB::statement('UPDATE verificaciones_habilitacion v SET resultado = r.codigo FROM resultados_habilitacion r WHERE r.id = v.resultado_id');
        DB::statement('ALTER TABLE verificaciones_habilitacion ALTER COLUMN resultado SET NOT NULL');

        DB::statement("UPDATE plantillas_documentos SET
            contenido_estatico = jsonb_set(contenido_estatico::jsonb, '{opciones_resultado}',
                (SELECT jsonb_agg(jsonb_build_object('codigo', codigo, 'texto', texto_dictamen) ORDER BY orden) FROM resultados_habilitacion))::json,
            parametros_default = (COALESCE(parametros_default::jsonb, '{}'::jsonb)
                || '{\"requiere_justificacion_si_observado\": true, \"requiere_justificacion_si_inhabilitado\": true}'::jsonb)::json
            WHERE codigo = 'VERIFICACION_HABILITACION'");

        Schema::table('verificaciones_habilitacion', fn (Blueprint $table) => $table->dropConstrainedForeignId('resultado_id'));
        Schema::dropIfExists('resultados_habilitacion');
    }
};
