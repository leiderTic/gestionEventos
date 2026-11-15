<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\TipoCliente;
use Illuminate\Database\Seeder;

class ClienteSeeder extends Seeder
{
    public function run(): void
    {
        $faker = \Faker\Factory::create('es_BO');

        // 1. Crear Tipos de Cliente (Solo Institución y Persona de contacto)
        $tipoEmpresa = TipoCliente::firstOrCreate(['descripcion' => 'Institución']);
        $tipoContacto = TipoCliente::firstOrCreate(['descripcion' => 'Persona de contacto']);

        // 2. Crear Instituciones Reales de Bolivia y sus Contactos
        $nombresInstituciones = [
            'YPFB Corporación',
            'Cervecería Boliviana Nacional (CBN)',
            'Banco Mercantil Santa Cruz',
            'Entel S.A.',
            'Soboce S.A.',
            'Tigo Bolivia',
            'Farmacorp',
            'Minera San Cristóbal'
        ];

        foreach ($nombresInstituciones as $nombre) {
            $inst = Cliente::factory()->create([
                'nombre' => $nombre,
                'tipo_cliente_id' => $tipoEmpresa->id,
                'telefono_codigo' => '591',
                'telefono_fijo' => '2' . rand(2000000, 2999999) // Fijo paceño falso
            ]);

            Cliente::factory()->count(rand(1, 3))->create([
                'tipo_cliente_id' => $tipoContacto->id,
                'cliente_id' => $inst->id, // Auto-referencia
                'telefono_codigo' => '591' // Contactos celulares
            ]);
        }

        // 3. Crear Clientes Particulares / Personas Naturales sin institución
        $particulares = [
            ['nombre' => 'Dra. María Elena Condori', 'ci_nit' => '4892019 LP', 'correo' => 'mcondori@gmail.com', 'telefono' => '71548920', 'tipo_cliente_id' => $tipoContacto->id, 'cliente_id' => null, 'telefono_codigo' => '591'],
            ['nombre' => 'Ing. Carlos Mendoza Rojas', 'ci_nit' => '3928172 SC', 'correo' => 'cmendoza@hotmail.com', 'telefono' => '72193821', 'tipo_cliente_id' => $tipoContacto->id, 'cliente_id' => null, 'telefono_codigo' => '591'],
            ['nombre' => 'Lic. Patricia Flores Quispe', 'ci_nit' => '5182930 CB', 'correo' => 'pflores@yahoo.es', 'telefono' => '70639201', 'tipo_cliente_id' => $tipoContacto->id, 'cliente_id' => null, 'telefono_codigo' => '591'],
            ['nombre' => 'Arq. Rodrigo Arce Velasco', 'ci_nit' => '6291039 LP', 'correo' => 'rarce.arquitectura@gmail.com', 'telefono' => '73029182', 'tipo_cliente_id' => $tipoContacto->id, 'cliente_id' => null, 'telefono_codigo' => '591'],
        ];
        foreach ($particulares as $p) {
            Cliente::firstOrCreate(['ci_nit' => $p['ci_nit']], $p);
        }
    }
}
