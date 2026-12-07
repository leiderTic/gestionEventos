<?php

use Database\Seeders\TipoPagoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Titular de la cuenta institucional (se imprime en la Nota de Emisión de Factura). */
return new class extends Migration
{
    public function up(): void
    {
        // En una base nueva la crea la 000005 (su seeder ya la usa)
        if (!Schema::hasColumn('cuentas_bancarias', 'titular')) {
            Schema::table('cuentas_bancarias', function (Blueprint $table) {
                $table->string('titular', 150)->nullable()->after('nombre');
            });
        }

        (new TipoPagoSeeder())->run();
    }

    public function down(): void
    {
        Schema::table('cuentas_bancarias', function (Blueprint $table) {
            $table->dropColumn('titular');
        });
    }
};
