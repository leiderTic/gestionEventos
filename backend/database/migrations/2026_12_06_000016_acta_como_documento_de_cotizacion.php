<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El Acta de Reunión Operativa pasa a ser un documento de la cotización (como la Verificación de Habilitación):
 *  - `actas` guarda solo su contenido y se enlaza 1:1 con su fila en `cotizacion_documentos`, que lleva la fecha,
 *    quién la registró, el PDF firmado y el bloqueo.
 *  - Ya no se programan reuniones: `reuniones` se fusiona en el acta (fecha → documento, modalidad → acta) y se elimina.
 *  - Temas y actividades fijos viven en la plantilla del acta (migración 000015): se eliminan sus catálogos y los
 *    detalles guardan el `codigo` de la plantilla y una copia del texto.
 *  - El estado REUNION_OPERATIVA se nombra "Preparación del evento" (el código no cambia).
 *
 * Respaldo previo: pg_dump completo antes de ejecutarla. Sin vuelta atrás automática (restaurar el respaldo).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            Schema::table('actas', function (Blueprint $table) {
                $table->foreignId('cotizacion_documento_id')->nullable()->after('id');
                $table->foreignId('modalidad_id')->nullable()->after('lugar');
            });

            // Actas antiguas (solo el escaneo): documento firmado y bloqueado con la fecha y el autor de su reunión
            $plantillaId = DB::table('plantillas_documentos')->where('codigo', 'ACTA_REUNION_OPERATIVA')->value('id');
            $antiguas = DB::table('actas')
                ->join('reuniones', 'reuniones.id', '=', 'actas.reunion_id')
                ->select('actas.*', 'reuniones.cotizacion_id', 'reuniones.fecha as reunion_fecha', 'reuniones.user_id as reunion_user_id', 'reuniones.modalidad_id as reunion_modalidad_id')
                ->get();

            foreach ($antiguas as $acta) {
                $archivo = $acta->pdf_firmado_path ?: $acta->archivo_path;
                $documentoId = DB::table('cotizacion_documentos')->insertGetId([
                    'cotizacion_id' => $acta->cotizacion_id,
                    'plantilla_id' => $plantillaId,
                    'codigo_tipo' => 'ACTA_REUNION_OPERATIVA',
                    'fecha' => $acta->reunion_fecha,
                    'cite' => '',
                    'usuario_id' => $acta->user_id ?: $acta->reunion_user_id,
                    'pdf_firmado_path' => $archivo,
                    'fecha_firma' => $archivo ? $acta->updated_at : null,
                    'bloqueado' => (bool) ($archivo || $acta->bloqueado),
                    'created_at' => $acta->created_at,
                    'updated_at' => $acta->updated_at,
                ]);

                DB::table('actas')->where('id', $acta->id)->update([
                    'cotizacion_documento_id' => $documentoId,
                    'modalidad_id' => $acta->reunion_modalidad_id,
                    'acuerdos_observaciones' => $acta->acuerdos_observaciones ?: $acta->resumen_acuerdos,
                ]);
            }

            Schema::table('actas', function (Blueprint $table) {
                $table->dropForeign(['reunion_id']);
                $table->dropForeign(['user_id']);
                $table->dropColumn(['reunion_id', 'user_id', 'archivo_path', 'resumen_acuerdos', 'pdf_firmado_path', 'bloqueado']);
                $table->unique('cotizacion_documento_id');
                $table->foreign('cotizacion_documento_id')->references('id')->on('cotizacion_documentos')->cascadeOnDelete();
                $table->foreign('modalidad_id')->references('id')->on('modalidades');
            });
            DB::statement('ALTER TABLE actas ALTER COLUMN cotizacion_documento_id SET NOT NULL');
            DB::statement("ALTER TABLE actas ALTER COLUMN hora_inicio TYPE time USING NULLIF(hora_inicio, '')::time");
            DB::statement("ALTER TABLE actas ALTER COLUMN hora_fin TYPE time USING NULLIF(hora_fin, '')::time");
            // El lugar por defecto es de la plantilla (lugar_default), no del esquema
            DB::statement('ALTER TABLE actas ALTER COLUMN lugar DROP DEFAULT');

            Schema::drop('reuniones');

            // Detalles: el código de la plantilla reemplaza a los catálogos (están vacíos)
            Schema::table('acta_agenda_detalles', function (Blueprint $table) {
                $table->dropForeign(['agenda_item_id']);
                $table->dropColumn('agenda_item_id');
                $table->string('codigo', 60)->nullable()->after('acta_id');
            });
            Schema::table('acta_condiciones', function (Blueprint $table) {
                $table->dropForeign(['actividad_tipo_id']);
                $table->dropColumn('actividad_tipo_id');
                $table->string('codigo', 60)->nullable()->after('acta_id');
            });
            DB::statement("ALTER TABLE acta_condiciones ALTER COLUMN hora_inicio TYPE time USING NULLIF(hora_inicio, '')::time");
            DB::statement("ALTER TABLE acta_condiciones ALTER COLUMN hora_conclusion TYPE time USING NULLIF(hora_conclusion, '')::time");

            Schema::drop('acta_agenda_items');
            Schema::drop('acta_actividades_tipo');

            DB::table('estados')->where('codigo', 'REUNION_OPERATIVA')->update([
                'nombre' => 'Preparación del evento',
                'descripcion' => 'Acta de reunión operativa y pagos pendientes',
            ]);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Migración sin vuelta atrás: restaure el respaldo previo (pg_dump) para volver al esquema de reuniones.');
    }
};
