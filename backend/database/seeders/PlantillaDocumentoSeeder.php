<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PlantillaDocumento;

class PlantillaDocumentoSeeder extends Seeder
{
    public function run(): void
    {
        PlantillaDocumento::updateOrCreate(
            ['codigo' => 'RESPUESTA_ARRENDAMIENTO'],
            [
                'titulo' => 'Respuesta a Solicitud de Cotización por Arrendamiento de Espacios',
                'prefijo_cite' => 'MEFP/UCPP/ UCFCM/NE N°',
                'parametros_default' => [
                    'plazo_anticipo' => 'cinco (5) días hábiles',
                    'porcentaje_anticipo' => 20,
                    'cuenta_anticipo_banco' => 'Banco Unión S.A.',
                    'cuenta_anticipo_numero' => '10000041434220',
                    'cuenta_anticipo_titular' => 'MEFP-UCPP-RECURSOS PROPIOS',
                    'plazo_saldo' => 'hasta diez (10) días calendario',
                    'porcentaje_saldo' => 80,
                    'porcentaje_garantia' => 20,
                    'cuenta_garantia_banco' => 'Banco Unión S.A.',
                    'cuenta_garantia_numero' => '10000041433686',
                    'cuenta_garantia_titular' => 'MEFP-UCPP-FONDO ROTATIVO',
                    'telefono' => '77240445',
                    'correo_electronico' => 'heidy.burgoa@economiayfinanzas.gob.bo',
                    'moscas' => 'RMRR/JLJC/HABB',
                ],
                'contenido_estatico' => [
                    'logo_url' => '/image/plantilla/logo-ucpp.jpg',
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => true,
                    'referencia_base' => 'RESPUESTA A SOLICITUD DE COTIZACIÓN POR ARRENDAMIENTO DE ESPACIOS',
                    'parrafo_agradecimiento' => 'Agradeciendo la consideración del Campo Ferial Chuquiago Marka para la realización de su evento, expresamos nuestra disposición para atender sus consultas y requerimientos, brindando la orientación y coordinación necesarias para la adecuada organización y desarrollo de la actividad.',
                    'normativa_reglamento' => 'Por otra parte, se hace conocer que la organización deberá desarrollar su evento de acuerdo a las disposiciones establecidas en el Reglamento Operativo del Campo Ferial Chuquiago Marka, particularmente a las previsiones contenidas en el Título II – Eventos y Participación, Capítulo VII – Régimen Técnico Operativo, así como en el Título IV – Régimen Sancionatorio, Reparación del Daño y Gestión de Cobranza, en lo que resulte aplicable.',
                    'despedida' => 'Sin otro particular, reitero a usted las seguridades de mi consideración y estima.',
                    'cargo_firmante' => 'Dirección General Ejecutiva',
                    'institucion_firmante' => 'Unidad de Coordinación de Programas y Proyectos (UCPP)',
                    'requisitos_legales_por_naturaleza' => [
                        'Persona Natural' => [
                            'titulo' => 'Para personas naturales:',
                            'inciso' => 'a)',
                            'requisitos' => [
                                'Cédula de identidad vigente en formato digital.',
                            ],
                        ],
                        'Persona natural o jurídica dedicada al comercio' => [
                            'titulo' => 'Para personas naturales o jurídicas dedicadas al comercio:',
                            'inciso' => 'b)',
                            'requisitos' => [
                                'Copia del Registro de Comercio emitido por el Servicio Plurinacional de Registro de Comercio (SEPREC) vigente.',
                                'Certificación Electrónica del Número de Identificación Tributaria (NIT).',
                                'Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.',
                                'Copia de cédula de identidad del representante legal y/o apoderado en formato digital.',
                            ],
                        ],
                        'Representación diplomática' => [
                            'titulo' => 'Para representaciones diplomáticas:',
                            'inciso' => 'c)',
                            'requisitos' => [
                                'Copia Credenciales emitidas por el Ministerio de Relaciones Exteriores del Estado Plurinacional de Bolivia.',
                                'Certificación Electrónica del Número de Identificación Tributaria (NIT), (cuando corresponda).',
                                'Copia de documento de identidad del representante diplomático.',
                            ],
                        ],
                        'Fundación y/o asociación' => [
                            'titulo' => 'Para fundaciones y/o asociaciones:',
                            'inciso' => 'd)',
                            'requisitos' => [
                                'Copia de Resolución de otorgación de personería jurídica.',
                                'Certificación Electrónica del Número de Identificación Tributaria (NIT).',
                                'Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.',
                                'Copia de cédula de identidad del representante legal y/o apoderado en formato digital.',
                            ],
                        ],
                        'Sociedad Civil' => [
                            'titulo' => 'Para sociedades civiles:',
                            'inciso' => 'e)',
                            'requisitos' => [
                                'Copia del Testimonio de constitución de la Sociedad Civil.',
                                'Certificación Electrónica del Número de Identificación Tributaria (NIT).',
                                'Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.',
                                'Copia de cédula de identidad del representante legal y/o apoderado en formato digital.',
                            ],
                        ],
                        'Otros solicitantes' => [
                            'titulo' => 'Para otros solicitantes (Entidades públicas, organismos, etc.):',
                            'inciso' => 'f)',
                            'requisitos' => [
                                'Copia de Cédula de Identidad de la Máxima Autoridad Ejecutiva (MAE) o delegado autorizado.',
                                'Copia de Resolución Ministerial, Decreto o documento de designación de la autoridad competente.',
                                'Certificación Presupuestaria de respaldo (cuando corresponda).',
                            ],
                        ],
                    ],
                ],
                'activo' => true,
            ]
        );

        PlantillaDocumento::updateOrCreate(
            ['codigo' => 'RESPUESTA_SERVICIOS_ADICIONALES'],
            [
                'titulo' => 'Respuesta a Solicitud de Cotización Servicios Adicionales',
                'prefijo_cite' => 'MEFP/UCPP/ UCFCM/NE N°',
                'parametros_default' => [
                    'plazo_anticipo' => 'cinco (5) días hábiles',
                    'porcentaje_pago_total' => 100,
                    'cuenta_pago_banco' => 'Banco Unión S.A.',
                    'cuenta_pago_numero' => '10000041434220',
                    'cuenta_pago_titular' => 'MEFP-UCPP-RECURSOS PROPIOS',
                    'porcentaje_garantia' => 10,
                    'cuenta_garantia_banco' => 'Banco Unión S.A.',
                    'cuenta_garantia_numero' => '10000041433686',
                    'cuenta_garantia_titular' => 'MEFP-UCPP-FONDO ROTATIVO',
                    'telefono' => '77240445',
                    'correo_electronico' => 'heidy.burgoa@economiayfinanzas.gob.bo',
                    'moscas' => 'RMRR/JLJC/HABB',
                ],
                'contenido_estatico' => [
                    'logo_url' => '/image/plantilla/logo-ucpp.jpg',
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => true,
                    'referencia_base' => 'RESPUESTA A SOLICITUD DE COTIZACIÓN SERVICIOS ADICIONALES',
                    'parrafo_intro' => 'A tiempo de saludarlo con la mayor atención, habiéndose recibido su nota de solicitud de cotización de servicios adicionales para el alquiler del',
                    'parrafo_formalizacion' => 'Para efectos de formalizar el arrendamiento de los servicios adicionales requeridos, deberá efectuar dentro del plazo de',
                    'parrafo_orden_servicios' => 'Para efectos de la elaboración y suscripción de la Orden de Servicios Adicionales, deberá remitirse la documentación que corresponda de acuerdo con la naturaleza jurídica del solicitante, conforme al siguiente detalle:',
                    'despedida' => 'Sin otro particular, reitero a usted las seguridades de mi consideración y estima.',
                    'cargo_firmante' => 'Dirección General Ejecutiva',
                    'institucion_firmante' => 'Unidad de Coordinación de Programas y Proyectos (UCPP)',
                    'requisitos_legales_por_naturaleza' => [
                        'Persona Natural' => [
                            'titulo' => 'Para personas naturales:',
                            'inciso' => 'a)',
                            'requisitos' => [
                                'Cédula de identidad vigente en formato digital.',
                            ],
                        ],
                        'Persona natural o jurídica dedicada al comercio' => [
                            'titulo' => 'Para personas naturales o jurídicas dedicadas al comercio:',
                            'inciso' => 'b)',
                            'requisitos' => [
                                'Copia del Registro de Comercio emitido por el Servicio Plurinacional de Registro de Comercio (SEPREC) vigente.',
                                'Certificación Electrónica del Número de Identificación Tributaria (NIT).',
                                'Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.',
                                'Copia de cédula de identidad del representante legal y/o apoderado en formato digital.',
                            ],
                        ],
                        'Representación diplomática' => [
                            'titulo' => 'Para representaciones diplomáticas:',
                            'inciso' => 'c)',
                            'requisitos' => [
                                'Copia Credenciales emitidas por el Ministerio de Relaciones Exteriores del Estado Plurinacional de Bolivia.',
                                'Certificación Electrónica del Número de Identificación Tributaria (NIT), (cuando corresponda).',
                                'Copia de documento de identidad del representante diplomático.',
                            ],
                        ],
                        'Fundación y/o asociación' => [
                            'titulo' => 'Para fundaciones y/o asociaciones:',
                            'inciso' => 'd)',
                            'requisitos' => [
                                'Copia de Resolución de otorgación de personería jurídica.',
                                'Certificación Electrónica del Número de Identificación Tributaria (NIT).',
                                'Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.',
                                'Copia de cédula de identidad del representante legal y/o apoderado en formato digital.',
                            ],
                        ],
                        'Sociedad Civil' => [
                            'titulo' => 'Para sociedades civiles:',
                            'inciso' => 'e)',
                            'requisitos' => [
                                'Copia del Testimonio de constitución de la Sociedad Civil.',
                                'Certificación Electrónica del Número de Identificación Tributaria (NIT).',
                                'Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.',
                                'Copia de cédula de identidad del representante legal y/o apoderado en formato digital.',
                            ],
                        ],
                        'Otros solicitantes' => [
                            'titulo' => 'Para otros solicitantes (Entidades públicas, organismos, etc.):',
                            'inciso' => 'f)',
                            'requisitos' => [
                                'Copia de Cédula de Identidad de la Máxima Autoridad Ejecutiva (MAE) o delegado autorizado.',
                                'Copia de Resolución Ministerial, Decreto o documento de designación de la autoridad competente.',
                                'Certificación Presupuestaria de respaldo (cuando corresponda).',
                            ],
                        ],
                    ],
                ],
                'activo' => true,
            ]
        );
        PlantillaDocumento::updateOrCreate(
            ['codigo' => 'VERIFICACION_HABILITACION'],
            [
                'titulo' => 'FORMULARIO DE VERIFICACIÓN DE HABILITACIÓN / INHABILITACIÓN DEL ARRENDATARIO',
                'prefijo_cite' => 'FORM-VH',
                'parametros_default' => [
                    'requiere_justificacion_si_observado' => true,
                    'requiere_justificacion_si_inhabilitado' => true,
                ],
                'contenido_estatico' => [
                    'tipo_estructura' => 'formulario_verificacion',
                    'logo_url' => '/image/plantilla/logo-ucpp-oficial.png',
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => true,
                    'subtitulo_institucional' => 'CAMPO FERIAL CHUQUIAGO MARKA',
                    'titulo_formulario' => 'FORMULARIO DE VERIFICACIÓN DE HABILITACIÓN / INHABILITACIÓN DEL ARRENDATARIO',
                    'finalidad' => 'Dejar constancia de la verificación previa efectuada por el Ejecutivo Comercial respecto a la habilitación del solicitante y del evento, conforme a los criterios establecidos en el Reglamento Operativo del Campo Ferial Chuquiago Marka.',
                    'criterios_verificacion' => [
                        'Existe disponibilidad de espacios en las fechas requeridas.',
                        'Existen deudas y/o compromisos pendientes con la UCPP a nombre del solicitante o por la denominación del evento que se pretende realizar.',
                        'El evento y/o el solicitante se encuentra inhabilitado para la realización de eventos en el Campo Ferial Chuquiago Marka.',
                        'La naturaleza del evento es compatible con la funcionalidad, imagen y estándares de preservación del Campo Ferial Chuquiago Marka.',
                    ],
                    'opciones_resultado' => [
                        [
                            'codigo' => 'HABILITADO',
                            'texto' => 'HABILITADO PARA CONTINUAR CON EL PROCESO DE COTIZACIÓN / ARRENDAMIENTO',
                        ],
                        [
                            'codigo' => 'INHABILITADO',
                            'texto' => 'INHABILITADO PARA CONTINUAR CON EL PROCESO',
                        ],
                        [
                            'codigo' => 'OBSERVADO',
                            'texto' => 'OBSERVADO – REQUIERE ACLARACIÓN, SUBSANACIÓN O VERIFICACIÓN COMPLEMENTARIA',
                        ],
                    ],
                    'nota_legal' => 'La habilitación consignada en el presente formulario constituye una verificación previa para la continuidad del trámite y no implica reserva definitiva del espacio, aprobación del evento ni perfeccionamiento de la relación contractual. Cualquier incumplimiento o antecedente identificado posteriormente podrá dar lugar a la revisión de la habilitación, conforme al Reglamento Operativo y demás normativa aplicable.',
                ],
                'activo' => true,
            ]
        );
        // 4. NOTA INTERNA: REMISIÓN DE DEPÓSITO Y SOLICITUD DE EMISIÓN DE FACTURA
        PlantillaDocumento::updateOrCreate(
            ['codigo' => 'EMISION_FACTURA'],
            [
                'titulo' => 'Nota Interna - Remisión de Depósito y Emisión de Factura',
                'prefijo_cite' => 'MEFP/UCPP/UCFCM/NI Nº',
                'activo' => true,
                'parametros_default' => [
                    'cite' => '0683',
                    'destinatario_nombre' => 'Humberto Nina Apaza',
                    'destinatario_cargo_institucion' => 'JEFE DE LA UNIDAD ADMINISTRATIVA FINANCIERA',
                    'via_personas' => [
                        [
                            'nombre' => 'Riery Mauricio Rodríguez Reynal',
                            'cargo' => 'JEFE DE LA UNIDAD CAMPO FERIAL CHUQUIAGO MARKA',
                        ],
                        [
                            'nombre' => 'José Luis Justiniano Castro',
                            'cargo' => 'ENCARGADO DE COMERCIALIZACIÓN Y VENTAS',
                        ],
                    ],
                    'remitente_nombre' => 'Heidy Alicia Burgoa Beltrán',
                    'remitente_cargo' => 'PROFESIONAL EN COMERCIALIZACIÓN Y VENTAS',
                    'hoja_ruta' => '2026-45040-R',
                    'moscas' => 'HNA/RMRR/JLJC/HABB',
                    'adjuntos' => 'Adj. Boucher de Deposito Bancario',
                    'copia' => 'CC: Arch',
                ],
                'contenido_estatico' => [
                    'tipo_estructura' => 'emision_factura',
                    'logo_url' => '/image/plantilla/logo-ucpp-oficial.png',
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => true,
                    'titulo_superior' => 'UNIDAD DE COORDINACIÓN DE PROGRAMAS Y PROYECTOS',
                    'subtitulo_documento' => 'NOTA INTERNA',
                    'referencia_titulo' => 'REMISIÓN DE DEPÓSITO Y SOLICITUD DE EMISIÓN DE FACTURA',
                    'parrafo_intro' => 'Mediante la presente, me dirijo a usted, en cumplimiento del Reglamento Operativo del Campo Ferial Chuquiago Marka, con el propósito de remitir los comprobantes de depósitos bancarios correspondientes al evento de referencia',
                    'parrafo_factura' => 'Asimismo, se le solicita la emisión de factura según el siguiente detalle:',
                    'formula_cierre' => 'Es cuanto se informa para fines consiguientes.',
                ],
            ]
        );

        PlantillaDocumento::updateOrCreate(
            ['codigo' => 'ACTA_REUNION_OPERATIVA'],
            [
                'titulo' => 'Acta de Reunión Operativa',
                'prefijo_cite' => '',
                'activo' => true,
                'parametros_default' => [
                    'lugar_default' => 'CFCM',
                    'nota_horarios' => '(*) HORARIOS APROXIMADOS',
                ],
                'contenido_estatico' => [
                    'tipo_estructura' => 'acta_reunion_operativa',
                    'logo_url' => '/image/plantilla/logo-ucpp-oficial.png',
                    'logo_secundario_url' => '/image/plantilla/logo-cfchm-oficial.jpg',
                    'doble_logo' => true,
                    'mostrar_fondo_agua' => false,
                    'mostrar_pie_pagina' => false,
                    'titulo_superior' => 'UNIDAD CAMPO FERIAL CHUQUIAGO MARKA',
                    'subtitulo_documento' => 'ACTA DE REUNIÓN OPERATIVA',
                ],
            ]
        );
    }
}
