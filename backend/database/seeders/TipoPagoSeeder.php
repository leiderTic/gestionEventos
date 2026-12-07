<?php

namespace Database\Seeders;

use App\Models\Banco;
use App\Models\CuentaBancaria;
use App\Models\TipoPago;
use Illuminate\Database\Seeder;

/**
 * Cuentas bancarias institucionales y tipos de pago del reglamento CFCHM (Art. 39 - 41). Idempotente.
 */
class TipoPagoSeeder extends Seeder
{
    public function run(): void
    {
        // En una base nueva este seeder corre desde su migración, antes que MasterDataSeeder: el banco se crea aquí con
        // el mismo nombre que usa aquel (updateOrCreate por nombre), así no queda duplicado
        $bancoId = Banco::where('nombre', 'like', 'Banco Unión%')->value('id')
            ?? Banco::create(['nombre' => 'Banco Unión S.A.'])->id;

        $cuentas = [
            ['numero' => '10000041434220', 'nombre' => 'Cuenta Corriente Fiscal', 'titular' => 'MEFP-UCPP-RECURSOS PROPIOS', 'activo' => true],
            ['numero' => '10000041433686', 'nombre' => 'Cuenta Fondo Rotativo', 'titular' => 'MEFP-UCPP-FONDO ROTATIVO', 'activo' => true],
            ['numero' => '10000041433685', 'nombre' => 'Cuenta Fondo Rotativo', 'titular' => 'MEFP-UCPP-FONDO ROTATIVO', 'activo' => false],
        ];
        foreach ($cuentas as $cuenta) {
            CuentaBancaria::updateOrCreate(['numero' => $cuenta['numero']], $cuenta + ['banco_id' => $bancoId]);
        }

        $cuentaId = CuentaBancaria::pluck('id', 'numero');

        $tipos = [
            [
                'codigo' => 'ARRENDAMIENTO',
                'nombre' => 'Pago de arrendamiento',
                'porcentaje_requerido' => 100,
                'porcentaje_minimo_inicial' => 20,
                'cubre_precio' => true,
                'permite_parcial' => true,
                'dias_limite_antes_evento' => 10,
                'cuenta_bancaria_id' => $cuentaId['10000041434220'],
                'orden' => 1,
            ],
            [
                'codigo' => 'GARANTIA',
                'nombre' => 'Garantía',
                'porcentaje_requerido' => 20,
                'porcentaje_minimo_inicial' => null,
                'cubre_precio' => false,
                'permite_parcial' => true,
                'dias_limite_antes_evento' => 10,
                'cuenta_bancaria_id' => $cuentaId['10000041433686'],
                'orden' => 2,
            ],
        ];
        foreach ($tipos as $tipo) {
            TipoPago::updateOrCreate(['codigo' => $tipo['codigo']], $tipo + ['activo' => true]);
        }
    }
}
