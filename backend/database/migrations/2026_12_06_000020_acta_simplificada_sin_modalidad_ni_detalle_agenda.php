<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Acta de Reunión Operativa simplificada:
 *  - La modalidad no se imprime en el acta: se quitan actas.modalidad_id y su catálogo `modalidades` (solo lo usaba el acta).
 *  - Los temas de la agenda son texto fijo de la plantilla, sin anotaciones por tema: se quita acta_agenda_detalles
 *    (sin datos) y de temas_agenda salen `codigo` y `requiere_dato`.
 *  - Las filas de firma son las de los asistentes (mínimo una por grupo): sale `filas_firma` de la plantilla.
 *  - Asistentes precargados (contacto del cliente y autor del acta) los resuelve el backend: `acta_asistentes.precargado`.
 *
 * Respaldo previo: pg_dump completo. Sin vuelta atrás automática (restaurar el respaldo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('modalidad_id');
        });
        Schema::dropIfExists('modalidades');
        Schema::dropIfExists('acta_agenda_detalles');

        Schema::table('acta_asistentes', function (Blueprint $table) {
            $table->boolean('precargado')->default(false)->after('tipo');
        });

        DB::statement(<<<'SQL'
            UPDATE plantillas_documentos
            SET contenido_estatico = jsonb_set(
                contenido_estatico::jsonb - 'filas_firma',
                '{temas_agenda}',
                COALESCE((
                    SELECT jsonb_agg(jsonb_build_object('texto', t->>'texto') ORDER BY ord)
                    FROM jsonb_array_elements(contenido_estatico::jsonb->'temas_agenda') WITH ORDINALITY AS x(t, ord)
                ), '[]'::jsonb)
            )::json
            WHERE contenido_estatico::jsonb->>'tipo_estructura' = 'acta_reunion_operativa'
        SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Migración sin vuelta atrás: restaure el respaldo previo (pg_dump).');
    }
};
