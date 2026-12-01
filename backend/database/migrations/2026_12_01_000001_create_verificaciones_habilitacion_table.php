<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verificaciones_habilitacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cotizacion_id')->unique()->constrained('cotizaciones')->cascadeOnDelete();
            $table->foreignId('plantilla_id')->nullable()->constrained('plantillas_documentos')->nullOnDelete();
            $table->foreignId('cotizacion_documento_id')->nullable()->constrained('cotizacion_documentos')->nullOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();

            $table->date('fecha_solicitud')->nullable();
            $table->string('representante', 255)->nullable();
            $table->string('nit_ci', 100)->nullable();
            $table->string('telefono_contacto', 100)->nullable();

            $table->json('criterios_respuestas');
            $table->string('resultado', 30)->index(); // HABILITADO | INHABILITADO | OBSERVADO
            $table->text('justificacion')->nullable();
            $table->boolean('bloqueado')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verificaciones_habilitacion');
    }
};
