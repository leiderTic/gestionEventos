<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Quién registró el pago se guarda como username (inmutable, legible en auditoría) junto al FK user_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', fn (Blueprint $table) => $table->renameColumn('usuario_nombre', 'username'));

        DB::statement('UPDATE pagos p SET username = u.username FROM users u WHERE u.id = p.user_id');
    }

    public function down(): void
    {
        Schema::table('pagos', fn (Blueprint $table) => $table->renameColumn('username', 'usuario_nombre'));

        DB::statement('UPDATE pagos p SET usuario_nombre = u.name FROM users u WHERE u.id = p.user_id');
    }
};
