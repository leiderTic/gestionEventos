<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Naturaleza jurídica con una sola fuente de verdad:
 *  - clientes solo guarda el FK naturaleza_juridica_id (se elimina el texto duplicado).
 *  - los requisitos viven solo en requisitos_legales_naturaleza (se elimina el JSON duplicado).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', fn (Blueprint $table) => $table->dropColumn('naturaleza_juridica'));
        Schema::table('naturalezas_juridicas', fn (Blueprint $table) => $table->dropColumn('requisitos'));
    }

    public function down(): void
    {
        Schema::table('clientes', fn (Blueprint $table) => $table->string('naturaleza_juridica', 100)->nullable()->after('direccion'));
        Schema::table('naturalezas_juridicas', fn (Blueprint $table) => $table->json('requisitos')->nullable()->after('titulo_documento'));

        DB::statement('UPDATE clientes c SET naturaleza_juridica = n.nombre FROM naturalezas_juridicas n WHERE n.id = c.naturaleza_juridica_id');
        DB::statement("UPDATE naturalezas_juridicas n SET requisitos = COALESCE((
            SELECT json_agg(r.descripcion ORDER BY r.orden) FROM requisitos_legales_naturaleza r WHERE r.naturaleza_juridica_id = n.id
        ), '[]'::json)");
    }
};
