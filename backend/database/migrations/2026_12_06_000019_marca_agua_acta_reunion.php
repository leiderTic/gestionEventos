<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El Acta de Reunión Operativa lleva la marca de agua institucional como las demás plantillas (opacidad 25 %).
 * Solo toca la plantilla; las actas ya guardadas conservan su html_canvas congelado.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE plantillas_documentos
            SET contenido_estatico = (contenido_estatico::jsonb || jsonb_build_object(
                'mostrar_fondo_agua', true,
                'fondo_agua_url', '/image/plantilla/fondo-agua.png',
                'fondo_agua_opacidad', 25
            ))::json
            WHERE contenido_estatico::jsonb->>'tipo_estructura' = 'acta_reunion_operativa'
        SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            UPDATE plantillas_documentos
            SET contenido_estatico = ((contenido_estatico::jsonb - 'fondo_agua_opacidad') || jsonb_build_object('mostrar_fondo_agua', false))::json
            WHERE contenido_estatico::jsonb->>'tipo_estructura' = 'acta_reunion_operativa'
        SQL);
    }
};
