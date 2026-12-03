<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pagos', 'tipo_pago')) {
            Schema::table('pagos', function (Blueprint $table) {
                $table->string('tipo_pago', 30)->default('ANTICIPO')->after('estado')->index();
            });
        }

        if (!Schema::hasTable('documentos_legales_cotizacion')) {
            Schema::create('documentos_legales_cotizacion', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cotizacion_id')->constrained('cotizaciones')->cascadeOnDelete();
                $table->foreignId('naturaleza_juridica_id')->nullable()->constrained('naturalezas_juridicas')->nullOnDelete();
                $table->string('requisito_nombre', 500);
                $table->string('archivo_path');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_legales_cotizacion');
        if (Schema::hasColumn('pagos', 'tipo_pago')) {
            Schema::table('pagos', function (Blueprint $table) {
                $table->dropColumn('tipo_pago');
            });
        }
    }
};