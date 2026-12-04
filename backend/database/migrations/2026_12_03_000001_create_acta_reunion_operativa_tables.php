<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Catálogo de puntos reglamentarios de la agenda (Idiom: Clasificación)
        Schema::create('acta_agenda_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('orden')->default(1);
            $table->string('codigo', 50)->unique();
            $table->text('detalle');
            $table->boolean('requiere_detalle_extra')->default(false);
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();
        });

        // 2. Catálogo de actividades de cumplimiento de condiciones (Idiom: Clasificación)
        Schema::create('acta_actividades_tipo', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('orden')->default(1);
            $table->string('codigo', 50)->unique();
            $table->string('nombre', 255);
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();
        });

        // 3. Ampliar tabla maestra actas para almacenar datos estructurados y archivo firmado opcional
        Schema::table('actas', function (Blueprint $table) {
            $table->string('archivo_path')->nullable()->change();
            $table->string('hora_inicio', 15)->nullable()->after('resumen_acuerdos');
            $table->string('hora_fin', 15)->nullable()->after('hora_inicio');
            $table->string('lugar', 150)->nullable()->default('CFCM')->after('hora_fin');
            $table->text('acuerdos_observaciones')->nullable()->after('lugar');
            $table->string('pdf_firmado_path')->nullable()->after('acuerdos_observaciones');
            $table->boolean('bloqueado')->default(false)->after('pdf_firmado_path');
            $table->foreignId('user_id')->nullable()->after('bloqueado')->constrained('users')->nullOnDelete();
        });

        // 4. Detalle de puntos considerados por Acta (Idiom: Maestro-Detalle)
        Schema::create('acta_agenda_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acta_id')->constrained('actas')->cascadeOnDelete();
            $table->foreignId('agenda_item_id')->nullable()->constrained('acta_agenda_items')->nullOnDelete();
            $table->unsignedSmallInteger('orden')->default(1);
            $table->text('detalle_texto');
            $table->text('detalle_adicional')->nullable();
            $table->timestamps();

            $table->index(['acta_id', 'orden']);
        });

        // 5. Detalle de cumplimiento de condiciones / horarios por Acta (Idiom: Maestro-Detalle)
        Schema::create('acta_condiciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acta_id')->constrained('actas')->cascadeOnDelete();
            $table->foreignId('actividad_tipo_id')->nullable()->constrained('acta_actividades_tipo')->nullOnDelete();
            $table->unsignedSmallInteger('orden')->default(1);
            $table->string('actividad_nombre', 255);
            $table->string('fecha', 60)->nullable();
            $table->string('hora_inicio', 20)->nullable();
            $table->string('hora_conclusion', 20)->nullable();
            $table->timestamps();

            $table->index(['acta_id', 'orden']);
        });

        // 6. Detalle de asistentes / firmantes por Acta (Idiom: Maestro-Detalle)
        Schema::create('acta_asistentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acta_id')->constrained('actas')->cascadeOnDelete();
            $table->string('tipo', 20)->index(); // ORGANIZADOR | CFCM
            $table->unsignedSmallInteger('orden')->default(1);
            $table->string('nombre', 150);
            $table->string('cargo_entidad', 150)->nullable();
            $table->string('telefono', 40)->nullable();
            $table->timestamps();

            $table->index(['acta_id', 'tipo', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acta_asistentes');
        Schema::dropIfExists('acta_condiciones');
        Schema::dropIfExists('acta_agenda_detalles');

        Schema::table('actas', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn([
                'hora_inicio',
                'hora_fin',
                'lugar',
                'acuerdos_observaciones',
                'pdf_firmado_path',
                'bloqueado',
                'user_id',
            ]);
        });

        Schema::dropIfExists('acta_actividades_tipo');
        Schema::dropIfExists('acta_agenda_items');
    }
};
