<?php

use Database\Seeders\CargoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Firmantes como datos: catálogo `cargos`, cargo y teléfono del usuario, y el jefe de la reserva
 * como FK + nombre congelado (antes texto con un nombre por defecto en la columna).
 * Los datos de personas dejan de guardarse en las plantillas: se resuelven desde los usuarios al emitir.
 */
return new class extends Migration
{
    private const CLAVES_PERSONAS = [
        'telefono', 'correo_electronico', 'moscas', 'cite', 'hoja_ruta',
        'destinatario_nombre', 'destinatario_cargo_institucion', 'via_personas', 'remitente_nombre', 'remitente_cargo',
    ];

    public function up(): void
    {
        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 60)->unique();
            $table->string('nombre', 150);
            $table->unsignedSmallInteger('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
        (new CargoSeeder())->run();

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('cargo_id')->nullable()->after('area_id')->constrained('cargos')->nullOnDelete();
            $table->string('telefono', 30)->nullable()->after('email');
        });

        Schema::table('reservas', function (Blueprint $table) {
            $table->renameColumn('jefe_ucfchm', 'jefe_nombre');
        });
        Schema::table('reservas', function (Blueprint $table) {
            $table->foreignId('jefe_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
        });
        DB::statement('ALTER TABLE reservas ALTER COLUMN jefe_nombre DROP DEFAULT, ALTER COLUMN jefe_nombre DROP NOT NULL');

        $quitar = implode(' - ', array_map(fn($k) => "'{$k}'", self::CLAVES_PERSONAS));
        DB::statement("UPDATE plantillas_documentos SET parametros_default = (parametros_default::jsonb - {$quitar})::json
            WHERE codigo IN ('RESPUESTA_ARRENDAMIENTO', 'RESPUESTA_SERVICIOS_ADICIONALES', 'EMISION_FACTURA')");
    }

    public function down(): void
    {
        // Los datos de personas retirados de las plantillas no se restauran (ahora viven en users / cargos).
        Schema::table('reservas', fn (Blueprint $table) => $table->dropConstrainedForeignId('jefe_user_id'));
        Schema::table('reservas', fn (Blueprint $table) => $table->renameColumn('jefe_nombre', 'jefe_ucfchm'));

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cargo_id');
            $table->dropColumn('telefono');
        });
        Schema::dropIfExists('cargos');
    }
};
