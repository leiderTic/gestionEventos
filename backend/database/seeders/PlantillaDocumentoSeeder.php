<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PlantillaDocumento;

class PlantillaDocumentoSeeder extends Seeder
{
    /**
     * Textos de las notas de respuesta a cotización (contenido_estatico, editables en el diseñador).
     * Marcas: {clave} dato del documento, **negrita**, [tramo opcional] (frontend utils/textoPlantilla.js).
     * Por ahora Arrendamiento y Servicios Adicionales comparten el mismo texto.
     */
    public const TEXTOS_NOTA_RESPUESTA = [
        'referencia' => 'RESPUESTA A SOLICITUD DE COTIZACIÓN POR ARRENDAMIENTO DE AMBIENTES[ - {evento_nombre_mayusculas}]',
        'saludo' => 'De mi consideración:',
        'parrafo_agradecimiento' => 'Agradeciendo la consideración del Campo Ferial Chuquiago Marka para la realización de su evento, expresamos nuestra disposición para atender sus consultas y requerimientos, brindando la orientación y coordinación necesarias para la adecuada organización y desarrollo de la actividad.',
        'parrafo_disponibilidad' => 'Al respecto, de acuerdo a su solicitud[ de fecha **{del_texto}**], le informamos que la(s) fecha(s) solicitada(s) {prefijo_del}**{fechas_evento_texto}** (montaje el **{fecha_montaje_texto}** y desmontaje el **{fecha_desmontaje_texto}**) se encuentra(n) disponible(s) para el desarrollo de su evento **{evento_nombre}**, a realizarse en el **{espacios_texto}** para lo cual se adjunta la cotización respectiva.',
        'parrafo_formalizacion' => 'Para efectos de formalizar el arrendamiento y proceder con la reserva de la(s) fecha(s) solicitada(s), deberá efectuar, dentro del plazo de **{plazo}** computables a partir de la recepción de la presente:',
        'inciso_anticipo' => '**A. Servicio de arrendamiento:** Depósito bancario original o comprobante de transferencia electrónica por el **{porcentaje_anticipo}% del monto total cotizado** de arrendamiento por concepto de **ANTICIPO** a la Cuenta corriente fiscal del {cuenta_anticipo_banco} N° {cuenta_anticipo_numero} “{cuenta_anticipo_titular}”, consignando en la glosa el nombre de su evento.',
        'inciso_documentacion' => '**B. Documentación legal:** Se deberá remitir la siguiente documentación para la elaboración y suscripción del documento contractual, de acuerdo con la naturaleza jurídica del solicitante, conforme al siguiente detalle:',
        'inciso_facturacion' => '**C. Datos para la facturación:** Indicar el nombre del contribuyente o razón social y el Número de Identificación Tributaria (NIT) para la emisión de la correspondiente factura.',
        'parrafo_saldo' => 'Asimismo, para la realización del evento deberá efectuar, **{plazo_saldo}** antes de la fecha programada para el inicio del evento:',
        'inciso_saldo' => '**A) Servicio de arrendamiento:** Depósito bancario original o comprobante de transferencia electrónica del **{porcentaje_saldo}% del monto total cotizado** de arrendamiento, por concepto del **SALDO** restante a la Cuenta Corriente Fiscal del {cuenta_anticipo_banco} N° {cuenta_anticipo_numero} “{cuenta_anticipo_titular}”, consignando en la glosa el nombre de su evento, a fin de contar con el pago del 100% del costo total del servicio.',
        'inciso_garantia' => '**B) Garantía:** Depósito bancario original o comprobante de transferencia electrónica correspondiente al **{porcentaje_garantia}% del monto total cotizado** de arrendamiento, por concepto de **GARANTÍA**, a la Cuenta Corriente Fiscal del {cuenta_garantia_banco} N° {cuenta_garantia_numero} “{cuenta_garantia_titular}”, consignando en la glosa el nombre de su evento. Este pago no forma parte del anticipo señalado precedentemente.',
        'canales_intro' => 'Para la coordinación de los aspectos operativos y administrativos relacionados con el desarrollo del evento, se encuentran habilitados los siguientes canales oficiales:',
        'despedida' => 'Sin otro particular, reitero a usted las seguridades de mi consideración y estima.',
        'formula_cierre' => 'Atentamente,',
        'pie_adjuntos' => "Adj: Cotización\ncc.: Arch",
    ];

