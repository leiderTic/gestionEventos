<?php

use Database\Seeders\TarifarioSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tipos de evento para los que se ofrece cada espacio (espacio_evento) y tarifario oficial 2027.
 * Primero toma como disponible cada combinación que ya tiene tarifa con precio (así ningún espacio fuera del
 * tarifario queda bloqueado); luego el tarifario fija superficie, disponibilidad y precios de sus espacios.
 * Las cotizaciones existentes no cambian: guardan su precio en cotizacion_tarifa.precio_aplicado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('espacio_evento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained('espacios')->cascadeOnDelete();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->boolean('requiere_evaluacion')->default(false);
            $table->timestamps();
            $table->unique(['espacio_id', 'evento_id']);
        });

        DB::statement("
            INSERT INTO espacio_evento (espacio_id, evento_id, requiere_evaluacion, created_at, updated_at)
            SELECT DISTINCT espacio_id, evento_id, false, now(), now()
            FROM tarifas WHERE deleted_at IS NULL AND precio_dia > 0
        ");

        TarifarioSeeder::aplicar();
    }

    // Los precios anteriores no se restauran (usar el respaldo de la base)
    public function down(): void
    {
        Schema::dropIfExists('espacio_evento');
    }
};
