<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tipo_crms') && !Schema::hasTable('tipo_interacciones_comerciales')) {
            Schema::rename('tipo_crms', 'tipo_interacciones_comerciales');
        }

        if (Schema::hasTable('crms') && !Schema::hasTable('bitacoras_comerciales')) {
            Schema::rename('crms', 'bitacoras_comerciales');
        }

        Schema::table('bitacoras_comerciales', function (Blueprint $table) {
            if (Schema::hasColumn('bitacoras_comerciales', 'tipo_crm_id')) {
                $table->renameColumn('tipo_crm_id', 'tipo_interaccion_id');
            }
            if (Schema::hasColumn('bitacoras_comerciales', 'resultado')) {
                $table->dropColumn('resultado');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bitacoras_comerciales', function (Blueprint $table) {
            if (!Schema::hasColumn('bitacoras_comerciales', 'resultado')) {
                $table->string('resultado')->nullable()->after('descripcion');
            }
            if (Schema::hasColumn('bitacoras_comerciales', 'tipo_interaccion_id')) {
                $table->renameColumn('tipo_interaccion_id', 'tipo_crm_id');
            }
        });

        if (Schema::hasTable('bitacoras_comerciales') && !Schema::hasTable('crms')) {
            Schema::rename('bitacoras_comerciales', 'crms');
        }

        if (Schema::hasTable('tipo_interacciones_comerciales') && !Schema::hasTable('tipo_crms')) {
            Schema::rename('tipo_interacciones_comerciales', 'tipo_crms');
        }
    }
};
