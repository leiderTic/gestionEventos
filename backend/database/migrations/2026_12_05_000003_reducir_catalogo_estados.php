<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El catálogo `estados` conserva solo los estados con los que el sistema trabaja hoy
 * (Cotización, Verificación UAF y Reunión operativa). Los siguientes se agregan al implementarse.
 */
return new class extends Migration
{
    private const VIGENTES = ['COTIZACION', 'VERIFICACION_UAF', 'REUNION_OPERATIVA'];

    public function up(): void
    {
        $sobrantes = DB::table('estados')->whereNotIn('codigo', self::VIGENTES)->pluck('id');

        if (DB::table('cotizaciones')->whereIn('estado_id', $sobrantes)->exists()
            || DB::table('cotizacion_estado_historial')->whereIn('estado_id', $sobrantes)->exists()) {
            throw new RuntimeException('Hay expedientes en estados que se eliminarían; muévalos antes de migrar.');
        }

        DB::table('estados')->whereIn('id', $sobrantes)->delete();
    }

    public function down(): void
    {
        // Los estados eliminados se restauran desde la migración que los creó (versión anterior del seeder).
    }
};
