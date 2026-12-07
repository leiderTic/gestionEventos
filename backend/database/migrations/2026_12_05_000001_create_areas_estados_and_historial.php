<?php

use Database\Seeders\AreaEstadoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Normaliza el estado del expediente:
 *  - Catálogo `areas` (relacionado con usuarios y estados).
 *  - Catálogo `estados` reemplaza la columna entera `cotizaciones.paso` por `cotizaciones.estado_id`.
 *  - `cotizacion_estado_historial` registra el recorrido del expediente.
 * Conserva los datos existentes (no requiere migrate:fresh).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 80);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('estados', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('orden')->unique();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 40);
            $table->string('descripcion', 150)->nullable();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        (new AreaEstadoSeeder())->run();

        // Área de cada usuario a partir de su rol técnico actual
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->after('id')->constrained('areas')->nullOnDelete();
        });

        $rolArea = [
            'Tecnico Comercial' => 'COMERCIAL',
            'Tecnico UAF' => 'UAF',
            'Tecnico Legal' => 'LEGAL',
            'Jefe' => 'JEFATURA',
        ];
        foreach ($rolArea as $rol => $codigoArea) {
            DB::statement(
                "UPDATE users SET area_id = (SELECT id FROM areas WHERE codigo = ?)
                 WHERE area_id IS NULL AND id IN (
                    SELECT mhr.model_id FROM model_has_roles mhr
                    JOIN roles r ON r.id = mhr.role_id
                    WHERE r.name = ? AND mhr.model_type = ?
                 )",
                [$codigoArea, $rol, 'App\\Models\\User']
            );
        }

        // Estado de la cotización: paso (entero) -> estado_id (FK)
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->foreignId('estado_id')->nullable()->after('fecha_fin')->constrained('estados')->restrictOnDelete();
        });

        DB::statement('UPDATE cotizaciones SET estado_id = (SELECT id FROM estados WHERE estados.orden = LEAST(GREATEST(cotizaciones.paso, 1), 14))');
        DB::statement('ALTER TABLE cotizaciones ALTER COLUMN estado_id SET NOT NULL');

        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropColumn('paso');
        });

        Schema::create('cotizacion_estado_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cotizacion_id')->constrained('cotizaciones')->cascadeOnDelete();
            $table->foreignId('estado_id')->constrained('estados')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fecha_inicio');
            $table->timestamp('fecha_fin')->nullable();
            $table->string('observacion', 255)->nullable();
            $table->timestamps();

            $table->index(['cotizacion_id', 'fecha_fin']);
        });

        // Estado vigente de cada expediente existente como punto de partida del historial
        DB::statement(
            "INSERT INTO cotizacion_estado_historial (cotizacion_id, estado_id, user_id, fecha_inicio, observacion, created_at, updated_at)
             SELECT id, estado_id, NULL, COALESCE(updated_at, created_at, NOW()), 'Estado vigente al migrar el catálogo de estados', NOW(), NOW()
             FROM cotizaciones"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('cotizacion_estado_historial');

        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->integer('paso')->default(1)->after('fecha_fin');
        });
        DB::statement('UPDATE cotizaciones SET paso = (SELECT orden FROM estados WHERE estados.id = cotizaciones.estado_id)');
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('estado_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });

        Schema::dropIfExists('estados');
        Schema::dropIfExists('areas');
    }
};
