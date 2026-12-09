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

    /**
     * Contenido fijo del Informe de Inicio (formato oficial 8, se entrega en Word: formato_salida = docx). Márgenes del
     * Word oficial. Los textos admiten las marcas de utils/textoPlantilla.js; los datos los llena el formulario.
     * `filas_resumen` es el cuadro del evento: `codigo` es la llave estable que usan las reglas de llenado, el
     * diseñador edita `etiqueta` y `parrafos` (cada fila es una celda con uno o más párrafos).
     */
    public const ESTRUCTURA_INFORME_INICIO = [
        // cm; "encabezado" es la distancia del borde superior a los logos
        'margenes' => ['superior' => 3.25, 'inferior' => 4.01, 'izquierdo' => 2.54, 'derecho' => 2.54, 'encabezado' => 0.75],
        'titulo_superior' => 'UNIDAD DE COORDINACIÓN DE PROGRAMAS Y PROYECTOS',
        'subtitulo_documento' => 'INFORME',
        'referencia' => 'INFORME DE INICIO: {evento_nombre_mayusculas}',
        'saludo' => 'De mi consideración:',
        'parrafo_intro' => 'Tengo el agrado de dirigirme a su autoridad, para remitir el informe de inicio del evento: **{evento_nombre_mayusculas}.**',
        'titulo_antecedentes' => '1. ANTECEDENTES',
        'antecedentes' => [
            'El Ministerio de Economía y Finanzas Públicas, mediante Resolución Ministerial N° 757 en fecha 13 de septiembre de 2013, autoriza a la Unidad de Coordinación de Programas y Proyectos, la responsabilidad de la implementación técnica, administrativa y legal del Campo Ferial Chuquiago Marka, encomienda la administración transitoria del Campo Ferial Chuquiago Marka e instruye al Director General Ejecutivo de la Unidad de Coordinación de Programas y Proyectos, ejercer la representación legal e institucional del Campo Ferial Chuquiago Marka, quedando autorizado a suscribir convenios, contratos y cualquier otro tipo de documento, así como la emisión de Resoluciones Administrativas inherentes administración del Campo Ferial.',
            'La Resolución Administrativa MEFP/UCPP/DGE/AJ/RESADM N° 0016/2026 del 13 de marzo de 2026, emitida por la Dirección General Ejecutiva de la Unidad de Coordinación de Programas y Proyectos, aprueba el tarifario de servicios de arrendamiento de las instalaciones y otros espacios del Campo Ferial Chuquiago Marka, en tanto que el Reglamento Operativo del Campo Ferial Chuquiago Marka se encuentra normado por la Resolución Administrativa, MEFP/UCPP/DGE/AJ/RESADM N° 0013/2026 del 13 de marzo de 2026, Resolución Administrativa, MEFP/UCPP/DGE/AJ/RESADM N° 0027/2026 del 13 de mayo de 2026 y Resolución Administrativa, MEFP/UCPP/DGE/AJ/RESADM N° 0030/2026 del 17 de junio de 2026.',
        ],
        'titulo_desarrollo' => '2. DESARROLLO',
        'desarrollo_solicitud' => 'En fecha {fecha_solicitud_texto}, mediante nota {solicitante} solicita la cotización del evento de referencia a desarrollarse el {fechas_evento_texto} en el {espacios_texto}.',
        'desarrollo_respuesta' => 'En respuesta se remite la nota {cite_respuesta} y cotización {codigo_cotizacion}, ambas de fecha {fecha_respuesta_texto}, por un monto de **Bs{monto_total} ({monto_total_literal})** correspondiente al arrendamiento del espacio solicitado.',
        'desarrollo_deposito' => 'Se recibe el depósito por **Bs{monto_pagado} ({monto_pagado_literal})** equivalente al **{porcentaje_pagado}% del monto total cotizado**, efectuado en fecha **{fecha_deposito_texto}**.',
        'titulo_tabla_depositos' => 'Depósitos Bancarios efectuados',
        'columnas_depositos' => ['N°', 'BANCO UNION', 'CONCEPTO', 'FECHA', 'N° DEPOSITO/ COMPROBANTE', 'MONTO Bs.'],
        'desarrollo_reunion' => 'En fecha {fecha_acta_texto}, se realiza la Reunión operativa, cuyos temas considerados se encuentran plasmados en el Acta de Reunión en cumplimiento del Reglamento Operativo del Campo Ferial Chuquiago Marka.',
        'filas_resumen' => [
            ['codigo' => 'NOMBRE_EVENTO', 'etiqueta' => 'Nombre del evento:', 'parrafos' => ['**{evento_nombre_mayusculas}**']],
            ['codigo' => 'FECHA_EVENTO', 'etiqueta' => 'Fecha del evento:', 'parrafos' => ['{fechas_evento_texto}']],
            ['codigo' => 'ESPACIOS', 'etiqueta' => 'Espacio(s) a arrendar', 'parrafos' => ['{espacios_texto}']],
            ['codigo' => 'HORARIO_EVENTO', 'etiqueta' => 'Horario del evento:', 'parrafos' => ['De Hrs. {hora_evento_inicio} a Hrs. {hora_evento_fin}']],
            ['codigo' => 'MONTO_ARRENDAMIENTO', 'etiqueta' => 'Monto de arrendamiento:', 'parrafos' => ['El monto establecido para el arrendamiento es de Bs. {monto_total} ({monto_total_literal}).']],
            ['codigo' => 'MONTO_GARANTIA', 'etiqueta' => 'Monto de la garantía:', 'parrafos' => ['El monto de la garantía es de Bs. {monto_garantia} ({monto_garantia_literal}) equivalente al {porcentaje_garantia}% del costo del servicio cotizado, depositados a la Cuenta Corriente Fiscal N° {cuenta_garantia_numero} {cuenta_garantia_titular}. (Ver cuadro de depósitos bancarios efectuados).']],
            ['codigo' => 'DETALLE_PAGO', 'etiqueta' => 'Detalle del pago por arrendamiento', 'parrafos' => ['Se realizó el pago por el arrendamiento del espacio. En consecuencia, se evidencia que se efectuó el pago total de Bs. {monto_pagado} ({monto_pagado_literal}) a la Cuenta Corriente Fiscal N° {cuenta_arrendamiento_numero} {cuenta_arrendamiento_titular}. (Ver cuadro de depósitos bancarios efectuados).']],
            ['codigo' => 'HORARIOS_ESPACIOS', 'etiqueta' => 'Horarios de Entrega, Montaje, Desmontaje y Devolución', 'parrafos' => [
                'En el marco del Reglamento Operativo del Campo Ferial Chuquiago Marka, se realizará la entrega de acuerdo a disponibilidad y devolución de espacios según detalle:',
                '**ENTREGA:** {entrega_texto}',
                '**MONTAJE:** {montaje_texto}',
                '**DESMONTAJE:** {desmontaje_texto}',
                '**DEVOLUCIÓN:** {devolucion_texto}',
                'El incumplimiento en el horario de devolución del(los) espacio(s) será sancionado con la multa establecida en el Contrato de Arrendamiento.',
            ]],
            ['codigo' => 'ARRENDATARIO', 'etiqueta' => 'Nombre del arrendatario:', 'parrafos' => ['{arrendatario_nombre}', 'CI. {arrendatario_ci}']],
            ['codigo' => 'LIMPIEZA', 'etiqueta' => 'Limpieza antes, durante, posterior al evento y mecanismos de bioseguridad.', 'parrafos' => ['El arrendatario se encargará de la limpieza de los ambientes arrendados, incluyendo los baños y áreas de circulación utilizados para el desarrollo del evento.']],
            ['codigo' => 'SEGURIDAD', 'etiqueta' => 'Servicio de Seguridad Física Privada', 'parrafos' => ['El servicio de seguridad física privada del evento se establece en el Acta de Reunión Operativa, según corresponda.']],
            ['codigo' => 'ASISTENCIA_MEDICA', 'etiqueta' => 'Servicios de asistencia médica', 'parrafos' => ['El servicio de atención médica de emergencia de acuerdo a las características del evento se establece en el Acta de Reunión Operativa.']],
            ['codigo' => 'PARQUEO', 'etiqueta' => 'Parqueo', 'parrafos' => ['Se otorgarán los espacios autorizados para uso de la organización del evento, el cobro de la entrada del parqueo a otros usuarios es de responsabilidad de la administración del Campo Ferial (el detalle de placas se enviará de forma previa al inicio del evento)']],
        ],
        'titulo_conclusiones' => '3. CONCLUSIONES',
        'conclusion' => 'A partir de los antecedentes y desarrollo expuestos, se concluye que corresponde proseguir con la elaboración del Contrato de Arrendamiento para el evento {evento_nombre_mayusculas} a desarrollarse el {fechas_evento_texto} en el {espacios_texto}, considerando que el arrendatario ha cumplido con las condiciones establecidas.',
        'conclusion_depositos' => 'En ese sentido, se evidencia que se efectuó el depósito de:',
        'titulo_recomendaciones' => '4. RECOMENDACIONES',
        'recomendacion' => 'En tal sentido, se recomienda: Derivar el presente informe al área de Asuntos Jurídicos para la elaboración del Contrato Administrativo de Arrendamiento y gestionar la correspondiente suscripción a la Dirección General Ejecutiva.',
        'recomendacion_contrato' => 'El documento contractual deberá ser emitido a nombre de {arrendatario_nombre} con CI. {arrendatario_ci}',
        'contacto' => ['Contacto: {contacto_nombre}', 'Celular: {contacto_celular}'],
        'formula_cierre' => 'Es cuanto se informa para fines consiguientes.',
        'hoja_ruta_texto' => 'HR. {hoja_ruta}',
        'adjuntos' => 'ADJ. Antecedentes',
        'copia' => 'CC.ARCH.',
    ];

    /**
     * Informe de Cierre (formato oficial 13, Word), último documento de Montaje y desmontaje. Mismo esquema del Informe
     * de Inicio: textos con marcas {clave} (las del expediente y las que se escriben en el formulario) y el cuadro
     * `filas_resumen` (`codigo` estable; la fila con `tabla` = servicios dibuja el cuadro de servicios adicionales).
     * `defecto_*` precargan los campos de texto del formulario (con los datos del expediente). Anexo 1 (fotos) se pega
     * en Word: solo sus títulos; Anexo 2 es la evaluación del cliente (`preguntas_evaluacion`, escala de calificación).
     */
    public const ESTRUCTURA_INFORME_CIERRE = [
        'margenes' => ['superior' => 3.25, 'inferior' => 4.01, 'izquierdo' => 2.54, 'derecho' => 2.54, 'encabezado' => 0.75],
        'titulo_superior' => 'UNIDAD DE COORDINACIÓN DE PROGRAMAS Y PROYECTOS',
        'subtitulo_documento' => 'INFORME',
        'referencia' => 'INFORME DE CIERRE: {evento_nombre_mayusculas}',
        'saludo' => 'De mi consideración:',
        'parrafo_intro' => 'Tengo el agrado de dirigirme a su autoridad, para remitir el informe de cierre del evento: **{evento_nombre_mayusculas}.**',
        'titulo_antecedentes' => '1. ANTECEDENTES',
        'antecedentes' => [
            self::ESTRUCTURA_INFORME_INICIO['antecedentes'][0],
            self::ESTRUCTURA_INFORME_INICIO['antecedentes'][1],
            'El Contrato de Servicio de Arrendamiento UCPP-CA N° {contrato_numero}, fue suscrito entre la Unidad de Coordinación de Programas y Proyectos y {arrendatario_nombre}, cuyo objeto es otorgar en arrendamiento el {espacios_texto} para la realización del evento **{evento_nombre_mayusculas}**.',
        ],
        'titulo_desarrollo' => '2. DESARROLLO',
        'desarrollo_solicitud' => 'En fecha {fecha_solicitud_texto}, mediante nota {solicitante} solicita la cotización del evento de referencia a desarrollarse el {fechas_evento_texto} en el {espacios_texto}.',
        'desarrollo_respuesta' => 'En respuesta se remite la nota {cite_respuesta} y cotización {codigo_cotizacion}, ambas de fecha {fecha_respuesta_texto}, por un monto de **Bs{monto_total} ({monto_total_literal})** correspondiente al arrendamiento del espacio solicitado.',
        'desarrollo_anticipo' => 'Se recibe el depósito por Bs{monto_anticipo} ({monto_anticipo_literal}) equivalente al **{porcentaje_anticipo}% del monto total cotizado**, efectuado en fecha **{fecha_anticipo_texto}**, correspondiente al anticipo por concepto de arrendamiento.',
        'desarrollo_saldo' => '[Finalmente, el solicitante en fecha {fecha_saldo_texto} efectúa el depósito de **Bs{monto_saldo} ({monto_saldo_literal})** por el saldo del arrendamiento.]',
        'desarrollo_garantia' => '[El depósito de **Bs{monto_garantia} ({monto_garantia_literal})** corresponde a la garantía.]',
        'titulo_tabla_depositos' => 'Depósitos Bancarios efectuados',
        'columnas_depositos' => ['N°', 'BANCO UNION', 'CONCEPTO', 'FECHA', 'N° DEPOSITO/ COMPROBANTE', 'MONTO Bs.'],
        'desarrollo_reunion' => 'En fecha {fecha_acta_texto}, se realiza la Reunión operativa, cuyos temas considerados se encuentran plasmados en el Acta de Reunión en cumplimiento del Reglamento Operativo del Campo Ferial Chuquiago Marka.',
        'desarrollo_informe_inicio' => 'En fecha {fecha_informe_inicio_texto}, se emite informe de inicio del evento de referencia, {cite_informe_inicio}, que se remite al Área de Asuntos Jurídicos con los documentos adjuntos para la elaboración del contrato del arrendamiento.',
        'desarrollo_contrato' => 'En fecha {fecha_contrato_texto}, se suscribió el Contrato de Servicios de Arrendamiento UCPP-CA N° {contrato_numero}, entre la Unidad de Coordinación de Programas y Proyectos y {arrendatario_nombre}, arrendatario.',
        'texto_caracteristicas' => 'Las características del evento fueron las siguientes:',
        'filas_resumen' => [
            ['codigo' => 'NOMBRE_EVENTO', 'etiqueta' => 'Nombre del evento', 'parrafos' => ['**{evento_nombre_mayusculas}**']],
            ['codigo' => 'FECHA_EVENTO', 'etiqueta' => 'Fecha del evento', 'parrafos' => ['{fechas_evento_texto}']],
            ['codigo' => 'HORARIO_EVENTO', 'etiqueta' => 'Horario del evento', 'parrafos' => ['{hora_evento_inicio} a {hora_evento_fin}']],
            ['codigo' => 'CONTRATO', 'etiqueta' => 'Datos del Contrato de arrendamiento', 'parrafos' => ['Contrato administrativo de arrendamiento UCPP-CA N° {contrato_numero}.']],
            ['codigo' => 'ESPACIOS', 'etiqueta' => 'Espacio(s) arrendado(s)', 'parrafos' => ['{espacios_texto}']],
            ['codigo' => 'SERVICIOS', 'etiqueta' => 'Servicios adicionales', 'tabla' => 'servicios',
                'parrafos' => ['Los organizadores realizaron la solicitud de Servicios Adicionales, detallados en el siguiente cuadro:'],
                'parrafos_sin_servicios' => ['No se solicitaron servicios adicionales.']],
            ['codigo' => 'PAGOS', 'etiqueta' => 'Detalle de pagos realizados por arrendamiento y servicios adicionales', 'parrafos' => [
                '**Bs{monto_tarifas} ({monto_tarifas_literal})** correspondiente al arrendamiento de espacios.',
                '[**Bs{monto_servicios} ({monto_servicios_literal})** correspondiente a los servicios adicionales.]',
                'Se logró generar un ingreso total de **Bs{monto_pagado} ({monto_pagado_literal})**, equivalente al {porcentaje_pagado}% del monto total, en favor de la Unidad de Coordinación de Programas y Proyectos.',
            ]],
            ['codigo' => 'MONTAJE', 'etiqueta' => 'Detalle de Montaje', 'parrafos' => ['{detalle_montaje}']],
            ['codigo' => 'DESMONTAJE', 'etiqueta' => 'Detalle de Desmontaje', 'parrafos' => ['{detalle_desmontaje}']],
            ['codigo' => 'ACTA_ENTREGA', 'etiqueta' => 'Acta de entrega', 'parrafos' => ['{detalle_acta_entrega}']],
            ['codigo' => 'ACTA_DEVOLUCION', 'etiqueta' => 'Acta de devolución de ambientes', 'parrafos' => ['{detalle_acta_devolucion}']],
            ['codigo' => 'EVALUACION_CALIDAD', 'etiqueta' => 'Evaluación de calidad (nivel técnico)', 'parrafos' => ['Anexo 1.']],
            ['codigo' => 'APORTE_PLAN', 'etiqueta' => 'Aporte al Plan Comercial', 'parrafos' => [
                'Indicador Comercial:',
                'El evento realizado corresponde a un cliente **{tipo_cliente}**.',
                'Indicador Financiero: **Bs{monto_pagado} ({monto_pagado_literal})**.',
            ]],
            ['codigo' => 'EVALUACION_SATISFACCION', 'etiqueta' => 'Evaluación de satisfacción', 'parrafos' => ['Anexo 2.']],
            ['codigo' => 'DANOS', 'etiqueta' => 'Cuantificación de daños y/o multas', 'parrafos' => ['{danos}']],
            ['codigo' => 'VISITANTES', 'etiqueta' => 'Cantidad de visitantes:', 'parrafos' => ['{cantidad_visitantes} visitantes']],
            ['codigo' => 'ORGANIZADORES', 'etiqueta' => 'Cantidad de expositores y/o organizadores:', 'parrafos' => ['{cantidad_organizadores} organizador(es) del evento.']],
        ],
        'columnas_servicios' => ['ACTIVO', 'CANTIDAD', 'DÍAS', 'TARIFA DIARIA', 'TOTAL Bs'],
        'texto_total_servicios' => 'TOTAL',
        'texto_cliente_nuevo' => 'nuevo',
        'texto_cliente_recurrente' => 'recurrente',
        'defecto_detalle_montaje' => 'El montaje se llevó a cabo en fecha {montaje_fecha_texto}, iniciando a Hrs. {montaje_hora_inicio}, la jornada se desarrolló de forma fluida, cumpliendo con todos los requerimientos técnicos y de seguridad sin presentarse contratiempos.',
        'defecto_detalle_desmontaje' => 'El desmontaje se llevó a cabo en fecha {desmontaje_fecha_texto} a partir de Hrs. {desmontaje_hora_inicio} y concluyeron a Hrs. {desmontaje_hora_fin}, reportando un cierre sin novedades ni incidentes.',
        'defecto_detalle_acta_entrega' => 'En fecha {fecha_acta_entrega_texto} mediante acta se hace entrega al arrendatario del espacio para la realización del evento. (Anexo respaldo fotográfico)',
        'defecto_detalle_acta_devolucion' => 'En fecha {fecha_acta_devolucion_texto} una vez realizada la verificación física, mediante acta de devolución de espacios, se deja establecido que el ARRENDATARIO hace la devolución de los ambientes sin observaciones. (Anexo respaldo fotográfico)',
        'defecto_danos' => 'No se evidencia daños a las instalaciones, fueron devueltas en las mismas condiciones en las que fueron entregadas.',
        'parrafo_garantia' => 'En este sentido, se solicita a la Unidad Administrativa Financiera, considerando que no se registraron daños, emitir el cheque por concepto de devolución de garantía, bajo el siguiente detalle:',
        'columnas_garantia' => ['NOMBRE', 'MONTO (Bs.)'],
        'titulo_conclusiones' => '3. CONCLUSIONES',
        'conclusion_intro' => 'Conforme a los antecedentes y acciones desarrolladas previamente, se concluye lo siguiente:',
        'conclusion' => 'Según las condiciones señaladas habiéndose cumplido con el pago por concepto de arrendamiento del {espacios_texto} para el desarrollo del evento **{evento_nombre_mayusculas}** se concluye:',
        'conclusiones' => [
            'El evento de referencia fue desarrollado en fecha {fechas_evento_texto}.',
            'El evento realizado generó un ingreso de **Bs{monto_pagado} ({monto_pagado_literal})** equivalente al {porcentaje_pagado}% del monto total de arrendamiento y de los servicios adicionales contratados, en favor de la Unidad de Coordinación de Programas y Proyectos.',
        ],
        'titulo_recomendaciones' => '4. RECOMENDACIONES. -',
        'recomendacion' => 'Por todo lo expuesto y habiendo finalizado el servicio sin observaciones, se da conformidad al cierre del evento **{evento_nombre_mayusculas}**, recomendando remitir el presente informe y sus antecedentes a la Unidad Administrativa Financiera de la Unidad de Coordinación de Programas y Proyectos, para:',
        'recomendaciones' => [
            'El respectivo registro y conciliación de ingresos.',
            'Devolución de la garantía por **Bs{monto_garantia} ({monto_garantia_literal})** a nombre de {arrendatario_nombre} con CI. {arrendatario_ci}.',
        ],
        'contacto' => ['Contacto: {contacto_nombre}', 'Celular: {contacto_celular}'],
        'formula_cierre' => 'Es cuanto se informa para fines consiguientes.',
        'hoja_ruta_texto' => 'HR: {hoja_ruta}',
        'adjuntos' => 'Adj. Documentos',
        'copia' => 'Cc.: Archivo',
        'anexo1_titulo' => 'ANEXO 1',
        'anexo1_entrega' => 'REGISTRO FOTOGRÁFICO ENTREGA DE AMBIENTE',
        'anexo1_devolucion' => 'REGISTRO FOTOGRÁFICO DEVOLUCIÓN DE AMBIENTE',
        'anexo2_titulo' => 'ANEXO II',
        'evaluacion_titulo' => 'EVALUACIÓN DE CALIDAD Y SATISFACCIÓN (USUARIOS)',
        'evaluacion_datos' => ['**CLIENTE:** {arrendatario_nombre}', '**EVENTO:** {evento_nombre_mayusculas}', '**FECHA:** DESDE {evento_desde} HASTA {evento_hasta}'],
        'columna_encargado' => 'Encargado del evento',
        'columna_promedio' => 'Promedio',
        'preguntas_evaluacion' => [
            ['codigo' => 'COORDINACION', 'texto' => '¿Cómo calificaría el proceso de coordinación y contratación del Campo Ferial?'],
            ['codigo' => 'ATENCION', 'texto' => '¿Cómo calificaría la atención brindada por los funcionarios del Campo Ferial durante el evento?'],
            ['codigo' => 'INFRAESTRUCTURA', 'texto' => 'Califique la infraestructura y servicios del Campo Ferial'],
            ['codigo' => 'SATISFACCION', 'texto' => 'Nivel de satisfacción general como cliente / organizador'],
            ['codigo' => 'VOLVERIA', 'texto' => '¿Volvería a organizar un evento en el Campo Ferial Chuquiago Marka?'],
        ],
        'escala_evaluacion' => ['minimo' => 1, 'maximo' => 5],
        'pregunta_sugerencias' => '¿Qué le hace falta al Campo Ferial?',
    ];

    /**
     * Documentos de Montaje y desmontaje (formatos oficiales 9, 10 y 11; se entregan en Word). Lo resaltado en amarillo
     * en el formato se escribe en el formulario, lo verde sale del expediente y lo demás es texto fijo (editable en
     * el diseñador y en el Word). Los textos admiten las marcas de utils/textoPlantilla.js.
     */
    public const ESTRUCTURA_LOGISTICA_EVENTO = [
        // cm; la tabla del formato ocupa casi todo el ancho de la hoja
        'margenes' => ['superior' => 4.25, 'inferior' => 2.25, 'izquierdo' => 1.55, 'derecho' => 1.55, 'encabezado' => 1.25],
        // Franja azul de borde a borde con el título en blanco (encabezado del Word)
        'banner_url' => '/image/plantilla/banner-logistica.png',
        'banner_titulo' => "LOGÍSTICA INTERNA\nDEL EVENTO",
        'titulo_documento' => 'LOGÍSTICA INTERNA DEL EVENTO N° {cite}/{anio}',
        'titulo_cliente' => 'DATOS DE CLIENTE',
        'filas_cliente' => [
            '**NOMBRE DE EVENTO:** {evento_nombre_mayusculas}',
            '**INSTITUCIÓN:** {institucion_nombre}',
            '**RESPONSABLE DE RECEPCIÓN:** {responsable_nombre}',
            '**CÉDULA DE IDENTIDAD:** {responsable_ci}',
        ],
        'titulo_evento' => 'DATOS DEL EVENTO',
        // Cada fila: uno o dos pares rótulo / valor (un par solo ocupa todo el ancho)
        'filas_evento' => [
            [['etiqueta' => 'AMBIENTE(S):', 'valor' => '{espacios_mayusculas}']],
            [['etiqueta' => 'FECHA Y HORARIO DEL EVENTO:', 'valor' => "{fecha_evento_texto}\nDe Hrs. {hora_evento_inicio} a Hrs. {hora_evento_fin}"], ['etiqueta' => 'REGISTRO Y DIFUSIÓN:', 'valor' => '{registro_difusion_texto}']],
            [['etiqueta' => 'FECHA DE MONTAJE:', 'valor' => '{montaje_texto}'], ['etiqueta' => 'FECHA DE DESMONTAJE:', 'valor' => '{desmontaje_texto}']],
            [['etiqueta' => 'HORARIO DE INGRESO ORGANIZADOR EL (LOS) DÍAS DEL EVENTO:', 'valor' => '{ingreso_organizadores_texto}'], ['etiqueta' => 'HORARIO DE SALIDA ORGANIZADORES EL (LOS) DÍA(S) DEL EVENTO:', 'valor' => '{salida_organizadores_texto}']],
            [['etiqueta' => 'HORARIO DE APERTURA DE PUERTAS AL PÚBLICO:', 'valor' => '{apertura_puertas_texto}'], ['etiqueta' => 'HORARIO DE CIERRE DE PUERTAS AL PÚBLICO:', 'valor' => '{cierre_puertas_texto}']],
            [['etiqueta' => 'PANELERÍA:', 'valor' => '{paneleria}'], ['etiqueta' => 'HORARIO DEL PARQUEO:', 'valor' => '{parqueo_texto}']],
        ],
        'texto_registro_si' => 'SI',
        'texto_registro_no' => 'NO',
        'titulo_instrucciones' => 'INSTRUCCIONES A LAS ÁREAS PARA LA PREPARACIÓN DEL EVENTO',
        // "{elementos}" se reemplaza por una línea por cada elemento con cantidad (texto_elemento)
        'areas' => [
            ['titulo' => 'A) ÁREA LOGÍSTICA', 'items' => [
                'REALIZAR LA ENTREGA DE LOS BAÑOS, CON LOS TACHOS DE BASURA CORRESPONDIENTES. BAÑO DE DAMAS Y VARONES.',
                '{elementos}',
                'SUPERVISAR EL MONTAJE Y DESMONTAJE.',
                'REVISAR QUE LOS **AMBIENTES ESTÉN LIMPIOS ANTES DE LA ENTREGA.**',
                'REGISTRAR PLACAS AUTORIZADAS DE PARQUEO',
                'REALIZAR EL ACTA DE ENTREGA DE AMBIENTES.',
            ]],
            ['titulo' => 'B) ÁREA DE SERVICIOS BÁSICOS Y PORTERÍA (ELECTRICISTA, PLOMERO)', 'items' => [
                'ANTES, DURANTE Y DESPUÉS VERIFICAR LAS CONEXIONES ELÉCTRICAS.',
                'ANTES, DURANTE Y DESPUÉS VERIFICAR Y CONSTATAR EL ESTADO DEL SISTEMA DE ABASTECIMIENTO DE AGUA EN EL EVENTO.',
                'VERIFICACIÓN DE LOS INGRESOS ({accesos}).',
            ]],
            ['titulo' => 'C) ACTIVOS FIJOS', 'items' => [
                'EN CASO DE SOLICITAR ALGÚN ACTIVO, EL CUAL NO SE ENCUENTRE EN SERVICIOS ADICIONALES DE LA UNIDAD DE CAMPO FERIAL, SE SOLICITARÁ AL ENCARGADO DE ACTIVOS FIJOS.',
            ]],
            ['titulo' => 'D) SEGURIDAD', 'items' => [
                'FAVOR COORDINAR INGRESO POR {accesos}',
                'REALIZAR LAS RONDAS POR EL PERÍMETRO EXTERNO DEL EVENTO.',
            ]],
            ['titulo' => 'E) RRHH', 'items' => [
                'COORDINAR EL ROL DE TURNOS.',
            ]],
        ],
        'texto_elemento' => 'REALIZAR LA ENTREGA DE {cantidad} {elemento}',
        'titulo_observaciones' => 'OBSERVACIONES',
        'observaciones' => 'ESTE DOCUMENTO ES CONFIDENCIAL, DE USO INTERNO PARA LOS FUNCIONARIOS DE LA UCPP, FAVOR SE SOLICITA DISCRECIÓN CON LA INFORMACIÓN Y DATOS QUE SE ENCUENTRAN EN EL MISMO.',
        'rotulo_orden' => 'ORDEN TOMADA POR:',
        'rotulo_jefe' => 'JEFE DE UNIDAD:',
    ];

    public const ESTRUCTURA_NOTA_SEGURIDAD = [
        'margenes' => ['superior' => 3.25, 'inferior' => 4.01, 'izquierdo' => 2.54, 'derecho' => 2.54, 'encabezado' => 0.75],
        'lugar_fecha' => 'La Paz, {fecha_texto}',
        'tratamiento' => 'Señor:',
        'destinatario_entidad' => 'CAMPO FERIAL CHUQUIAGO MARKA',
        'presente' => 'Presente. –',
        'referencia' => 'REF. HORARIOS DE EVENTO: “{evento_nombre_mayusculas}”.',
        'saludo' => 'De mi consideración:',
        'parrafo_intro' => 'Mediante la presente me dirijo a usted con el propósito de poner en su conocimiento los horarios establecidos para los trabajos de montaje y desmontaje para la realización del evento de referencia organizado y a cargo del {organizador}, a efectuarse en el {espacios_texto} {fechas_evento_texto}.',
        'parrafo_horarios' => 'Para tal efecto la Unidad del Campo Ferial, conjuntamente con personal del evento mencionado, coordinó los siguientes horarios:',
        'columnas_horarios' => ['FECHA', 'ACTIVIDAD/AMBIENTE DEL EVENTO', 'LUGAR DE INGRESO Y SALIDA', 'INGRESO', 'SALIDA'],
        // `codigo`: actividad del Acta de la que se precargan fechas y horas; `por_dia`: una fila por cada día
        'grupos_horarios' => [
            ['codigo' => 'ENTREGA_AMBIENTES', 'titulo' => 'ORGANIZADORES-RECEPCIÓN DE AMBIENTES', 'actividad' => 'Ingreso y salida de organizadores'],
            ['codigo' => 'MONTAJE', 'titulo' => 'ORGANIZADORES-MONTAJE', 'actividad' => 'Ingreso y salida de organizadores'],
            ['codigo' => 'INGRESO_ORGANIZADORES', 'titulo' => 'ORGANIZADORES – DIA DEL EVENTO', 'actividad' => 'Ingreso y salida de organizadores', 'por_dia' => true],
            ['codigo' => 'INGRESO_PUBLICO', 'titulo' => 'VISITANTES', 'actividad' => 'Ingreso y salida de visitantes'],
            ['codigo' => 'DESMONTAJE', 'titulo' => 'ORGANIZADORES-DESMONTAJE', 'actividad' => 'Ingreso y salida de organizadores'],
        ],
        'parrafo_limpieza' => 'Al respecto, cabe resaltar que el personal de limpieza deberá cumplir su trabajo con la finalidad de que el Campo Ferial pueda tener listas y limpias sus instalaciones para su entrega a los próximos clientes.',
        'formula_cierre' => 'Con este motivo, le reitero mis más atentos saludos.',
        'copia' => 'cc.:arch',
    ];

    public const ESTRUCTURA_REGISTRO_VEHICULOS = [
        'margenes' => ['superior' => 3.76, 'inferior' => 4.01, 'izquierdo' => 2.54, 'derecho' => 2.54, 'encabezado' => 0.75],
        'titulo_documento' => 'FORMULARIO REGISTRO DE VEHICULOS EVENTOS',
        'subtitulo' => 'UNIDAD CAMPO FERIAL CHUQUIAGO MARKA',
        'lineas' => [
            '**Nombre de Evento:** {evento_nombre}',
            '**Tipo de Evento:** {tipo_evento}',
            '**Nro. De Vehículos Autorizados:** {total_vehiculos}',
        ],
        'columnas' => ['N°', 'Número de Placa', 'Fecha de Ingreso', 'Fecha Salida'],
    ];

    /**
     * Plantillas de Montaje y desmontaje (Word). Como el Informe de Inicio, las crea su migración sin pisar las
     * demás plantillas.
     */
    public static function sembrarMontajeDesmontaje(): void
    {
        $membrete = [
            'logo_url' => '/image/plantilla/logo-ucpp-oficial.png',
            'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
            'fondo_agua_opacidad' => 25,
            'mostrar_fondo_agua' => true,
            'pie_logo_izquierdo_url' => '/image/plantilla/logo-mefp.png',
            'pie_logo_derecho_url' => '/image/plantilla/info-oficina.png',
        ];

        $plantillas = [
            'LOGISTICA_EVENTO' => ['Logística Interna del Evento', 'N°', [
                'tipo_estructura' => 'logistica_evento',
                'mostrar_fondo_agua' => false,
                'mostrar_pie_pagina' => false,
                ...self::ESTRUCTURA_LOGISTICA_EVENTO,
            ]],
            'NOTA_SEGURIDAD' => ['Nota Interna a Seguridad', 'MEFP/UCPP/UCFCM/NE Nº', [
                'tipo_estructura' => 'nota_seguridad',
                ...$membrete,
                ...self::ESTRUCTURA_NOTA_SEGURIDAD,
            ]],
            'REGISTRO_VEHICULOS' => ['Formulario de Registro de Vehículos', '', [
                'tipo_estructura' => 'registro_vehiculos',
                ...$membrete,
                ...self::ESTRUCTURA_REGISTRO_VEHICULOS,
            ]],
        ];

        foreach ($plantillas as $codigo => [$titulo, $prefijo, $estatico]) {
            PlantillaDocumento::updateOrCreate(
                ['codigo' => $codigo],
                [
                    'titulo' => $titulo,
                    'prefijo_cite' => $prefijo,
                    'formato_salida' => 'docx',
                    'activo' => true,
                    'parametros_default' => [],
                    'contenido_estatico' => $estatico,
                ]
            );
        }
    }

    /** Informe de Cierre (Word). Lo crea su migración sin pisar las demás plantillas. */
    public static function sembrarInformeCierre(): void
    {
        PlantillaDocumento::updateOrCreate(
            ['codigo' => 'INFORME_CIERRE'],
            [
                'titulo' => 'Informe de Cierre',
                'prefijo_cite' => 'MEFP/UCPP/UCFCM/INF Nº',
                'formato_salida' => 'docx',
                'activo' => true,
                'parametros_default' => [],
                'contenido_estatico' => [
                    'tipo_estructura' => 'informe_cierre',
                    'logo_url' => '/image/plantilla/logo-ucpp-oficial.png',
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => true,
                    'pie_logo_izquierdo_url' => '/image/plantilla/logo-mefp.png',
                    'pie_logo_derecho_url' => '/image/plantilla/info-oficina.png',
                    ...self::ESTRUCTURA_INFORME_CIERRE,
                ],
            ]
        );
    }

    /**
     * Informe de Inicio (Word). Separado de run() para que su migración lo cree sin pisar las demás plantillas,
     * que el usuario pudo haber editado en el diseñador.
     */
    public static function sembrarInformeInicio(): void
    {
        PlantillaDocumento::updateOrCreate(
            ['codigo' => 'INFORME_INICIO'],
            [
                'titulo' => 'Informe de Inicio',
                'prefijo_cite' => 'MEFP/UCPP/UCFCM/INF Nº',
                'formato_salida' => 'docx',
                'activo' => true,
                'parametros_default' => [],
                'contenido_estatico' => [
                    'tipo_estructura' => 'informe_inicio',
                    'logo_url' => '/image/plantilla/logo-ucpp-oficial.png',
                    'fondo_agua_url' => '/image/plantilla/fondo-agua.png',
                    'fondo_agua_opacidad' => 25,
                    'mostrar_fondo_agua' => false,
                    'pie_logo_izquierdo_url' => '/image/plantilla/logo-mefp.png',
                    'pie_logo_derecho_url' => '/image/plantilla/info-oficina.png',
                    ...self::ESTRUCTURA_INFORME_INICIO,
                ],
            ]
        );
    }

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

        self::sembrarInformeInicio();
        self::sembrarMontajeDesmontaje();
        self::sembrarInformeCierre();
    }
}
