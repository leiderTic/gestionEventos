<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\NaturalezaJuridica;
use App\Models\RequisitoLegalNaturaleza;
use Illuminate\Database\Seeder;

class NaturalezaJuridicaSeeder extends Seeder
{
    public function run(): void
    {
        $catalogo = [
            [
                'codigo' => 'PERSONA_NATURAL',
                'nombre' => 'Persona Natural',
                'inciso' => 'a)',
                'titulo_documento' => 'Para personas naturales:',
                'requisitos' => [
                    'Cédula de identidad vigente en formato digital.',
                ],
            ],
            [
                'codigo' => 'COMERCIO',
                'nombre' => 'Persona natural o jurídica dedicada al comercio',
                'inciso' => 'b)',
                'titulo_documento' => 'Para personas naturales o jurídicas dedicadas al comercio:',
                'requisitos' => [
                    'Copia del Registro de Comercio emitido por el Servicio Plurinacional de Registro de Comercio (SEPREC) vigente.',
                    'Certificación Electrónica del Número de Identificación Tributaria (NIT).',
                    'Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.',
                    'Copia de cédula de identidad del representante legal y/o apoderado en formato digital.',
                ],
            ],
            [
                'codigo' => 'DIPLOMATICA',
                'nombre' => 'Representación diplomática',
                'inciso' => 'c)',
                'titulo_documento' => 'Para representaciones diplomáticas:',
                'requisitos' => [
                    'Copia Credenciales emitidas por el Ministerio de Relaciones Exteriores del Estado Plurinacional de Bolivia.',
                    'Certificación Electrónica del Número de Identificación Tributaria (NIT), (cuando corresponda).',
                    'Copia de documento de identidad del representante diplomático.',
                ],
            ],
            [
                'codigo' => 'FUNDACION_ASOCIACION',
                'nombre' => 'Fundación y/o asociación',
                'inciso' => 'd)',
                'titulo_documento' => 'Para fundaciones y/o asociaciones:',
                'requisitos' => [
                    'Copia de Resolución de otorgación de personería jurídica.',
                    'Certificación Electrónica del Número de Identificación Tributaria (NIT).',
                    'Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.',
                    'Copia de cédula de identidad del representante legal y/o apoderado en formato digital.',
                ],
            ],
            [
                'codigo' => 'SOCIEDAD_CIVIL',
                'nombre' => 'Sociedad Civil',
                'inciso' => 'e)',
                'titulo_documento' => 'Para sociedades civiles:',
                'requisitos' => [
                    'Copia del Testimonio de constitución de la Sociedad Civil.',
                    'Certificación Electrónica del Número de Identificación Tributaria (NIT).',
                    'Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.',
                    'Copia de cédula de identidad del representante legal y/o apoderado en formato digital.',
                ],
            ],
            [
                'codigo' => 'OTROS',
                'nombre' => 'Otros solicitantes',
                'inciso' => 'f)',
                'titulo_documento' => 'Para otros solicitantes (Entidades públicas, organismos, etc.):',
                'requisitos' => [
                    'Copia de Cédula de Identidad de la Máxima Autoridad Ejecutiva (MAE) o delegado autorizado.',
                    'Copia de Resolución Ministerial, Decreto o documento de designación de la autoridad competente.',
                    'Certificación Presupuestaria de respaldo (cuando corresponda).',
                ],
            ],
        ];

        foreach ($catalogo as $item) {
            $nat = NaturalezaJuridica::updateOrCreate(
                ['codigo' => $item['codigo']],
                [
                    'nombre' => $item['nombre'],
                    'inciso' => $item['inciso'],
                    'titulo_documento' => $item['titulo_documento'],
                    'requisitos' => $item['requisitos'],
                    'activo' => true,
                ]
            );

            foreach ($item['requisitos'] as $idx => $reqTexto) {
                $orden = $idx + 1;
                $obligatorio = !str_contains(mb_strtolower($reqTexto), 'cuando corresponda');
                $nombreCorto = mb_strlen($reqTexto) > 90 ? mb_substr($reqTexto, 0, 87) . '...' : $reqTexto;
                RequisitoLegalNaturaleza::updateOrCreate(
                    ['codigo' => "{$item['codigo']}_{$orden}"],
                    [
                        'naturaleza_juridica_id' => $nat->id,
                        'nombre' => $nombreCorto,
                        'descripcion' => $reqTexto,
                        'obligatorio' => $obligatorio,
                        'orden' => $orden,
                        'activo' => true,
                    ]
                );
            }

            // Vincular clientes existentes que coincidan por nombre
            Cliente::withTrashed()
                ->where('naturaleza_juridica', $nat->nombre)
                ->whereNull('naturaleza_juridica_id')
                ->update(['naturaleza_juridica_id' => $nat->id]);
        }
    }
}
