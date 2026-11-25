<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    public function definition(): array
    {
        $nombres = ['Juan Carlos', 'Álvaro', 'Roxana', 'Gonzalo', 'Valeria', 'Marcelo', 'Jimena', 'Franz', 'Carla', 'Hugo', 'Paola', 'Rodrigo', 'Walter', 'Silvia', 'Boris', 'Claudia', 'Fernando', 'Rosario', 'Sergio', 'Mariana', 'Gabriel', 'Elena', 'Javier', 'Patricia', 'Carlos', 'Pamela', 'Gustavo', 'Romina', 'Edwin', 'Beatriz'];
        $apellidos = ['Mamani', 'Quispe', 'Condori', 'Flores', 'Choque', 'Mendoza', 'Rojas', 'Torrico', 'Baldivieso', 'Mercado', 'Justiniano', 'Claure', 'Villarroel', 'Zeballos', 'Huanca', 'Apaza', 'Ticona', 'Vaca Diez', 'Chumacero', 'Pinto', 'Colque', 'Morales', 'Canedo', 'Peñaranda', 'Gutiérrez', 'Chambi', 'Nina', 'Laura', 'Velasco', 'Alarcón', 'Soliz', 'Banzer', 'Daza', 'Arze', 'Barrientos', 'Siles', 'Loayza', 'Calvimontes', 'Illanes', 'Cuéllar', 'Tórrez', 'Montaño', 'Ribera', 'Saucedo'];
        $profesiones = ['Lic. ', 'Ing. ', 'Dr. ', 'Dra. ', 'Arq. ', ''];
        $extensiones = ['LP', 'SC', 'CB', 'OR', 'PT', 'TJ', 'CH', 'BE', 'PD'];

        $nom = $nombres[array_rand($nombres)];
        $ap1 = $apellidos[array_rand($apellidos)];
        $ap2 = $apellidos[array_rand($apellidos)];
        $prof = $profesiones[array_rand($profesiones)];

        $nombreCompleto = $prof . $nom . ' ' . $ap1 . ' ' . $ap2;
        $ci = rand(1000000, 9999999) . ' ' . $extensiones[array_rand($extensiones)];

        $zonas = [
            'Av. Mariscal Santa Cruz #120, Zona Central, La Paz',
            'Calle 21 de Calacoto #850, Zona Sur, La Paz',
            'Av. 6 de Agosto #2455, Sopocachi, La Paz',
            'Av. Ballivián #1420, Calacoto, La Paz',
            'Av. Montes #450, Zona San Sebastián, La Paz',
            'Calle Potosí esq. Ayacucho #340, Zona Central, La Paz',
            'Av. Arce #2020, Edif. Multicentro, La Paz',
            'Av. Hernando Siles #5290, Obrajes, La Paz',
            'Calle Montenegro #112, San Miguel, La Paz',
            'Av. 16 de Julio (El Prado) #1490, La Paz'
        ];

        $emailUser = strtolower(preg_replace('/[^a-z0-9]/', '', $nom . '.' . $ap1)) . rand(10, 99) . '@gmail.com';

        return [
            'ci_nit' => $ci,
            'nombre' => $nombreCompleto,
            'correo' => $emailUser,
            'telefono' => (string) rand(70000000, 79999999),
            'telefono_codigo' => '591',
            'telefono_fijo' => '2' . rand(2100000, 2899999),
            'direccion' => $zonas[array_rand($zonas)],
            'naturaleza_juridica' => 'Persona Natural',
            'tipo_cliente_id' => 2,
            'cliente_id' => null,
        ];
    }
}
