<?php

use Database\Seeders\AreaEstadoSeeder;
use Database\Seeders\CargoSeeder;
use Database\Seeders\ElementoLogisticaSeeder;
use Database\Seeders\PlantillaDocumentoSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Montaje y desmontaje (antes Premontaje), última etapa del expediente. Sus documentos son filas de
 * cotizacion_documentos; aquí nacen las tablas de lo que se escribe en cada uno:
 *  - Logística interna del evento: logisticas_evento (1:1) y la cantidad de cada elemento del catálogo
 *    elementos_logistica (logistica_elementos).
 *  - Nota Interna a Seguridad: horarios_seguridad (precargados desde las actividades del Acta).
 *  - Formulario de Registro de Vehículos: vehiculos_autorizados.
 * Las actas de entrega y devolución solo se suben en PDF (sin tabla propia). Destinatario de la nota: cargo
 * JEFE_SEGURIDAD y su titular (firmante sin acceso).
 */
return new class extends Migration
{
    public function up(): void
    {
        // El seeder fija cada estado por su id: el 8 pasa de PREMONTAJE a MONTAJE_DESMONTAJE (historial intacto)
        (new AreaEstadoSeeder())->run();
        (new CargoSeeder())->run();
        UserSeeder::registrar(UserSeeder::JEFE_SEGURIDAD);

        Schema::create('elementos_logistica', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 60)->unique();
            $table->string('nombre', 120);
            $table->smallInteger('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('logisticas_evento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cotizacion_documento_id')->unique()->constrained('cotizacion_documentos')->cascadeOnDelete();
            $table->boolean('registro_difusion')->default(false);
            $table->string('paneleria', 255)->nullable();
            $table->timestamp('parqueo_desde')->nullable();
            $table->timestamp('parqueo_hasta')->nullable();
            $table->string('accesos', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('logistica_elementos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistica_evento_id')->constrained('logisticas_evento')->cascadeOnDelete();
            $table->foreignId('elemento_logistica_id')->constrained('elementos_logistica')->restrictOnDelete();
            $table->string('nombre', 120);
            $table->smallInteger('cantidad');
            $table->timestamps();
            $table->unique(['logistica_evento_id', 'elemento_logistica_id']);
        });

        Schema::create('horarios_seguridad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cotizacion_documento_id')->constrained('cotizacion_documentos')->cascadeOnDelete();
            $table->smallInteger('orden')->default(1);
            $table->string('codigo_actividad', 60)->nullable();
            $table->string('grupo', 120);
            $table->string('actividad', 150);
            $table->string('ambiente', 255);
            $table->date('fecha_desde');
            $table->date('fecha_hasta')->nullable();
            $table->string('lugar_acceso', 255);
            $table->time('hora_ingreso');
            $table->time('hora_salida');
            $table->timestamps();
            $table->index(['cotizacion_documento_id', 'orden']);
        });

        Schema::create('vehiculos_autorizados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cotizacion_documento_id')->constrained('cotizacion_documentos')->cascadeOnDelete();
            $table->smallInteger('orden')->default(1);
            $table->string('placa', 15);
            $table->date('fecha_ingreso');
            $table->date('fecha_salida');
            $table->timestamps();
            $table->index(['cotizacion_documento_id', 'orden']);
        });

        (new ElementoLogisticaSeeder())->run();
        PlantillaDocumentoSeeder::sembrarMontajeDesmontaje();
    }

    public function down(): void
    {
        DB::table('cotizacion_documentos')
            ->whereIn('codigo_tipo', ['LOGISTICA_EVENTO', 'NOTA_SEGURIDAD', 'REGISTRO_VEHICULOS', 'ACTA_ENTREGA', 'ACTA_DEVOLUCION'])
            ->delete();
        DB::table('plantillas_documentos')->whereIn('codigo', ['LOGISTICA_EVENTO', 'NOTA_SEGURIDAD', 'REGISTRO_VEHICULOS'])->delete();

        Schema::dropIfExists('vehiculos_autorizados');
        Schema::dropIfExists('horarios_seguridad');
        Schema::dropIfExists('logistica_elementos');
        Schema::dropIfExists('logisticas_evento');
        Schema::dropIfExists('elementos_logistica');

        DB::table('users')->where('username', UserSeeder::JEFE_SEGURIDAD['username'])->update(['cargo_id' => null]);
        DB::table('cargos')->where('codigo', 'JEFE_SEGURIDAD')->delete();
        DB::table('estados')->where('codigo', 'MONTAJE_DESMONTAJE')->update([
            'codigo' => 'PREMONTAJE',
            'nombre' => 'Premontaje',
            'descripcion' => 'Preparación del montaje con el contrato firmado',
        ]);
    }
};
