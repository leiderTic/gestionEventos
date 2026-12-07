<?php

use App\Models\Cotizacion;
use App\Models\Estado;
use Database\Seeders\AreaEstadoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Segunda vuelta de cobro: tras firmar el Acta el expediente queda "En espera" (Comercial completa saldo y garantía
 * y emite una nueva Nota de Emisión de Factura), pasa a "Liquidación" (UAF valida y carga otro C31 y Factura) y
 * vuelve a Comercial en "Informe de inicio".
 *
 * - `cotizacion_documentos.estado_id` y `documentos_uaf_cotizacion.estado_id`: etapa en que se registró el documento
 *   (un mismo tipo puede repetirse en otra etapa, p. ej. la Emisión de Factura).
 * - `pagos.etapa_id`: etapa en que se registró el depósito (decide qué revisión de UAF lo valida).
 * - `pagos.emision_factura_id`: nota de Emisión de Factura que lo remitió (nunca se factura dos veces).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new AreaEstadoSeeder())->run();

        $id = fn(string $codigo) => DB::table('estados')->where('codigo', $codigo)->value('id');

        Schema::table('cotizacion_documentos', function (Blueprint $table) {
            $table->foreignId('estado_id')->nullable()->after('codigo_tipo')->constrained('estados');
        });
        DB::table('cotizacion_documentos')->where('codigo_tipo', 'ACTA_REUNION_OPERATIVA')->update(['estado_id' => $id('REUNION_OPERATIVA')]);
        DB::table('cotizacion_documentos')->whereNull('estado_id')->update(['estado_id' => $id('COTIZACION')]);
        Schema::table('cotizacion_documentos', function (Blueprint $table) {
            $table->unique(['cotizacion_id', 'codigo_tipo', 'estado_id'], 'uq_cotizacion_documento_tipo_etapa');
        });

        Schema::table('documentos_uaf_cotizacion', function (Blueprint $table) {
            $table->foreignId('estado_id')->nullable()->after('tipo_documento_uaf_id')->constrained('estados');
        });
        DB::table('documentos_uaf_cotizacion')->update(['estado_id' => $id('VERIFICACION_UAF')]);
        Schema::table('documentos_uaf_cotizacion', function (Blueprint $table) {
            $table->dropUnique('uq_doc_uaf_cotizacion_tipo');
            $table->unique(['cotizacion_id', 'tipo_documento_uaf_id', 'estado_id'], 'uq_doc_uaf_cotizacion_tipo_etapa');
        });

        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('etapa_id')->nullable()->after('tipo_pago_id')->constrained('estados');
            $table->foreignId('emision_factura_id')->nullable()->after('etapa_id')->constrained('cotizacion_documentos')->nullOnDelete();
        });
        // Todos los depósitos actuales se registraron en Cotización y los remitió la única nota de factura de su cotización
        DB::table('pagos')->update(['etapa_id' => $id('COTIZACION')]);
        DB::statement("
            UPDATE pagos p SET emision_factura_id = d.id
            FROM cotizacion_documentos d
            WHERE d.cotizacion_id = p.cotizacion_id AND d.codigo_tipo = 'EMISION_FACTURA' AND p.created_at <= d.updated_at
        ");

        // Expedientes con el Acta ya firmada siguen la regla nueva: pasan a En espera (queda en su historial)
        $conActaFirmada = DB::table('cotizacion_documentos')->where('codigo_tipo', 'ACTA_REUNION_OPERATIVA')->whereNotNull('pdf_firmado_path')->pluck('cotizacion_id');
        Cotizacion::whereIn('id', $conActaFirmada)->where('estado_id', $id('REUNION_OPERATIVA'))->get()
            ->each(fn(Cotizacion $c) => $c->cambiarEstado(Estado::EN_ESPERA, null, 'Acta de Reunión Operativa firmada'));

        foreach (['cotizacion_documentos', 'documentos_uaf_cotizacion', 'pagos'] as $tabla) {
            $columna = $tabla === 'pagos' ? 'etapa_id' : 'estado_id';
            DB::statement("ALTER TABLE {$tabla} ALTER COLUMN {$columna} SET NOT NULL");
        }
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('emision_factura_id');
            $table->dropConstrainedForeignId('etapa_id');
        });
        Schema::table('documentos_uaf_cotizacion', function (Blueprint $table) {
            $table->dropUnique('uq_doc_uaf_cotizacion_tipo_etapa');
            $table->unique(['cotizacion_id', 'tipo_documento_uaf_id'], 'uq_doc_uaf_cotizacion_tipo');
            $table->dropConstrainedForeignId('estado_id');
        });
        Schema::table('cotizacion_documentos', function (Blueprint $table) {
            $table->dropUnique('uq_cotizacion_documento_tipo_etapa');
            $table->dropConstrainedForeignId('estado_id');
        });
        // Los expedientes que avanzaron vuelven al estado Acta antes de quitar los estados nuevos
        $acta = DB::table('estados')->where('codigo', 'REUNION_OPERATIVA')->value('id');
        $nuevos = DB::table('estados')->whereIn('codigo', ['EN_ESPERA', 'LIQUIDACION', 'INFORME_INICIO'])->pluck('id');
        DB::table('cotizaciones')->whereIn('estado_id', $nuevos)->update(['estado_id' => $acta]);
        DB::table('cotizacion_estado_historial')->whereIn('estado_id', $nuevos)->delete();
        DB::table('estados')->whereIn('id', $nuevos)->delete();
    }
};
