<?php

namespace Database\Seeders;

use App\Models\ElementoLogistica;
use Illuminate\Database\Seeder;

/**
 * Elementos que el Área Logística entrega en cada evento (Logística interna del evento: "REALIZAR LA ENTREGA DE
 * {cantidad} {nombre}"). Idempotente; también lo invoca su migración.
 */
class ElementoLogisticaSeeder extends Seeder
{
    public function run(): void
    {
        $elementos = [
            ['codigo' => 'BASURERO_PLOMO', 'nombre' => 'BASUREROS PLOMOS', 'orden' => 1],
            ['codigo' => 'BASURERO_CONTENEDOR', 'nombre' => 'BASURERO(S) CONTENEDOR(ES)', 'orden' => 2],
            ['codigo' => 'EXTINTOR', 'nombre' => 'EXTINTORES', 'orden' => 3],
        ];

        foreach ($elementos as $elemento) {
            ElementoLogistica::updateOrCreate(['codigo' => $elemento['codigo']], $elemento + ['activo' => true]);
        }
    }
}
