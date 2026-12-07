<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TipoInteraccionComercial;

class CrmReunionSeeder extends Seeder
{
    public function run(): void
    {
        // Canales de Bitácora Comercial
        $tipos = [
            'Llamada',
            'Reunión',
            'Correo electrónico',
            'WhatsApp',
            'Visita guiada'
        ];
        foreach ($tipos as $t) {
            TipoInteraccionComercial::updateOrCreate(['descripcion' => $t]);
        }
    }
}
