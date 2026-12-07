<?php

use Database\Seeders\TipoPagoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pagos normalizados (skill diseno-bd-idioms-cfchm):
 *  - cuentas_bancarias y tipos_pago (catálogos con porcentajes, plazos y cuenta) reemplazan a `porcentajes` y al texto `tipo_pago`.
 *  - pagos pasa a ser detalle de la cotización (cotizacion_id directo, sin la pivote cotizacion_pago),
 *    con quién lo registró (user_id + usuario_nombre) y el orden de cuotas parciales (nro_cuota).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas_bancarias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banco_id')->constrained('bancos')->restrictOnDelete();
            $table->string('numero', 30)->unique();
            $table->string('nombre', 100);
            // Nace aquí porque el TipoPagoSeeder (que corre más abajo) ya lo llena; la 000006 lo agrega solo en las
            // bases que ejecutaron esta migración antes de que existiera la columna
            $table->string('titular', 150)->nullable();
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('tipos_pago', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 100);
            $table->decimal('porcentaje_requerido', 5, 2);
            $table->decimal('porcentaje_minimo_inicial', 5, 2)->nullable();
            $table->boolean('cubre_precio')->default(true);
            $table->boolean('permite_parcial')->default(false);
            $table->unsignedSmallInteger('dias_limite_antes_evento')->nullable();
            $table->foreignId('cuenta_bancaria_id')->nullable()->constrained('cuentas_bancarias')->nullOnDelete();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();
        });

        (new TipoPagoSeeder())->run();

        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('cotizacion_id')->nullable()->after('id')->constrained('cotizaciones')->cascadeOnDelete();
            $table->foreignId('tipo_pago_id')->nullable()->after('cotizacion_id')->constrained('tipos_pago')->restrictOnDelete();
            $table->unsignedSmallInteger('nro_cuota')->nullable()->after('tipo_pago_id');
            $table->foreignId('user_id')->nullable()->after('estado')->constrained('users')->restrictOnDelete();
            $table->string('usuario_nombre')->nullable()->after('user_id');
        });

        // Backfill desde la pivote y el texto tipo_pago; el registrador histórico es el ejecutivo de la cotización
        DB::statement("
            UPDATE pagos p SET
                cotizacion_id = cp.cotizacion_id,
                tipo_pago_id = (SELECT id FROM tipos_pago WHERE codigo = CASE WHEN p.tipo_pago = 'GARANTIA' THEN 'GARANTIA' ELSE 'ARRENDAMIENTO' END),
                user_id = c.user_id,
                usuario_nombre = u.name
            FROM cotizacion_pago cp
            JOIN cotizaciones c ON c.id = cp.cotizacion_id
            LEFT JOIN users u ON u.id = c.user_id
            WHERE cp.pago_id = p.id
        ");
        DB::statement("
            UPDATE pagos p SET nro_cuota = o.n FROM (
                SELECT id, ROW_NUMBER() OVER (PARTITION BY cotizacion_id, tipo_pago_id ORDER BY created_at, id) AS n FROM pagos
            ) o WHERE o.id = p.id
        ");

        Schema::table('pagos', function (Blueprint $table) {
            $table->unsignedBigInteger('cotizacion_id')->nullable(false)->change();
            $table->unsignedBigInteger('tipo_pago_id')->nullable(false)->change();
            $table->unsignedSmallInteger('nro_cuota')->nullable(false)->change();
            $table->unique(['cotizacion_id', 'tipo_pago_id', 'nro_cuota']);
            $table->dropIndex(['tipo_pago']);
            $table->dropColumn('tipo_pago');
        });

        Schema::dropIfExists('cotizacion_pago');
        Schema::dropIfExists('porcentajes');
    }

    public function down(): void
    {
        Schema::create('porcentajes', function (Blueprint $table) {
            $table->id();
            $table->string('descripcion');
            $table->integer('porcentaje');
            $table->timestamps();
        });

        Schema::create('cotizacion_pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cotizacion_id')->constrained('cotizaciones')->cascadeOnDelete();
            $table->foreignId('pago_id')->constrained('pagos')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::table('pagos', function (Blueprint $table) {
            $table->string('tipo_pago', 30)->default('ANTICIPO')->index();
        });

        DB::statement("INSERT INTO cotizacion_pago (cotizacion_id, pago_id, created_at, updated_at) SELECT cotizacion_id, id, created_at, updated_at FROM pagos");
        DB::statement("
            UPDATE pagos p SET tipo_pago = CASE
                WHEN t.codigo = 'GARANTIA' THEN 'GARANTIA'
                WHEN p.nro_cuota = 1 THEN 'ANTICIPO'
                ELSE 'SALDO' END
            FROM tipos_pago t WHERE t.id = p.tipo_pago_id
        ");

        Schema::table('pagos', function (Blueprint $table) {
            $table->dropUnique(['cotizacion_id', 'tipo_pago_id', 'nro_cuota']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['usuario_nombre', 'nro_cuota']);
            $table->dropConstrainedForeignId('tipo_pago_id');
            $table->dropConstrainedForeignId('cotizacion_id');
        });

        Schema::dropIfExists('tipos_pago');
        Schema::dropIfExists('cuentas_bancarias');
    }
};
