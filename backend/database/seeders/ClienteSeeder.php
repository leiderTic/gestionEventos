<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\NaturalezaJuridica;
use App\Models\TipoCliente;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClienteSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tipos de Cliente normados
        $tipoEmpresa = TipoCliente::firstOrCreate(['descripcion' => 'Institución']);
        $tipoContacto = TipoCliente::firstOrCreate(['descripcion' => 'Persona de contacto']);
        $naturaleza = NaturalezaJuridica::pluck('id', 'codigo');

        // 2. Catálogo Oficial de Instituciones Reales y Representativas de Bolivia
        // Distribuidas entre las 6 Naturalezas Jurídicas oficiales del CFCHM
        $instituciones = [
            [
                'id' => 1,
                'nombre' => 'YPFB Corporación',
                'ci_nit' => '1020269020',
                'correo' => 'contacto@ypfb.gob.bo',
                'telefono' => '71510203',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22142000',
                'direccion' => 'Calle Bueno #185 esq. Av. Mariscal Santa Cruz, Zona Central, La Paz',
                'naturaleza_juridica_id' => $naturaleza['COMERCIO'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 2,
                        'nombre' => 'Lic. Álvaro Mamani Condori',
                        'ci_nit' => '4891024 LP',
                        'correo' => 'alvaro.mamani@ypfb.gob.bo',
                        'telefono' => '71548920',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22142010',
                        'direccion' => 'Av. Saavedra #1820, Miraflores, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                    [
                        'id' => 3,
                        'nombre' => 'Ing. Roxana Quispe Choque',
                        'ci_nit' => '3928172 LP',
                        'correo' => 'roxana.quispe@ypfb.gob.bo',
                        'telefono' => '72039182',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22142012',
                        'direccion' => 'Calle 14 de Achumani #450, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                    [
                        'id' => 4,
                        'nombre' => 'Lic. Gonzalo Torrico Baldivieso',
                        'ci_nit' => '5182930 CB',
                        'correo' => 'gonzalo.torrico@ypfb.gob.bo',
                        'telefono' => '73049182',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22142015',
                        'direccion' => 'Calle 21 de Calacoto #120, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
            [
                'id' => 5,
                'nombre' => 'Cervecería Boliviana Nacional (CBN)',
                'ci_nit' => '1020349021',
                'correo' => 'atencion@cbn.bo',
                'telefono' => '71283910',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22453000',
                'direccion' => 'Av. Montes #400, Zona San Sebastián, La Paz',
                'naturaleza_juridica_id' => $naturaleza['COMERCIO'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 6,
                        'nombre' => 'Dra. Valeria Mercado Justiniano',
                        'ci_nit' => '6291039 SC',
                        'correo' => 'valeria.mercado@cbn.bo',
                        'telefono' => '76019283',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22453010',
                        'direccion' => 'Av. Ballivián #1580, Calacoto, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                    [
                        'id' => 7,
                        'nombre' => 'Ing. Marcelo Claure Villarroel',
                        'ci_nit' => '4829102 LP',
                        'correo' => 'marcelo.claure@cbn.bo',
                        'telefono' => '71582910',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22453012',
                        'direccion' => 'Calle 8 de Los Pinos #320, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                    [
                        'id' => 8,
                        'nombre' => 'Lic. Jimena Zeballos Huanca',
                        'ci_nit' => '7019283 LP',
                        'correo' => 'jimena.zeballos@cbn.bo',
                        'telefono' => '72591029',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22453014',
                        'direccion' => 'Av. Busch #1490, Miraflores, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
            [
                'id' => 9,
                'nombre' => 'Banco Mercantil Santa Cruz S.A.',
                'ci_nit' => '1020227027',
                'correo' => 'consultas@bmsc.com.bo',
                'telefono' => '71928301',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22408000',
                'direccion' => 'Calle Ayacucho esq. Mercado #295, Zona Central, La Paz',
                'naturaleza_juridica_id' => $naturaleza['COMERCIO'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 10,
                        'nombre' => 'Dr. Franz Apaza Ticona',
                        'ci_nit' => '5910293 LP',
                        'correo' => 'fapaza@bmsc.com.bo',
                        'telefono' => '71829102',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22408020',
                        'direccion' => 'Calle Montenegro #780, San Miguel, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                    [
                        'id' => 11,
                        'nombre' => 'Lic. Carla Vaca Diez Menacho',
                        'ci_nit' => '8192039 SC',
                        'correo' => 'cvacadiez@bmsc.com.bo',
                        'telefono' => '77391028',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22408022',
                        'direccion' => 'Av. Hernando Siles #4920, Obrajes, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                    [
                        'id' => 12,
                        'nombre' => 'Ing. Hugo Chumacero Pinto',
                        'ci_nit' => '3819201 TJ',
                        'correo' => 'hchumacero@bmsc.com.bo',
                        'telefono' => '72910293',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22408025',
                        'direccion' => 'Av. Arce #2433, Sopocachi, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
            [
                'id' => 13,
                'nombre' => 'Entel S.A.',
                'ci_nit' => '1020352028',
                'correo' => 'corporativo@entel.bo',
                'telefono' => '71591823',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22141000',
                'direccion' => 'Calle Federico Zuazo #1771, Edif. Tower, Zona Central, La Paz',
                'naturaleza_juridica_id' => $naturaleza['COMERCIO'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 14,
                        'nombre' => 'Arq. Paola Colque Morales',
                        'ci_nit' => '6192834 LP',
                        'correo' => 'paola.colque@entel.bo',
                        'telefono' => '71928341',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22141020',
                        'direccion' => 'Calle Sánchez Lima #2120, Sopocachi, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
            [
                'id' => 15,
                'nombre' => 'Soboce S.A.',
                'ci_nit' => '1020323023',
                'correo' => 'informacion@soboce.com',
                'telefono' => '72019284',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22415000',
                'direccion' => 'Calle Víctor Sanjinéz #2678, Edif. Barcelona, Plaza España, Sopocachi, La Paz',
                'naturaleza_juridica_id' => $naturaleza['COMERCIO'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 16,
                        'nombre' => 'Lic. Rodrigo Canedo Peñaranda',
                        'ci_nit' => '4928190 LP',
                        'correo' => 'rcanedo@soboce.com',
                        'telefono' => '73019284',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22415015',
                        'direccion' => 'Av. Costanera #120, Calacoto, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
            [
                'id' => 17,
                'nombre' => 'Tigo Bolivia (Telecel S.A.)',
                'ci_nit' => '1020281024',
                'correo' => 'eventos@tigo.net.bo',
                'telefono' => '77382910',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22771000',
                'direccion' => 'Av. Ballivián esq. Calle 12 #600, Edif. Torre Ketal, Calacoto, La Paz',
                'naturaleza_juridica_id' => $naturaleza['COMERCIO'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 18,
                        'nombre' => 'Ing. Walter Gutiérrez Chambi',
                        'ci_nit' => '5829103 CB',
                        'correo' => 'wgutierrez@tigo.net.bo',
                        'telefono' => '77291028',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22771020',
                        'direccion' => 'Av. Roma #340, Obrajes, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
            [
                'id' => 19,
                'nombre' => 'Farmacias Farmacorp S.A.',
                'ci_nit' => '1020589026',
                'correo' => 'institucional@farmacorp.com.bo',
                'telefono' => '78019283',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22792000',
                'direccion' => 'Calle 21 de Calacoto #8320, Zona Sur, La Paz',
                'naturaleza_juridica_id' => $naturaleza['COMERCIO'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 20,
                        'nombre' => 'Lic. Silvia Nina Laura',
                        'ci_nit' => '6019283 LP',
                        'correo' => 'snina@farmacorp.com.bo',
                        'telefono' => '71592019',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22792010',
                        'direccion' => 'Calle 16 de Obrajes #230, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                    [
                        'id' => 21,
                        'nombre' => 'Dr. Boris Velasco Alarcón',
                        'ci_nit' => '7192834 LP',
                        'correo' => 'bvelasco@farmacorp.com.bo',
                        'telefono' => '72019281',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22792012',
                        'direccion' => 'Av. Fuerza Naval #450, Achumani, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                    [
                        'id' => 22,
                        'nombre' => 'Lic. Claudia Soliz Banzer',
                        'ci_nit' => '8291029 SC',
                        'correo' => 'csoliz@farmacorp.com.bo',
                        'telefono' => '76391028',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22792014',
                        'direccion' => 'Calle Gabriel René Moreno #140, San Miguel, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
            [
                'id' => 23,
                'nombre' => 'Minera San Cristóbal S.A.',
                'ci_nit' => '1020781029',
                'correo' => 'relaciones@minerasancristobal.com',
                'telefono' => '71582918',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22774000',
                'direccion' => 'Av. Arequipa #8050, Edif. Torre Calacoto, La Paz',
                'naturaleza_juridica_id' => $naturaleza['COMERCIO'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 24,
                        'nombre' => 'Ing. Fernando Daza Arze',
                        'ci_nit' => '4192830 PT',
                        'correo' => 'fdaza@minerasancristobal.com',
                        'telefono' => '72039184',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22774015',
                        'direccion' => 'Calle Inofuentes #140, San Miguel, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                    [
                        'id' => 25,
                        'nombre' => 'Lic. Rosario Barrientos Siles',
                        'ci_nit' => '5291029 CB',
                        'correo' => 'rbarrientos@minerasancristobal.com',
                        'telefono' => '73019283',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22774018',
                        'direccion' => 'Av. Costanera #450, Calacoto, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
            [
                'id' => 26,
                'nombre' => 'COMTECO R.L.',
                'ci_nit' => '1020491022',
                'correo' => 'contacto@comteco.com.bo',
                'telefono' => '71729102',
                'telefono_codigo' => '591',
                'telefono_fijo' => '44259000',
                'direccion' => 'Av. Ballivián #500, Zona El Prado, Cochabamba',
                'naturaleza_juridica_id' => $naturaleza['COMERCIO'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 27,
                        'nombre' => 'Arq. Sergio Loayza Calvimontes',
                        'ci_nit' => '3819203 CB',
                        'correo' => 'sloayza@comteco.com.bo',
                        'telefono' => '71782910',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '44259020',
                        'direccion' => 'Av. Pando #340, Zona Norte, Cochabamba',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
            [
                'id' => 28,
                'nombre' => 'Embajada de la República Francesa',
                'ci_nit' => null,
                'correo' => 'ambafrance.bolivie@diplomatie.gouv.fr',
                'telefono' => '71520192',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22785000',
                'direccion' => 'Av. Hernando Siles #5290 esq. Calle 8, Obrajes, La Paz',
                'naturaleza_juridica_id' => $naturaleza['DIPLOMATICA'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 29,
                        'nombre' => 'Lic. Mariana Illanes Cuéllar',
                        'ci_nit' => '6829102 LP',
                        'correo' => 'mariana.illanes@diplomatie.gouv.fr',
                        'telefono' => '71938201',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22785012',
                        'direccion' => 'Calle 10 de Obrajes #120, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
            [
                'id' => 30,
                'nombre' => 'Fundación Jubileo',
                'ci_nit' => '123849028',
                'correo' => 'info@jubileobolivia.org.bo',
                'telefono' => '71549102',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22485000',
                'direccion' => 'Calle Luis Crespo #2128, Zona San Pedro, La Paz',
                'naturaleza_juridica_id' => $naturaleza['FUNDACION_ASOCIACION'],
                'tipo_cliente_id' => $tipoEmpresa->id,
                'cliente_id' => null,
                'contactos' => [
                    [
                        'id' => 31,
                        'nombre' => 'Ing. Gabriel Tórrez Montaño',
                        'ci_nit' => '5920194 LP',
                        'correo' => 'gtorrez@jubileobolivia.org.bo',
                        'telefono' => '72049182',
                        'telefono_codigo' => '591',
                        'telefono_fijo' => '22485015',
                        'direccion' => 'Calle Colombia #450, San Pedro, La Paz',
                        'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                    ],
                ]
            ],
        ];

        // Guardar o actualizar instituciones y sus contactos regionales
        foreach ($instituciones as $instData) {
            $contactos = $instData['contactos'] ?? [];
            unset($instData['contactos']);

            $inst = Cliente::updateOrCreate(
                ['id' => $instData['id']],
                $instData
            );

            foreach ($contactos as $cData) {
                $cData['cliente_id'] = $inst->id;
                $cData['tipo_cliente_id'] = $tipoContacto->id;
                Cliente::updateOrCreate(
                    ['id' => $cData['id']],
                    $cData
                );
            }
        }

        // 3. Clientes Particulares (Personas Naturales independientes con nombres regionales de Bolivia)
        $particulares = [
            [
                'id' => 32,
                'nombre' => 'Dra. María Elena Condori Mamani',
                'ci_nit' => '4892019 LP',
                'correo' => 'mcondori.med@gmail.com',
                'telefono' => '71548920',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22794012',
                'direccion' => 'Av. Ballivián #1245, Calacoto, La Paz',
                'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                'tipo_cliente_id' => $tipoContacto->id,
                'cliente_id' => null,
            ],
            [
                'id' => 33,
                'nombre' => 'Ing. Carlos Mendoza Rojas',
                'ci_nit' => '3928172 SC',
                'correo' => 'cmendoza.scz@hotmail.com',
                'telefono' => '72193821',
                'telefono_codigo' => '591',
                'telefono_fijo' => '33452010',
                'direccion' => 'Calle René Moreno #340, Equipetrol, Santa Cruz',
                'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                'tipo_cliente_id' => $tipoContacto->id,
                'cliente_id' => null,
            ],
            [
                'id' => 34,
                'nombre' => 'Lic. Patricia Flores Quispe',
                'ci_nit' => '5182930 CB',
                'correo' => 'pflores.cbba@yahoo.es',
                'telefono' => '70639201',
                'telefono_codigo' => '591',
                'telefono_fijo' => '44281020',
                'direccion' => 'Av. América #520, Zona Norte, Cochabamba',
                'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                'tipo_cliente_id' => $tipoContacto->id,
                'cliente_id' => null,
            ],
            [
                'id' => 35,
                'nombre' => 'Arq. Rodrigo Arce Velasco',
                'ci_nit' => '6291039 LP',
                'correo' => 'rarce.arquitectura@gmail.com',
                'telefono' => '73029182',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22781030',
                'direccion' => 'Calle 21 de Calacoto #8520, La Paz',
                'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                'tipo_cliente_id' => $tipoContacto->id,
                'cliente_id' => null,
            ],
            [
                'id' => 36,
                'nombre' => 'Lic. Pamela Choquehuanca Yujra',
                'ci_nit' => '7019283 LP',
                'correo' => 'pamela.choquehuanca@gmail.com',
                'telefono' => '71239841',
                'telefono_codigo' => '591',
                'telefono_fijo' => '22841020',
                'direccion' => 'Av. 6 de Marzo #412, Ciudad Satélite, El Alto',
                'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                'tipo_cliente_id' => $tipoContacto->id,
                'cliente_id' => null,
            ],
            [
                'id' => 37,
                'nombre' => 'Dr. Gustavo Villarroel Balcázar',
                'ci_nit' => '8192039 TJ',
                'correo' => 'gvillarroel.tarija@gmail.com',
                'telefono' => '72918234',
                'telefono_codigo' => '591',
                'telefono_fijo' => '46642010',
                'direccion' => 'Calle Madrid #670, Zona Central, Tarija',
                'naturaleza_juridica_id' => $naturaleza['PERSONA_NATURAL'],
                'tipo_cliente_id' => $tipoContacto->id,
                'cliente_id' => null,
            ],
        ];

        foreach ($particulares as $p) {
            Cliente::updateOrCreate(
                ['id' => $p['id']],
                $p
            );
        }

        // Ajustar secuencia de ID de postgresql para que los próximos inserts automáticos no choquen
        $maxId = Cliente::max('id') ?? 1;
        DB::statement("SELECT setval('clientes_id_seq', {$maxId}, true)");
    }
}
