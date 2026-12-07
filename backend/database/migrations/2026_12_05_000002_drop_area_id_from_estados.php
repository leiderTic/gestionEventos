<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Los estados solo se relacionan con las cotizaciones: qué área actúa en cada estado
 * es una regla de negocio del código, no un dato del estado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estados', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });
    }

    public function down(): void
    {
        Schema::table('estados', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->after('descripcion')->constrained('areas')->nullOnDelete();
        });
    }
};