    /** Textos de la nota de respuesta de Servicios Adicionales (formato oficial 4B): pago total y garantía en viñetas. */
    public const TEXTOS_NOTA_SERVICIOS = [
        'referencia' => 'RESPUESTA A SOLICITUD DE COTIZACIÓN SERVICIOS ADICIONALES',
        'saludo' => 'De mi consideración,',
        'parrafo_solicitud' => 'A tiempo de saludarlo con la mayor atención, habiéndose recibido su nota de solicitud de cotización de servicios adicionales para el alquiler del **{espacios_texto}** {fechas_evento_texto}, adjunto a la presente se remite la cotización correspondiente.',
        'parrafo_formalizacion' => 'Para efectos de formalizar el arrendamiento de los servicios adicionales requeridos, deberá efectuar dentro del plazo de {plazo} computables a partir de la recepción de la presente:',
        'vineta_pago' => 'Depósito bancario original o comprobante de transferencia electrónica por el total del arrendamiento de los servicios adicionales a la Cuenta corriente fiscal del **{cuenta_pago_banco} N° {cuenta_pago_numero} “{cuenta_pago_titular}”,** consignando en la glosa “SERVICIOS ADICIONALES – {evento_nombre_mayusculas}”.',
        'vineta_garantia' => 'Depósito bancario original o comprobante de transferencia electrónica correspondiente al {porcentaje_garantia}% del monto total cotizado, por concepto de **GARANTÍA**, a la Cuenta Corriente Fiscal del **{cuenta_garantia_banco} N° {cuenta_garantia_numero} “{cuenta_garantia_titular}”**, consignando en la glosa “SERVICIOS ADICIONALES – {evento_nombre_mayusculas}”. Este pago no forma parte del anticipo señalado precedentemente.',
        'parrafo_documentacion' => 'Para efectos de la elaboración y suscripción de la Orden de Servicios Adicionales, deberá remitirse la documentación que corresponda de acuerdo con la naturaleza jurídica del solicitante, conforme al siguiente detalle:',
        'canales_intro' => self::TEXTOS_NOTA_RESPUESTA['canales_intro'],
        'despedida' => self::TEXTOS_NOTA_RESPUESTA['despedida'],
        'formula_cierre' => self::TEXTOS_NOTA_RESPUESTA['formula_cierre'],
        'pie_adjuntos' => self::TEXTOS_NOTA_RESPUESTA['pie_adjuntos'],
    ];

