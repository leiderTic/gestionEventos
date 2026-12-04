<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos_uaf_cotizacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cotizacion_id')->constrained('cotizaciones')->cascadeOnDelete();
            $table->string('tipo_documento', 30)->index(); // C31 | FACTURA
            $table->string('numero_documento', 80)->nullable();
            $table->string('archivo_path', 255);
            $table->string('nombre_archivo_original', 255)->nullable();
            $table->string('estado', 30)->default('CARGADO')->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['cotizacion_id', 'tipo_documento'], 'uq_doc_uaf_cotizacion_tipo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_uaf_cotizacion');
    }
};
