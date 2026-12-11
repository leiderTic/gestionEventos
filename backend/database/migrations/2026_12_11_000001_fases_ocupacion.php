<?php

use Database\Seeders\FaseOcupacionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fases de ocupación de la cotización (premontaje, montaje, desmontaje, postmontaje): catálogo fases_ocupacion
 * y su detalle cotizacion_fases (inicio y fin de cada fase). Se registran al cotizar, antes de elegir los
 * espacios; con ellas se calcula la disponibilidad, el calendario y se precargan la nota de arrendamiento y el
 * Acta. Las cotizaciones anteriores quedan sin fases (el calendario usa la nota/Acta como antes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fases_ocupacion', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 80);
            $table->smallInteger('orden');
            // Antes o después de los días del evento (regla de orden de las fechas)
            $table->string('respecto_evento', 10);
            $table->boolean('obligatoria')->default(true);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('cotizacion_fases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cotizacion_id')->constrained('cotizaciones')->cascadeOnDelete();
            $table->foreignId('fase_ocupacion_id')->constrained('fases_ocupacion')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->timestamps();
            $table->unique(['cotizacion_id', 'fase_ocupacion_id']);
        });

        (new FaseOcupacionSeeder())->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('cotizacion_fases');
        Schema::dropIfExists('fases_ocupacion');
    }
};
