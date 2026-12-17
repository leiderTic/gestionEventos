<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Las fases se pueden dejar vacías al cotizar: `obligatoria` pasa a significar "exigida al generar el Acta".
 * Premontaje y Postmontaje dejan de ser obligatorias; Montaje y Desmontaje se mantienen.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('fases_ocupacion')->whereIn('codigo', ['PREMONTAJE', 'POSTMONTAJE'])->update(['obligatoria' => false]);
    }

    public function down(): void
    {
        DB::table('fases_ocupacion')->whereIn('codigo', ['PREMONTAJE', 'POSTMONTAJE'])->update(['obligatoria' => true]);
    }
};
