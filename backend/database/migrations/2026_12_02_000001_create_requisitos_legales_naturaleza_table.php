<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('requisitos_legales_naturaleza')) {
            Schema::create('requisitos_legales_naturaleza', function (Blueprint $table) {
                $table->id();
                $table->foreignId('naturaleza_juridica_id')->constrained('naturalezas_juridicas')->cascadeOnDelete();
                $table->string('codigo', 60)->unique();
                $table->string('nombre', 200);
                $table->text('descripcion');
                $table->boolean('obligatorio')->default(true);
                $table->unsignedSmallInteger('orden')->default(1);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('documentos_legales_cotizacion', function (Blueprint $table) {
            if (!Schema::hasColumn('documentos_legales_cotizacion', 'requisito_legal_id')) {
                $table->foreignId('requisito_legal_id')
                    ->nullable()
                    ->after('naturaleza_juridica_id')
                    ->constrained('requisitos_legales_naturaleza')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('documentos_legales_cotizacion', 'nombre_archivo_original')) {
                $table->string('nombre_archivo_original', 255)->nullable()->after('archivo_path');
            }
            if (!Schema::hasColumn('documentos_legales_cotizacion', 'estado')) {
                $table->string('estado', 30)->default('CARGADO')->after('nombre_archivo_original')->index();
            }
            if (!Schema::hasColumn('documentos_legales_cotizacion', 'observaciones')) {
                $table->text('observaciones')->nullable()->after('estado');
            }
        });
    }

    public function down(): void
    {
        Schema::table('documentos_legales_cotizacion', function (Blueprint $table) {
            foreach (['observaciones', 'estado', 'nombre_archivo_original'] as $col) {
                if (Schema::hasColumn('documentos_legales_cotizacion', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (Schema::hasColumn('documentos_legales_cotizacion', 'requisito_legal_id')) {
                $table->dropConstrainedForeignId('requisito_legal_id');
            }
        });

        Schema::dropIfExists('requisitos_legales_naturaleza');
    }
};