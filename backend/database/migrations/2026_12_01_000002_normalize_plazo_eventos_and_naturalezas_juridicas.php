<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Plazo de formalización en días hábiles por tipo de evento
        if (!Schema::hasColumn('eventos', 'plazo_formalizacion_dias')) {
            Schema::table('eventos', function (Blueprint $table) {
                $table->unsignedTinyInteger('plazo_formalizacion_dias')->default(3)->after('descripcion');
            });
        }

        DB::table('eventos')->where('descripcion', 'ILIKE', '%Feria%')->update(['plazo_formalizacion_dias' => 7]);
        DB::table('eventos')->where('descripcion', 'NOT ILIKE', '%Feria%')->update(['plazo_formalizacion_dias' => 3]);

        // 2. Tabla catálogo normalizada de Naturalezas Jurídicas y sus requisitos legales
        if (!Schema::hasTable('naturalezas_juridicas')) {
            Schema::create('naturalezas_juridicas', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 50)->unique();
                $table->string('nombre', 150)->unique();
                $table->string('inciso', 10)->nullable();
                $table->string('titulo_documento', 255);
                $table->json('requisitos');
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        // 3. Llave foránea en clientes hacia naturalezas_juridicas (manteniendo columna string por compatibilidad)
        if (!Schema::hasColumn('clientes', 'naturaleza_juridica_id')) {
            Schema::table('clientes', function (Blueprint $table) {
                $table->foreignId('naturaleza_juridica_id')
                    ->nullable()
                    ->after('naturaleza_juridica')
                    ->constrained('naturalezas_juridicas')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('clientes', 'naturaleza_juridica_id')) {
            Schema::table('clientes', function (Blueprint $table) {
                $table->dropConstrainedForeignId('naturaleza_juridica_id');
            });
        }
        Schema::dropIfExists('naturalezas_juridicas');
        if (Schema::hasColumn('eventos', 'plazo_formalizacion_dias')) {
            Schema::table('eventos', function (Blueprint $table) {
                $table->dropColumn('plazo_formalizacion_dias');
            });
        }
    }
};
