<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El comprobante que carga UAF es el C21 (se registró como C31 por error). Solo cambia el texto del catálogo:
 * los documentos ya cargados apuntan a la fila por id y conservan su archivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->renombrar('C31', 'C21');
    }

    public function down(): void
    {
        $this->renombrar('C21', 'C31');
    }

    private function renombrar(string $de, string $a): void
    {
        DB::table('tipos_documento_uaf')->where('codigo', $de)->update([
            'codigo' => $a,
            'nombre' => DB::raw("replace(nombre, '{$de}', '{$a}')"),
            'nombre_corto' => DB::raw("replace(nombre_corto, '{$de}', '{$a}')"),
        ]);

        DB::table('estados')->where('descripcion', 'like', "%{$de}%")
            ->update(['descripcion' => DB::raw("replace(descripcion, '{$de}', '{$a}')")]);
    }
};
