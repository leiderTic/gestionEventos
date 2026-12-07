<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El estado al que UAF devuelve el expediente (código REUNION_OPERATIVA, llave estable de las reglas) se llama "Acta".
 * Las pantallas leen el nombre desde `estados`; el código no cambia.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('estados')->where('codigo', 'REUNION_OPERATIVA')->update(['nombre' => 'Acta', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('estados')->where('codigo', 'REUNION_OPERATIVA')->update(['nombre' => 'Preparación del evento', 'updated_at' => now()]);
    }
};
