<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Acta de Reunión Operativa:
 *  - La fecha de cada condición pasa de texto libre a fechas reales: `fecha_desde` y `fecha_hasta` (una actividad,
 *    como el desarrollo del evento, puede abarcar varios días). La tabla no tenía datos.
 *  - Cada asistente apunta al registro que firma: `cliente_id` (contacto de la institución, grupo ORGANIZADOR) o
 *    `user_id` (personal del Campo Ferial, grupo CFCM). Nombre, cargo y teléfono se siguen guardando como copia congelada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acta_condiciones', function (Blueprint $table) {
            $table->dropColumn('fecha');
        });
        Schema::table('acta_condiciones', function (Blueprint $table) {
            $table->date('fecha_desde')->nullable()->after('actividad_nombre');
            $table->date('fecha_hasta')->nullable()->after('fecha_desde');
        });

        Schema::table('acta_asistentes', function (Blueprint $table) {
            $table->foreignId('cliente_id')->nullable()->after('precargado')->constrained('clientes')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->after('cliente_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('acta_asistentes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('cliente_id');
        });
        Schema::table('acta_condiciones', function (Blueprint $table) {
            $table->dropColumn(['fecha_desde', 'fecha_hasta']);
        });
        Schema::table('acta_condiciones', function (Blueprint $table) {
            $table->string('fecha', 60)->nullable()->after('actividad_nombre');
        });
    }
};
