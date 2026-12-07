<?php

use Database\Seeders\TipoDocumentoUafSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Documentos financieros que carga UAF como catálogo (reemplaza la columna de texto tipo_documento).
 * Devolver el expediente a Comercial exige los tipos marcados como obligatorios.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_documento_uaf', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 120);
            $table->string('nombre_corto', 40);
            $table->string('descripcion', 255)->nullable();
            $table->boolean('obligatorio')->default(true);
            $table->unsignedSmallInteger('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        (new TipoDocumentoUafSeeder())->run();

        Schema::table('documentos_uaf_cotizacion', function (Blueprint $table) {
            $table->foreignId('tipo_documento_uaf_id')->nullable()->after('cotizacion_id')->constrained('tipos_documento_uaf')->restrictOnDelete();
        });
        DB::statement('UPDATE documentos_uaf_cotizacion d SET tipo_documento_uaf_id = t.id FROM tipos_documento_uaf t WHERE t.codigo = d.tipo_documento');
        DB::statement('ALTER TABLE documentos_uaf_cotizacion ALTER COLUMN tipo_documento_uaf_id SET NOT NULL');

        Schema::table('documentos_uaf_cotizacion', function (Blueprint $table) {
            $table->dropUnique('uq_doc_uaf_cotizacion_tipo');
            $table->dropIndex(['tipo_documento']);
            $table->dropColumn('tipo_documento');
            $table->unique(['cotizacion_id', 'tipo_documento_uaf_id'], 'uq_doc_uaf_cotizacion_tipo');
        });
    }

    public function down(): void
    {
        Schema::table('documentos_uaf_cotizacion', function (Blueprint $table) {
            $table->dropUnique('uq_doc_uaf_cotizacion_tipo');
            $table->string('tipo_documento', 30)->nullable()->index()->after('cotizacion_id');
        });
        DB::statement('UPDATE documentos_uaf_cotizacion d SET tipo_documento = t.codigo FROM tipos_documento_uaf t WHERE t.id = d.tipo_documento_uaf_id');
        DB::statement('ALTER TABLE documentos_uaf_cotizacion ALTER COLUMN tipo_documento SET NOT NULL');

        Schema::table('documentos_uaf_cotizacion', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tipo_documento_uaf_id');
            $table->unique(['cotizacion_id', 'tipo_documento'], 'uq_doc_uaf_cotizacion_tipo');
        });
        Schema::dropIfExists('tipos_documento_uaf');
    }
};
