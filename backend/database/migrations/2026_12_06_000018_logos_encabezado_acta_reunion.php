<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Encabezado del Acta de Reunión Operativa con tres logos seguidos: Ministerio (principal), UCPP y Campo Ferial.
 * El "segundo logo" (doble_logo + logo_secundario_url) pasa a la lista ordenada logos_adicionales.
 * Solo toca la plantilla del Acta; las actas ya guardadas conservan su html_canvas congelado.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE plantillas_documentos
            SET contenido_estatico = (
                (contenido_estatico::jsonb - 'doble_logo' - 'logo_secundario_url')
                || jsonb_build_object(
                    'logo_url', '/image/plantilla/logo-ministerio.png',
                    'logos_adicionales', jsonb_build_array('/image/plantilla/logo-ucpp-nuevo.png', '/image/plantilla/logo-cfchm-nuevo.png')
                )
            )::json
            WHERE contenido_estatico::jsonb->>'tipo_estructura' = 'acta_reunion_operativa'
        SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            UPDATE plantillas_documentos
            SET contenido_estatico = (
                (contenido_estatico::jsonb - 'logos_adicionales')
                || jsonb_build_object(
                    'logo_url', '/image/plantilla/logo-ucpp-oficial.png',
                    'logo_secundario_url', '/image/plantilla/logo-cfchm-nuevo.png',
                    'doble_logo', true
                )
            )::json
            WHERE contenido_estatico::jsonb->>'tipo_estructura' = 'acta_reunion_operativa'
        SQL);
    }
};
