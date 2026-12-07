<?php

use App\Models\PlantillaDocumento;
use Database\Seeders\PlantillaDocumentoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La plantilla del Acta de Reunión Operativa pasa a guardar todo su contenido fijo (formato oficial 6): márgenes
 * propios de su hoja, títulos de sección, rótulos, temas de la agenda, actividades y filas de firma. Los temas y
 * actividades se copian de sus catálogos actuales (acta_agenda_items, acta_actividades_tipo) para conservar
 * cualquier texto vigente. Solo agrega claves que faltan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $plantilla = PlantillaDocumento::where('codigo', 'ACTA_REUNION_OPERATIVA')->first();
        if (!$plantilla) {
            return;
        }

        $estructura = PlantillaDocumentoSeeder::ESTRUCTURA_ACTA;

        if (Schema::hasTable('acta_agenda_items')) {
            $temas = DB::table('acta_agenda_items')->where('activo', true)->orderBy('orden')->get();
            if ($temas->isNotEmpty()) {
                // El texto del tema 13 lleva en negrita "(se remitirá de forma digital)", como el formato oficial
                $negritas = collect($estructura['temas_agenda'])->pluck('texto', 'codigo');
                $estructura['temas_agenda'] = $temas->map(fn ($t) => [
                    'codigo' => $t->codigo,
                    'texto' => str_contains($negritas[$t->codigo] ?? '', '**') ? $negritas[$t->codigo] : $t->detalle,
                    'requiere_dato' => (bool) $t->requiere_detalle_extra,
                ])->values()->all();
            }
        }
        if (Schema::hasTable('acta_actividades_tipo')) {
            $actividades = DB::table('acta_actividades_tipo')->where('activo', true)->orderBy('orden')->get();
            if ($actividades->isNotEmpty()) {
                $estructura['actividades_condiciones'] = $actividades
                    ->map(fn ($a) => ['codigo' => $a->codigo, 'nombre' => $a->nombre])->values()->all();
            }
        }

        $plantilla->contenido_estatico = ($plantilla->contenido_estatico ?? []) + $estructura;
        $plantilla->save();
    }

    public function down(): void
    {
        // Sin reversa: solo completa el contenido fijo del acta.
    }
};
