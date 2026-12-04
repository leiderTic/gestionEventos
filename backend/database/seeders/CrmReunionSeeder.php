<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Modalidad;
use App\Models\TipoInteraccionComercial;

class CrmReunionSeeder extends Seeder
{
    public function run(): void
    {
        // Modalidades de Reunión (Art. 41)
        $modalidades = [
            'Presencial',
            'Virtual (Zoom / Meet / Teams)',
            'Llamada telefónica'
        ];
        foreach ($modalidades as $m) {
            Modalidad::updateOrCreate(['descripcion' => $m]);
        }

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
