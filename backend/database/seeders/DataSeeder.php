<?php

namespace Database\Seeders;

use App\Models\Bloque;
use App\Models\Espacio;
use App\Models\TipoEspacio;
use Illuminate\Database\Seeder;

class DataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Bloques
        $bloquesData = [
            'ROJO' => '#ef4444', 
            'AMARILLO' => '#eab308', 
            'CENTRAL' => '#3b82f6', 
            'VERDE' => '#22c55e'
        ];
        $bloques = [];
        foreach ($bloquesData as $nombre => $color) {
            $bloques[$nombre] = Bloque::updateOrCreate(
                ['descripcion' => $nombre],
                ['color' => $color]
            )->id;
        }

        // 2. Tipos de Espacio
        $tiposData = ['Salón', 'Plaza', 'Teatro', 'Sala'];
        $tipos = [];
        foreach ($tiposData as $nombre) {
            $tipos[$nombre] = TipoEspacio::firstOrCreate(['nombre' => $nombre])->id;
        }

        // 3. Temporadas (Asegurar que existan)
        $this->call(TemporadaSeeder::class);

        // 4. Eventos (Categorías de Tarifa y plazos de formalización)
        $eventosData = [
            ['descripcion' => 'Evento Social', 'plazo_formalizacion_dias' => 5],
            ['descripcion' => 'Evento Corporativo', 'plazo_formalizacion_dias' => 5],
            ['descripcion' => 'Feria y Exposición', 'plazo_formalizacion_dias' => 7],
            ['descripcion' => 'Conciertos y Espectáculos', 'plazo_formalizacion_dias' => 5],
        ];
        foreach ($eventosData as $ev) {
            \App\Models\Evento::updateOrCreate(
                ['descripcion' => $ev['descripcion']],
                ['plazo_formalizacion_dias' => $ev['plazo_formalizacion_dias']]
            );
        }

        // 5. Espacios (superficie, tipos de evento en que se ofrecen y precios: TarifarioSeeder)
        $espaciosData = [
            [
                'id' => 'SPO', 'nombre' => 'Salón Potosí', 'bloque' => 'ROJO', 'tipo' => 'Salón', 
                'aforo' => 0, 'incluye' => 'Oficina organizador, depósito y 2 baterías de baños'
            ],
            [
                'id' => 'SCH', 'nombre' => 'Salón Chuquisaca', 'bloque' => 'ROJO', 'tipo' => 'Salón', 
                'aforo' => 0, 'incluye' => 'Batería de baños y acceso a depósito compartido'
            ],
            [
                'id' => 'SLP', 'nombre' => 'Salón La Paz', 'bloque' => 'AMARILLO', 'tipo' => 'Salón', 
                'aforo' => 0, 'incluye' => 'Batería de baños integrada'
            ],
            [
                'id' => 'SCO', 'nombre' => 'Salón Cochabamba', 'bloque' => 'AMARILLO', 'tipo' => 'Salón', 
                'aforo' => 0, 'incluye' => 'Acceso a baños del bloque'
            ],
            [
                'id' => 'SCR', 'nombre' => 'Salón Santa Cruz', 'bloque' => 'VERDE', 'tipo' => 'Salón', 
                'aforo' => 0, 'incluye' => 'Baños compartidos bloque verde'
            ],
            [
                'id' => 'PIN', 'nombre' => 'Plaza Integración', 'bloque' => 'AMARILLO', 'tipo' => 'Plaza', 
                'aforo' => 0, 'incluye' => 'Área de maniobra, acceso vehicular y servicios básicos'
            ],
            [
                'id' => 'PEN', 'nombre' => 'Plaza Encuentro', 'bloque' => 'AMARILLO', 'tipo' => 'Plaza', 
                'aforo' => 0, 'incluye' => 'Área techada parcial, acceso vehicular'
            ],
            [
                'id' => 'SPDM', 'nombre' => 'Salón Pedro Domingo Murillo', 'bloque' => 'VERDE', 'tipo' => 'Salón', 
                'aforo' => 250, 'incluye' => 'Baños propios y acceso independiente'
            ],
            [
                'id' => 'AIL', 'nombre' => 'Teatro Auditorio Illimani', 'bloque' => 'VERDE', 'tipo' => 'Teatro', 
                'aforo' => 800, 'incluye' => 'Equipo de sonido básico, proyector, camerinos y baños'
            ],
            [
                'id' => 'SBE', 'nombre' => 'Sala Beni', 'bloque' => 'AMARILLO', 'tipo' => 'Sala', 
                'aforo' => 0, 'incluye' => 'Baños compartidos'
            ],
            [
                'id' => 'SOR', 'nombre' => 'Sala Oruro', 'bloque' => 'AMARILLO', 'tipo' => 'Sala', 
                'aforo' => 0, 'incluye' => 'Baños compartidos'
            ],
            [
                'id' => 'SLI', 'nombre' => 'Sala Litoral', 'bloque' => 'AMARILLO', 'tipo' => 'Sala', 
                'aforo' => 0, 'incluye' => 'Baños compartidos'
            ],
            [
                'id' => 'STA', 'nombre' => 'Sala Tarija', 'bloque' => 'VERDE', 'tipo' => 'Sala', 
                'aforo' => 0, 'incluye' => 'Baños compartidos'
            ],
        ];

        foreach ($espaciosData as $data) {
            Espacio::updateOrCreate(
                ['nombre' => $data['nombre']],
                [
                    'descripcion' => $data['incluye'],
                    'aforo' => $data['aforo'],
                    'tipo_espacio_id' => $tipos[$data['tipo']],
                    'bloque_id' => $bloques[$data['bloque']],
                ]
            );
        }

        TarifarioSeeder::aplicar();
    }
}
