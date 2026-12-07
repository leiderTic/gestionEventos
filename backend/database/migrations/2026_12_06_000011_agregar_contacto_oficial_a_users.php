<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contacto oficial de coordinación: el usuario cuyo teléfono y correo citan todas las notas e informes
 * ("canales oficiales"). No se deduce del cargo porque varios usuarios comparten el mismo cargo.
 * Solo un usuario puede estar marcado (índice único parcial).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('contacto_oficial')->default(false)->after('telefono');
        });
        DB::statement('CREATE UNIQUE INDEX users_contacto_oficial_unico ON users (contacto_oficial) WHERE contacto_oficial');

        // Contacto vigente (mismo dato que UserSeeder): la persona cuyos canales ya imprimían las notas
        DB::table('users')->where('username', 'heidy.burgoa')->update(['contacto_oficial' => true]);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_contacto_oficial_unico');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('contacto_oficial');
        });
    }
};
