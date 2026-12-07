<?php

namespace Database\Seeders;

use App\Models\Bloque;
use App\Models\Espacio;
use App\Models\Tarifa;
use App\Models\Temporada;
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
        $tempBaja = Temporada::where('descripcion', 'Temporada baja')->first()->id;
        $tempAlta = Temporada::where('descripcion', 'Temporada alta')->first()->id;

        // 4. Eventos (Categorías de Tarifa y plazos de formalización)
        $eventosData = [
            ['descripcion' => 'Evento Social', 'plazo_formalizacion_dias' => 5],
            ['descripcion' => 'Evento Corporativo', 'plazo_formalizacion_dias' => 5],
            ['descripcion' => 'Feria y Exposición', 'plazo_formalizacion_dias' => 7],
            ['descripcion' => 'Conciertos y Espectáculos', 'plazo_formalizacion_dias' => 5],
        ];
        $eventos = [];
        foreach ($eventosData as $ev) {
            $eventos[$ev['descripcion']] = \App\Models\Evento::updateOrCreate(
                ['descripcion' => $ev['descripcion']],
                ['plazo_formalizacion_dias' => $ev['plazo_formalizacion_dias']]
            )->id;
        }

        // 5. Datos de Espacios y Tarifas
        // Formato array precios: [Social baja, Social alta, Corporativo baja, Corporativo alta, Feria baja, Feria alta, Concierto baja, Concierto alta]
        $espaciosData = [
            [
                'id' => 'SPO', 'nombre' => 'Salón Potosí', 'bloque' => 'ROJO', 'tipo' => 'Salón', 
                'm2' => 2013, 'aforo' => 0, 'incluye' => 'Oficina organizador, depósito y 2 baterías de baños',
                'precios' => [12400, 14600, 12100, 14300, 11600, 12600, 12400, 14800]
            ],
            [
                'id' => 'SCH', 'nombre' => 'Salón Chuquisaca', 'bloque' => 'ROJO', 'tipo' => 'Salón', 
                'm2' => 2425, 'aforo' => 0, 'incluye' => 'Batería de baños y acceso a depósito compartido',
                'precios' => [12700, 15000, 12500, 14800, 11900, 13000, 12700, 15200]
            ],
            [
                'id' => 'SLP', 'nombre' => 'Salón La Paz', 'bloque' => 'AMARILLO', 'tipo' => 'Salón', 
                'm2' => 2405, 'aforo' => 0, 'incluye' => 'Batería de baños integrada',
                'precios' => [13600, 16000, 13300, 15700, 12700, 13800, 13600, 16200]
            ],
            [
                'id' => 'SCO', 'nombre' => 'Salón Cochabamba', 'bloque' => 'AMARILLO', 'tipo' => 'Salón', 
                'm2' => 2366, 'aforo' => 0, 'incluye' => 'Acceso a baños del bloque',
                'precios' => [12400, 14500, 12000, 14300, 11600, 12600, 12400, 14800]
            ],
            [
                'id' => 'SCR', 'nombre' => 'Salón Santa Cruz', 'bloque' => 'VERDE', 'tipo' => 'Salón', 
                'm2' => 1671, 'aforo' => 0, 'incluye' => 'Baños compartidos bloque verde',
                'precios' => [8500, 10000, 8300, 9700, 7900, 8600, 8500, 10100]
            ],
            [
                'id' => 'PIN', 'nombre' => 'Plaza Integración', 'bloque' => 'AMARILLO', 'tipo' => 'Plaza', 
                'm2' => 1409, 'aforo' => 0, 'incluye' => 'Área de maniobra, acceso vehicular y servicios básicos',
                'precios' => [3100, 3700, 3000, 3600, 2900, 3100, 1900, 3700]
            ],
            [
                'id' => 'PEN', 'nombre' => 'Plaza Encuentro', 'bloque' => 'AMARILLO', 'tipo' => 'Plaza', 
                'm2' => 1105, 'aforo' => 0, 'incluye' => 'Área techada parcial, acceso vehicular',
                'precios' => [2600, 3100, 2600, 3500, 2400, 2700, 2600, 3100]
            ],
            [
                'id' => 'SPDM', 'nombre' => 'Salón Pedro Domingo Murillo', 'bloque' => 'VERDE', 'tipo' => 'Salón', 
                'm2' => 439, 'aforo' => 250, 'incluye' => 'Baños propios y acceso independiente',
                'precios' => [4700, 5500, 4700, 5500, 2400, 2500, 4700, 5600]
            ],
            [
                'id' => 'AIL', 'nombre' => 'Teatro Auditorio Illimani', 'bloque' => 'VERDE', 'tipo' => 'Teatro', 
                'm2' => 1218, 'aforo' => 800, 'incluye' => 'Equipo de sonido básico, proyector, camerinos y baños',
                'precios' => [8500, 9900, 8300, 9800, null, null, 8500, 10100]
            ],
            [
                'id' => 'SBE', 'nombre' => 'Sala Beni', 'bloque' => 'AMARILLO', 'tipo' => 'Sala', 
                'm2' => 219, 'aforo' => 0, 'incluye' => 'Baños compartidos',
                'precios' => [800, 900, 800, 900, null, null, null, null]
            ],
            [
                'id' => 'SOR', 'nombre' => 'Sala Oruro', 'bloque' => 'AMARILLO', 'tipo' => 'Sala', 
                'm2' => 467, 'aforo' => 0, 'incluye' => 'Baños compartidos',
                'precios' => [2000, 2300, 1900, 2200, null, null, null, null]
            ],
            [
                'id' => 'SLI', 'nombre' => 'Sala Litoral', 'bloque' => 'AMARILLO', 'tipo' => 'Sala', 
                'm2' => 372, 'aforo' => 0, 'incluye' => 'Baños compartidos',
                'precios' => [1400, 1750, 1400, 1750, null, null, null, null]
            ],
            [
                'id' => 'STA', 'nombre' => 'Sala Tarija', 'bloque' => 'VERDE', 'tipo' => 'Sala', 
                'm2' => 315, 'aforo' => 0, 'incluye' => 'Baños compartidos',
                'precios' => [1400, 1700, 1400, 1700, 2300, 2600, 2500, 3100]
            ],
        ];

        foreach ($espaciosData as $data) {
            $espacio = Espacio::updateOrCreate(
                ['nombre' => $data['nombre']],
                [
                    'descripcion' => $data['incluye'],
                    'area_m2' => $data['m2'],
                    'aforo' => $data['aforo'],
                    'tipo_espacio_id' => $tipos[$data['tipo']],
                    'bloque_id' => $bloques[$data['bloque']],
                ]
            );

            // Crear las tarifas basándose en los Eventos y precios definidos (omitiendo nulls)
            foreach ($eventosData as $index => $evento) {
                $eventoId = $eventos[$evento['descripcion']];
                
                // Baja
                $precioBaja = $data['precios'][$index * 2] ?? null;
                if ($precioBaja !== null) {
                    Tarifa::create([
                        'evento_id' => $eventoId,
                        'precio_dia' => $precioBaja,
                        'temporada_id' => $tempBaja,
                        'espacio_id' => $espacio->id,
                    ]);
                }

                // Alta
                $precioAlta = $data['precios'][$index * 2 + 1] ?? null;
                if ($precioAlta !== null) {
                    Tarifa::create([
                        'evento_id' => $eventoId,
                        'precio_dia' => $precioAlta,
                        'temporada_id' => $tempAlta,
                        'espacio_id' => $espacio->id,
                    ]);
                }
            }
        }
    }
}
