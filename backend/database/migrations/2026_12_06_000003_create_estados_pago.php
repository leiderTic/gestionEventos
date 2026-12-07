<?php

use Database\Seeders\EstadoPagoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Estados del pago como catálogo (reemplaza la columna de texto pagos.estado y su CHECK).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estados_pago', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 60);
            $table->unsignedSmallInteger('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        (new EstadoPagoSeeder())->run();

        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('estado_id')->nullable()->after('banco_id')->constrained('estados_pago')->restrictOnDelete();
        });

        DB::statement('UPDATE pagos p SET estado_id = e.id FROM estados_pago e WHERE e.codigo = UPPER(p.estado)');
        DB::statement('ALTER TABLE pagos ALTER COLUMN estado_id SET NOT NULL');

        Schema::table('pagos', fn (Blueprint $table) => $table->dropColumn('estado'));
    }

    public function down(): void
    {
        Schema::table('pagos', fn (Blueprint $table) => $table->string('estado')->default('pendiente')->after('banco_id'));
        DB::statement('UPDATE pagos p SET estado = LOWER(e.codigo) FROM estados_pago e WHERE e.id = p.estado_id');
        DB::statement("ALTER TABLE pagos ADD CONSTRAINT pagos_estado_check CHECK (estado IN ('pendiente', 'verificado', 'rechazado'))");

        Schema::table('pagos', fn (Blueprint $table) => $table->dropConstrainedForeignId('estado_id'));
        Schema::dropIfExists('estados_pago');
    }
};