    /**
     * Contenido fijo del Acta de Reunión Operativa (formato oficial 6): márgenes propios de su hoja, títulos de
     * sección, rótulos de la información general, temas de la agenda, actividades y filas de firma. Se edita solo
     * en el diseñador. Los `codigo` de rótulos, temas y actividades son llaves estables que usan las reglas de
     * precarga del formulario; el diseñador edita el texto, no el código.
     */
    public const ESTRUCTURA_ACTA = [
        // cm; "encabezado" es la distancia del borde superior a los logos
        'margenes' => ['superior' => 1.75, 'inferior' => 1.27, 'izquierdo' => 1.27, 'derecho' => 1.27, 'encabezado' => 0.45],
        'titulo_info_general' => 'I. INFORMACIÓN GENERAL:',
        'filas_info_general' => [
            ['codigo' => 'nombre_evento', 'etiqueta' => 'Nombre del evento'],
            ['codigo' => 'tipo_evento', 'etiqueta' => 'Tipo de Evento'],
            ['codigo' => 'fecha_evento', 'etiqueta' => 'Fecha del Evento'],
            ['codigo' => 'lugar_evento', 'etiqueta' => 'Lugar del Evento'],
            ['codigo' => 'organizador', 'etiqueta' => 'Nombre del Organizador de Evento'],
            ['codigo' => 'contacto_evento', 'etiqueta' => 'Contacto Evento'],
        ],
        'titulo_agenda' => 'II. TEMAS CONSIDERADOS / ORDEN DEL DÍA / AGENDA:',
        'temas_agenda' => [
            ['texto' => 'Especificaciones de tiempo de montaje y desmontaje.'],
            ['texto' => 'Planimetría y distribución de espacios (en caso de incluir armado de panelería o escenarios, definir la fecha límite de remisión de la información).'],
            ['texto' => 'Servicios adicionales y espacios de publicidad, si corresponde.'],
            ['texto' => 'Servicios contratados de terceros, durante el montaje, desarrollo y desmontaje, para apoyo logístico.'],
            ['texto' => 'Coordinar la ubicación de alimentos y bebidas para su expendio, si corresponde.'],
            ['texto' => 'Coordinar el servicio de limpieza y recojo de basura del evento incluyendo las etapas de montaje y desmontaje.'],
            ['texto' => 'Coordinar el servicio de seguridad física privada del evento, cuando corresponda.'],
            ['texto' => "Coordinar el servicio médico para primeros auxilios.\n- 1 a 1000 personas: Botiquín de primeros auxilios\n- 1001 a 2000 personas: 1 paramédico con equipo de emergencia\n- De 2001 personas en adelante: 1 paramédico, equipo de emergencia y 1 ambulancia debidamente equipada"],
            ['texto' => 'Descripción de puntos eléctricos:'],
            ['texto' => 'Especificaciones técnicas de energía eléctrica, sistemas de sonido, proyección de video e imagen, iluminación artística y cualquier otro requerimiento necesario.'],
            ['texto' => 'Autorización de cobertura del evento.'],
            ['texto' => 'Lista de placas de vehículos que serán autorizados para el ingreso al parqueo sin costo durante el evento incluyendo los días de montaje y desmontaje.'],
            ['texto' => 'Cumplimiento del Título II – Eventos y Participación; Capítulo VII Régimen Técnico Operativo del Reglamento Operativo del Campo Ferial Chuquiago Marka y del Título IV Régimen Sancionatorio, Reparación del Daño y Gestión de Cobranza y Protocolo de Ingreso, Montaje y Desmontaje Campo Ferial Chuquiago Marka **(se remitirá de forma digital)**.'],
            ['texto' => 'Otros temas de acuerdo al presente reglamento y la logística propia del evento.'],
        ],
        'titulo_condiciones' => 'III. CUMPLIMIENTO DE CONDICIONES',
        'actividades_condiciones' => [
            ['codigo' => 'ENTREGA_AMBIENTES', 'nombre' => 'Entrega de ambientes'],
            ['codigo' => 'MONTAJE', 'nombre' => 'Montaje (*)'],
            ['codigo' => 'INGRESO_ORGANIZADORES', 'nombre' => 'Ingreso y salida de organizadores el día del evento (*)'],
            ['codigo' => 'INGRESO_PUBLICO', 'nombre' => 'Ingreso y salida del público el día del evento (*)'],
            ['codigo' => 'DESARROLLO_EVENTO', 'nombre' => 'Desarrollo del evento (*)'],
            ['codigo' => 'DESMONTAJE', 'nombre' => 'Desmontaje (*)'],
            ['codigo' => 'DEVOLUCION', 'nombre' => 'Devolución'],
        ],
        'titulo_firmas_organizador' => 'Organizador:',
        'titulo_firmas_cfcm' => 'Personal Campo Ferial Chuquiago Marka:',
    ];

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
                ],
                'contenido_estatico' => [
                    'tipo_estructura' => 'arrendamiento',
                    'logo_url' => '/image/plantilla/logo-ucpp.jpg',
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => true,
                    'pie_logo_izquierdo_url' => '/image/plantilla/logo-mefp.png',
                    'pie_logo_derecho_url' => '/image/plantilla/info-oficina.png',
                    ...self::TEXTOS_NOTA_RESPUESTA,
                    'normativa_reglamento' => 'Por otra parte, se hace conocer que la organización deberá desarrollar su evento de acuerdo a las disposiciones establecidas en el Reglamento Operativo del Campo Ferial Chuquiago Marka, particularmente a las previsiones contenidas en el Título II – Eventos y Participación, Capítulo VII – Régimen Técnico Operativo, así como en el Título IV – Régimen Sancionatorio, Reparación del Daño y Gestión de Cobranza, en lo que resulte aplicable.',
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
                    'plazo_formalizacion_dias' => 3,
                    'porcentaje_pago_total' => 100,
                    'cuenta_pago_banco' => 'Banco Unión S.A.',
                    'cuenta_pago_numero' => '10000041434220',
                    'cuenta_pago_titular' => 'MEFP-UCPP-RECURSOS PROPIOS',
                    'porcentaje_garantia' => 10,
                    'cuenta_garantia_banco' => 'Banco Unión S.A.',
                    'cuenta_garantia_numero' => '10000041433686',
                    'cuenta_garantia_titular' => 'MEFP-UCPP-FONDO ROTATIVO',
                ],
                'contenido_estatico' => [
                    'tipo_estructura' => 'servicios',
                    'logo_url' => '/image/plantilla/logo-ucpp.jpg',
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => true,
                    'pie_logo_izquierdo_url' => '/image/plantilla/logo-mefp.png',
                    'pie_logo_derecho_url' => '/image/plantilla/info-oficina.png',
                    ...self::TEXTOS_NOTA_SERVICIOS,
                ],
                'activo' => true,
            ]
        );
        PlantillaDocumento::updateOrCreate(
            ['codigo' => 'VERIFICACION_HABILITACION'],
            [
                'titulo' => 'FORMULARIO DE VERIFICACIÓN DE HABILITACIÓN / INHABILITACIÓN DEL ARRENDATARIO',
                'prefijo_cite' => 'FORM-VH',
                'parametros_default' => [],
                'contenido_estatico' => [
                    'tipo_estructura' => 'formulario_verificacion',
                    'logo_url' => '/image/plantilla/logo-ucpp-oficial.png',
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => true,
                    'pie_logo_izquierdo_url' => '/image/plantilla/logo-mefp.png',
                    'pie_logo_derecho_url' => '/image/plantilla/info-oficina.png',
                    'subtitulo_institucional' => 'CAMPO FERIAL CHUQUIAGO MARKA',
                    'titulo_formulario' => 'FORMULARIO DE VERIFICACIÓN DE HABILITACIÓN / INHABILITACIÓN DEL ARRENDATARIO',
                    'finalidad' => 'Dejar constancia de la verificación previa efectuada por el Ejecutivo Comercial respecto a la habilitación del solicitante y del evento, conforme a los criterios establecidos en el Reglamento Operativo del Campo Ferial Chuquiago Marka.',
                    'criterios_verificacion' => [
                        'Existe disponibilidad de espacios en las fechas requeridas.',
                        'Existen deudas y/o compromisos pendientes con la UCPP a nombre del solicitante o por la denominación del evento que se pretende realizar.',
                        'El evento y/o el solicitante se encuentra inhabilitado para la realización de eventos en el Campo Ferial Chuquiago Marka.',
                        'La naturaleza del evento es compatible con la funcionalidad, imagen y estándares de preservación del Campo Ferial Chuquiago Marka.',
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
                'parametros_default' => [],
                'contenido_estatico' => [
                    'tipo_estructura' => 'emision_factura',
                    'logo_url' => '/image/plantilla/logo-ucpp-oficial.png',
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => true,
                    'pie_logo_izquierdo_url' => '/image/plantilla/logo-mefp.png',
                    'pie_logo_derecho_url' => '/image/plantilla/info-oficina.png',
                    'titulo_superior' => 'UNIDAD DE COORDINACIÓN DE PROGRAMAS Y PROYECTOS',
                    'subtitulo_documento' => 'NOTA INTERNA',
                    'referencia_titulo' => 'REMISIÓN DE DEPÓSITO Y SOLICITUD DE EMISIÓN DE FACTURA',
                    'parrafo_intro' => 'Mediante la presente, me dirijo a usted, en cumplimiento del Reglamento Operativo del Campo Ferial Chuquiago Marka, con el propósito de remitir los comprobantes de depósitos bancarios correspondientes al evento de referencia',
                    'parrafo_factura' => 'Asimismo, se le solicita la emisión de factura según el siguiente detalle:',
                    'formula_cierre' => 'Es cuanto se informa para fines consiguientes.',
                    'columna_banco' => 'BANCO UNION',
                    'adjuntos' => 'Adj. Boucher de Deposito Bancario',
                    'copia' => 'CC: Arch',
                ],
            ]
        );

        PlantillaDocumento::updateOrCreate(
            ['codigo' => 'ACTA_REUNION_OPERATIVA'],
            [
                'titulo' => 'Acta de Reunión Operativa',
                'prefijo_cite' => '',
                'activo' => true,
                'parametros_default' => [],
                'contenido_estatico' => [
                    'tipo_estructura' => 'acta_reunion_operativa',
                    'logo_url' => '/image/plantilla/logo-ministerio.png',
                    'logos_adicionales' => ['/image/plantilla/logo-ucpp-nuevo.png', '/image/plantilla/logo-cfchm-nuevo.png'],
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => true,
                    'pie_logo_izquierdo_url' => '/image/plantilla/logo-mefp.png',
                    'pie_logo_derecho_url' => '/image/plantilla/info-oficina.png',
                    'mostrar_pie_pagina' => false,
                    'titulo_superior' => 'UNIDAD CAMPO FERIAL CHUQUIAGO MARKA',
                    'subtitulo_documento' => 'ACTA DE REUNIÓN OPERATIVA',
                    'lugar_default' => 'CFCM',
                    'nota_horarios' => '(*) HORARIOS APROXIMADOS',
                    ...self::ESTRUCTURA_ACTA,
                ],
            ]
        );
    }
}
