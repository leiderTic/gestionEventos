<?php

namespace Database\Seeders;

use App\Models\Servicio;
use Illuminate\Database\Seeder;

class ServicioSeeder extends Seeder
{
    public function run(): void
    {
        $servicios = [
            ['codigo' => 'S01', 'nombre' => 'Sillas negras', 'unidad' => 'Día', 'precio' => 8, 'porEv' => false, 'stock' => 500],
            ['codigo' => 'S02', 'nombre' => 'Sillas plásticas', 'unidad' => 'Día', 'precio' => 5, 'porEv' => false, 'stock' => 1000],
            ['codigo' => 'S03', 'nombre' => 'Mesas negras rectangulares', 'unidad' => 'Día', 'precio' => 15, 'porEv' => false, 'stock' => 100],
            ['codigo' => 'S04', 'nombre' => 'Mesas redondas', 'unidad' => 'Día', 'precio' => 15, 'porEv' => false, 'stock' => 80],
            ['codigo' => 'S05', 'nombre' => 'Mesas plásticas', 'unidad' => 'Día', 'precio' => 8, 'porEv' => false, 'stock' => 120],
            ['codigo' => 'S06', 'nombre' => 'Fundas para sillas negras', 'unidad' => 'Día', 'precio' => 3, 'porEv' => false, 'stock' => 500],
            ['codigo' => 'S07', 'nombre' => 'Lounge (4 puff + mesa)', 'unidad' => 'Día', 'precio' => 200, 'porEv' => false, 'stock' => 20],
            ['codigo' => 'S08', 'nombre' => 'Paneles + iluminación + energía', 'unidad' => 'Evento', 'precio' => 120, 'porEv' => true, 'stock' => 150, 'nota' => 'Por metro lineal'],
            ['codigo' => 'S09', 'nombre' => 'Equipo de sonido + 1 mic', 'unidad' => 'Día', 'precio' => 400, 'porEv' => false, 'stock' => 6],
            ['codigo' => 'S10', 'nombre' => 'Sonido c/consola + 1 mic', 'unidad' => 'Día', 'precio' => 600, 'porEv' => false, 'stock' => 4],
            ['codigo' => 'S11', 'nombre' => 'Micrófonos inalámbricos', 'unidad' => 'Día', 'precio' => 160, 'porEv' => false, 'stock' => 12],
            ['codigo' => 'S12', 'nombre' => 'Micrófono solapero', 'unidad' => 'Día', 'precio' => 200, 'porEv' => false, 'stock' => 8],
            ['codigo' => 'S13', 'nombre' => 'Micrófono headset', 'unidad' => 'Día', 'precio' => 200, 'porEv' => false, 'stock' => 6],
            ['codigo' => 'S14', 'nombre' => 'Micrófono cuello de ganso', 'unidad' => 'Día', 'precio' => 150, 'porEv' => false, 'stock' => 10],
            ['codigo' => 'S15', 'nombre' => 'Tarimas 2×2 m (0.9 m alto)', 'unidad' => 'Día', 'precio' => 50, 'porEv' => false, 'stock' => 40],
            ['codigo' => 'S16', 'nombre' => 'Estufas', 'unidad' => 'Día', 'precio' => 150, 'porEv' => false, 'stock' => 15],
            ['codigo' => 'S17', 'nombre' => 'TV 55" c/pedestal', 'unidad' => 'Día', 'precio' => 300, 'porEv' => false, 'stock' => 8],
            ['codigo' => 'S18', 'nombre' => 'Vallas', 'unidad' => 'Evento', 'precio' => 20, 'porEv' => true, 'stock' => 200],
            ['codigo' => 'S19', 'nombre' => 'Tótem publicitario', 'unidad' => 'Día', 'precio' => 300, 'porEv' => false, 'stock' => 10],
        ];

        foreach ($servicios as $servicio) {
            $record = Servicio::where('codigo', $servicio['codigo'])
                ->orWhere('nombre', $servicio['nombre'])
                ->first();

            if ($record) {
                $record->update($servicio);
            } else {
                Servicio::create($servicio);
            }
        }
    }
}
