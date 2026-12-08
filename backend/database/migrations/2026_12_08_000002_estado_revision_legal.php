<?php

use Database\Seeders\AreaEstadoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Revisión legal: Comercial envía el expediente con el Informe de Inicio firmado y Asesoría Jurídica lo revisa y
 * sube el Contrato Administrativo de Arrendamiento (`cotizacion_documentos.codigo_tipo = CONTRATO_ARRENDAMIENTO`).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new AreaEstadoSeeder())->run();
    }

    public function down(): void
    {
        // Los expedientes en revisión vuelven a Informe de inicio antes de quitar el estado
        $id = fn(string $codigo) => DB::table('estados')->where('codigo', $codigo)->value('id');
        $revision = $id('REVISION_LEGAL');
        DB::table('cotizaciones')->where('estado_id', $revision)->update(['estado_id' => $id('INFORME_INICIO')]);
        DB::table('cotizacion_documentos')->where('estado_id', $revision)->delete();
        DB::table('cotizacion_estado_historial')->where('estado_id', $revision)->delete();
        DB::table('estados')->where('id', $revision)->delete();
    }
};
