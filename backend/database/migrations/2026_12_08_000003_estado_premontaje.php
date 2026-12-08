<?php

use Database\Seeders\AreaEstadoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Premontaje: Asesoría Jurídica devuelve el expediente a Comercial con el Contrato Administrativo de Arrendamiento
 * cargado (queda bloqueado).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new AreaEstadoSeeder())->run();
    }

    public function down(): void
    {
        // Los expedientes en Premontaje vuelven a Revisión legal (su contrato vuelve a ser editable) antes de quitar el estado
        $id = fn(string $codigo) => DB::table('estados')->where('codigo', $codigo)->value('id');
        $premontaje = $id('PREMONTAJE');
        $revision = $id('REVISION_LEGAL');
        $cotizaciones = DB::table('cotizaciones')->where('estado_id', $premontaje)->pluck('id');
        DB::table('cotizaciones')->whereIn('id', $cotizaciones)->update(['estado_id' => $revision]);
        DB::table('cotizacion_documentos')->whereIn('cotizacion_id', $cotizaciones)
            ->where('codigo_tipo', 'CONTRATO_ARRENDAMIENTO')->update(['bloqueado' => false]);
        DB::table('cotizacion_estado_historial')->where('estado_id', $premontaje)->delete();
        DB::table('cotizacion_estado_historial')->whereIn('cotizacion_id', $cotizaciones)->where('estado_id', $revision)->update(['fecha_fin' => null]);
        DB::table('estados')->where('id', $premontaje)->delete();
    }
};
