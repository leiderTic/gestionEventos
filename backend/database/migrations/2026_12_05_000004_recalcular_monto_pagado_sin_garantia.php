<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * La garantía es un depósito independiente del precio: monto_total_pagado
 * se recalcula solo con anticipo, saldo y otros pagos validados por UAF.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            UPDATE cotizaciones c SET monto_total_pagado = COALESCE((
                SELECT SUM(p.monto_pagado)
                FROM cotizacion_pago cp
                JOIN pagos p ON p.id = cp.pago_id
                WHERE cp.cotizacion_id = c.id
                  AND p.estado = 'verificado'
                  AND p.tipo_pago <> 'GARANTIA'
            ), 0)
        ");
    }

    public function down(): void
    {
        DB::statement("
            UPDATE cotizaciones c SET monto_total_pagado = COALESCE((
                SELECT SUM(p.monto_pagado)
                FROM cotizacion_pago cp
                JOIN pagos p ON p.id = cp.pago_id
                WHERE cp.cotizacion_id = c.id AND p.estado = 'verificado'
            ), 0)
        ");
    }
};
