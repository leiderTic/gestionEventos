<template>
    <div class="relative w-full mx-auto flex flex-col h-full transition-all">
        <!-- BARRA DE HERRAMIENTAS SUPERIOR DEL VISOR -->
        <div class="flex flex-wrap items-center justify-between gap-2.5 mb-3 px-1 text-xs">
            <!-- Left: Indicador Institucional + Número Dinámico de Hojas + Naturaleza -->
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 shadow-2xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Vista Previa Oficial
                </span>

                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-primary-50 dark:bg-primary-950/40 text-primary border border-primary-200 dark:border-primary-800 shadow-2xs">
                    <i class="pi pi-file text-xs"></i>
                    <span>{{ paginas.length }} {{ paginas.length === 1 ? 'Hoja' : 'Hojas' }}</span>
                </span>

                <span v-if="datos?.resaltar_variables" class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 dark:bg-rose-950/40 text-[#990033] dark:text-rose-300 border border-rose-200 dark:border-rose-800 shadow-2xs" title="Los textos en color guindo/rojo representan datos que ingresarán desde el formulario o la cotización">
                    <span class="w-2 h-2 rounded-full bg-[#990033]"></span>
                    <span>En rojo: datos de formulario</span>
                </span>

                <span v-if="naturalezaJuridica" class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-surface-0 dark:bg-surface-800 text-surface-700 dark:text-surface-300 border border-surface-200 dark:border-surface-700 shadow-2xs">
                    <i class="pi pi-shield text-primary text-xs"></i>
                    <span class="truncate max-w-[260px]">{{ naturalezaJuridica }}</span>
                </span>
            </div>

            <!-- Right: Zoom + Acciones Oficiales (Descargar PDF e Imprimir) -->
            <div class="flex items-center gap-2">
                <!-- Selector de Zoom en pantalla -->
                <div class="hidden md:flex items-center gap-1 bg-surface-0 dark:bg-surface-800 px-2 py-1 rounded-lg border border-surface-200 dark:border-surface-700 text-xs font-semibold text-muted-color shadow-2xs">
                    <i class="pi pi-search-plus text-xs text-primary"></i>
                    <span class="text-[11px]">Zoom:</span>
                    <button
                        type="button"
                        v-for="z in [85, 95, 100]"
                        :key="z"
                        @click="zoomActual = z"
                        :class="[
                            'px-1.5 py-0.5 rounded text-[10px] transition-all cursor-pointer border-none font-bold',
                            zoomActual === z ? 'bg-primary text-white' : 'hover:bg-surface-200 dark:hover:bg-surface-700 text-surface-600'
                        ]"
                    >
                        {{ z }}%
                    </button>
                </div>

                <!-- Plantilla en Word: el canvas es la vista previa y se descarga el .docx -->
                <button
                    v-if="esWord"
                    type="button"
                    @click="descargarWord"
                    :disabled="descargandoWord"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all bg-blue-700 hover:bg-blue-800 text-white shadow-xs flex items-center gap-1.5 cursor-pointer border-none disabled:opacity-50"
                    title="Descargar el documento en Word (.docx)"
                >
                    <i :class="descargandoWord ? 'pi pi-spin pi-spinner' : 'pi pi-file-word'" class="text-xs"></i>
                    <span>{{ descargandoWord ? 'Generando Word...' : 'Descargar Word' }}</span>
                </button>

                <!-- Botón de Descargar en PDF (DomPDF fiel) -->
                <button
                    v-if="!esWord"
                    type="button"
                    @click="descargarPdf"
                    :disabled="descargandoPdf"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all bg-red-600 hover:bg-red-700 text-white shadow-xs flex items-center gap-1.5 cursor-pointer border-none disabled:opacity-50"
                    title="Descargar el archivo PDF oficial completo con todas sus hojas"
                >
                    <i :class="descargandoPdf ? 'pi pi-spin pi-spinner' : 'pi pi-file-pdf'" class="text-xs"></i>
                    <span>{{ descargandoPdf ? 'Generando PDF...' : 'Descargar PDF' }}</span>
                </button>

                <!-- Botón de Imprimir PDF Oficial (DomPDF fiel) -->
                <button
                    v-if="!esWord"
                    type="button"
                    @click="imprimirDocumento"
                    :disabled="imprimiendoPdf || descargandoPdf"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors border border-surface-200 dark:border-surface-700 hover:bg-surface-100 dark:hover:bg-surface-800 text-surface-700 dark:text-surface-200 flex items-center gap-1.5 cursor-pointer shadow-2xs disabled:opacity-50"
                    title="Imprimir el documento oficial en tamaño Carta"
                >
                    <i :class="imprimiendoPdf ? 'pi pi-spin pi-spinner' : 'pi pi-print text-primary'" class="text-xs"></i>
                    <span class="hidden sm:inline">{{ imprimiendoPdf ? 'Preparando...' : 'Imprimir' }}</span>
                </button>
            </div>
        </div>

        <!-- ======================================================================= -->
        <!-- MEDIDOR OFFSCREEN INVISIBLE: CALCULA ALTURAS REALES EN TIEMPO REAL      -->
        <!-- ======================================================================= -->
        <div ref="medidorRef" class="medidor-invisible" aria-hidden="true" :style="estiloMedidor">
            <div
                v-for="bloque in listaBloques"
                :key="bloque.id"
                class="bloque-medible flow-root"
            >
                <DocumentoBloqueItem
                    :bloque="bloque"
                    :datos="datos"
                    :fecha-formateada="fechaFormateada"
                    :anio-actual="anioActual"
                />
            </div>
        </div>

        <!-- ======================================================================= -->
        <!-- MESA DE VISUALIZACIÓN FÍSICA Y ÁREA DE IMPRESIÓN MULTI-HOJA             -->
        <!-- ======================================================================= -->
        <div
            id="lienzo-impresion-documento"
            ref="lienzoRef"
            class="flex flex-col items-center gap-8 py-4 transition-transform duration-200 origin-top"
            :style="{ transform: `scale(${zoomActual / 100})` }"
        >
            <div
                v-for="(hoja, hojaIdx) in paginas"
                :key="hojaIdx"
                class="hoja-carta-fisica relative shadow-xl border border-surface-200 dark:border-surface-700 select-text"
                :style="estiloHoja"
            >
                <!-- Marca de Agua Centrada (de la plantilla: cada tipo puede apagarla o cambiarla) -->
                <div
                    v-if="datos.mostrar_fondo_agua !== false && datos.fondo_agua_url"
                    class="watermark-carta flex items-center justify-center pointer-events-none"
                    :style="{ opacity: (datos.fondo_agua_opacidad || 25) / 100 }"
                >
                    <img
                        :src="datos.fondo_agua_url"
                        alt="Marca de Agua"
                        class="w-full h-full object-contain"
                    />
                </div>

                <!-- Logotipo(s) del Encabezado (Esquina Superior Izquierda, alineado a 2.55cm) -->
                <!-- Fila de logos (p. ej. el Acta: Ministerio, UCPP y Campo Ferial): el principal y a su derecha los adicionales, misma altura -->
                <div
                    v-if="logosAdicionales.length"
                    class="pointer-events-none"
                    :style="{ position: 'absolute', top: `${margenes.encabezado}cm`, left: `${margenes.izquierdo}cm`, zIndex: 10, whiteSpace: 'nowrap' }"
                >
                    <img
                        v-for="(url, idx) in [datos.logo_url, ...logosAdicionales].filter(Boolean)"
                        :key="idx"
                        :src="url"
                        alt="Logo Institucional"
                        :style="{ display: 'inline-block', height: '0.9cm', width: 'auto', maxWidth: 'none', verticalAlign: 'middle', marginLeft: idx ? '0.3cm' : '0' }"
                    />
                </div>
                <div
                    v-else-if="datos.logo_url"
                    class="header-logo-carta flex items-center pointer-events-none"
                    :style="margenesPropios ? { top: `${margenes.encabezado}cm`, left: `${margenes.izquierdo}cm` } : undefined"
                >
                    <img
                        :src="datos.logo_url"
                        alt="Logo Institucional"
                        class="h-[2.4cm] w-auto max-w-[8.5cm] object-contain"
                    />
                </div>

                <!-- CUERPO DE CONTENIDO DE ESTA HOJA DINÁMICA -->
                <div class="cuerpo-contenido-hoja relative z-10 w-full text-justify text-[#1a1a1a]" :style="estiloCuerpo">
                    <DocumentoBloqueItem
                        v-for="(bloque, bIdx) in hoja"
                        :key="bloque.id"
                        :bloque="bloque"
                        :primero-de-hoja="bIdx === 0"
                        :datos="datos"
                        :fecha-formateada="fechaFormateada"
                        :anio-actual="anioActual"
                    />
                </div>

                <!-- PIE DE PÁGINA: imágenes de la plantilla; el numerador es de la hoja base -->
                <div v-if="datos.mostrar_pie_pagina !== false" class="footer-carta flex items-end justify-between pointer-events-none">
                    <img
                        v-if="datos.pie_logo_izquierdo_url"
                        :src="datos.pie_logo_izquierdo_url"
                        alt="Pie de página izquierdo"
                        class="h-[2.1cm] w-auto object-contain max-w-[8.0cm]"
                    />
                    <span v-else></span>

                    <!-- Numerador y Dirección Oficial de Oficina Central -->
                    <div class="flex flex-col items-end">
                        <div class="text-right text-[8.5pt] text-black font-normal mb-1 pr-1">
                            Página <b class="font-bold">{{ hojaIdx + 1 }}</b> de <b class="font-bold">{{ paginas.length }}</b>
                        </div>
                        <img
                            v-if="datos.pie_logo_derecho_url"
                            :src="datos.pie_logo_derecho_url"
                            alt="Pie de página derecho"
                            class="h-[1.75cm] w-auto object-contain"
                        />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, nextTick } from 'vue';
import { HOJA_CARTA, MARGENES_BASE, ALTURA_UTIL_BASE_PX } from '@/utils/hojaCarta';
import DocumentoBloqueItem from './DocumentoBloqueItem.vue';
import plantillaDocumentoServices from '@/services/plantillaDocumento.services';
import { imprimirPdfBlob, imprimirLienzoHtmlAislado } from '@/utils/pdfPrinter';

const props = defineProps({
    naturalezaJuridica: {
        type: String,
        default: ''
    },
    datos: {
        type: Object,
        default: () => ({})
    }
});

const zoomActual = ref(95);
const anioActual = new Date().getFullYear();
const medidorRef = ref(null);
const lienzoRef = ref(null);
const paginas = ref([]);

const fechaFormateada = computed(() => {
    const meses = [
        'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
        'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'
    ];
    const raw = props.datos?.fecha;
    let d = null;
    if (raw instanceof Date && !isNaN(raw.getTime())) {
        d = raw;
    } else if (typeof raw === 'string' && raw.trim() !== '') {
        const clean = raw.trim().includes('T') ? raw.trim().split('T')[0] : raw.trim();
        const parsed = new Date(clean + 'T12:00:00');
        if (!isNaN(parsed.getTime())) d = parsed;
    }
    const target = d || new Date();
    return `${target.getDate()} de ${meses[target.getMonth()]} de ${target.getFullYear()}`;
});

const tipoEstructura = computed(() => {
    return props.datos.tipo_estructura || 'nota_externa';
});

const esInforme = computed(() => tipoEstructura.value === 'informe_tecnico');
const esMemorandum = computed(() => tipoEstructura.value === 'memorandum');
const esNotaInterna = computed(() => tipoEstructura.value === 'nota_interna');
const esEstructuraTabular = computed(() => esInforme.value || esMemorandum.value || esNotaInterna.value);

const esFormularioVerificacion = computed(() => tipoEstructura.value === 'formulario_verificacion');
const esEmisionFactura = computed(() => tipoEstructura.value === 'emision_factura');
const esActaReunion = computed(() => tipoEstructura.value === 'acta_reunion_operativa');
const esInformeInicio = computed(() => tipoEstructura.value === 'informe_inicio');
// La plantilla se entrega en Word (plantillas_documentos.formato_salida): se descarga .docx en vez de PDF
const esWord = computed(() => props.datos?.formato_salida === 'docx');
// Notas de respuesta a cotización (contenido_estatico.tipo_estructura de su plantilla)
// HOJA BASE (carta): márgenes de las notas, en cm, y alto útil calibrado para la paginación (px del navegador).
// Una plantilla puede definir sus propios márgenes (contenido_estatico.margenes, p. ej. el Acta): solo entonces
// se escriben en línea, así navegador y DomPDF usan la misma geometría y las demás hojas no cambian.

const margenesPropios = computed(() => props.datos?.margenes && typeof props.datos.margenes === 'object');
const margenes = computed(() => ({ ...MARGENES_BASE, ...(margenesPropios.value ? props.datos.margenes : {}) }));
// Logos a la derecha del principal (contenido_estatico.logos_adicionales de la plantilla)
const logosAdicionales = computed(() => (Array.isArray(props.datos?.logos_adicionales) ? props.datos.logos_adicionales.filter(Boolean) : []));
const anchoUtil = computed(() => +(HOJA_CARTA.ancho - margenes.value.izquierdo - margenes.value.derecho).toFixed(2));
const altoUtil = computed(() => +(HOJA_CARTA.alto - margenes.value.superior - margenes.value.inferior).toFixed(2));
const estiloHoja = computed(() => margenesPropios.value ? {
    boxSizing: 'content-box',
    width: `${anchoUtil.value}cm`,
    height: `${altoUtil.value}cm`,
    minHeight: `${altoUtil.value}cm`,
    padding: `${margenes.value.superior}cm ${margenes.value.derecho}cm ${margenes.value.inferior}cm ${margenes.value.izquierdo}cm`
} : undefined);
const estiloCuerpo = computed(() => margenesPropios.value ? { maxHeight: `${(altoUtil.value - 0.04).toFixed(2)}cm` } : undefined);
const estiloMedidor = computed(() => margenesPropios.value ? { width: `${anchoUtil.value}cm` } : undefined);
// Con márgenes propios el alto útil se escala desde la calibración de la hoja base, dejando un margen de
// seguridad para que DomPDF nunca desborde una fila a una hoja extra
const MARGEN_SEGURIDAD_CM = 1.2;
const alturaMaximaPagina = computed(() => {
    if (!margenesPropios.value) return ALTURA_UTIL_BASE_PX;
    const altoUtilBase = HOJA_CARTA.alto - MARGENES_BASE.superior - MARGENES_BASE.inferior;
    return Math.floor(ALTURA_UTIL_BASE_PX * ((altoUtil.value - MARGEN_SEGURIDAD_CM) / altoUtilBase));
});

const esNotaRespuesta = computed(() => ['arrendamiento', 'servicios'].includes(tipoEstructura.value));

// HELPER: Divide un texto editable por saltos de línea (Enter) en bloques granulares medibles
function agregarBloquesMultilinea(lista, prefijoId, texto, margenFinal = 'mb-3', extraClass = '') {
    const str = texto === null || texto === undefined ? '' : String(texto);
    const lineas = str.replace(/\r\n/g, '\n').split('\n');
    lineas.forEach((linea, idx) => {
        lista.push({
            id: `${prefijoId}_l_${idx}`,
            tipo: 'linea_texto',
            data: {
                texto: linea,
                esUltima: idx === lineas.length - 1,
                margenFinal,
                extraClass
            }
        });
    });
}

// LISTA MODULAR DE TODOS LOS BLOQUES QUE COMPONEN EL DOCUMENTO
const listaBloques = computed(() => {
    const b = [];


    // CASO 0: FORMULARIO DE VERIFICACIÓN DE HABILITACIÓN / INHABILITACIÓN (TABLAS OFICIALES)
    if (esFormularioVerificacion.value) {
        b.push({ id: 'verif_encabezado', tipo: 'verif_encabezado' });
        b.push({ id: 'verif_tabla_datos', tipo: 'verif_tabla_datos' });
        b.push({ id: 'verif_criterios_header', tipo: 'verif_criterios_header' });

        let criterios = [];
        if (Array.isArray(props.datos.criterios_respuestas) && props.datos.criterios_respuestas.length > 0) {
            criterios = props.datos.criterios_respuestas;
        } else if (Array.isArray(props.datos.criterios_verificacion) && props.datos.criterios_verificacion.length > 0) {
            criterios = props.datos.criterios_verificacion.map((txt, idx) => ({
                numero: idx + 1,
                criterio: typeof txt === 'string' ? txt : (txt?.criterio || ''),
                respuesta: typeof txt === 'object' ? (txt?.respuesta || null) : null
            }));
        } else {
            criterios = [
                { numero: 1, criterio: 'Existe disponibilidad de espacios en las fechas requeridas.', respuesta: null },
                { numero: 2, criterio: 'Existen deudas y/o compromisos pendientes con la UCPP a nombre del solicitante o por la denominación del evento que se pretende realizar.', respuesta: null },
                { numero: 3, criterio: 'El evento y/o el solicitante se encuentra inhabilitado para la realización de eventos en el Campo Ferial Chuquiago Marka.', respuesta: null },
                { numero: 4, criterio: 'La naturaleza del evento es compatible con la funcionalidad, imagen y estándares de preservación del Campo Ferial Chuquiago Marka.', respuesta: null }
            ];
        }

        criterios.forEach((item, idx) => {
            b.push({
                id: `verif_criterio_${idx}`,
                tipo: 'verif_criterio_fila',
                data: {
                    numero: item.numero || (idx + 1),
                    criterio: item.criterio,
                    respuesta: item.respuesta || null,
                    esUltima: idx === criterios.length - 1
                }
            });
        });

        // Salto de página limpio hacia Hoja 2 (Sección 2, Sección 3 y Nota) replicando el formato oficial
        b.push({ id: 'salto_verif_p2', tipo: 'salto_pagina_manual' });
        b.push({ id: 'verif_resultado', tipo: 'verif_resultado' });
        b.push({ id: 'verif_justificacion', tipo: 'verif_justificacion' });
        b.push({ id: 'verif_nota', tipo: 'verif_nota' });
        return b;
    }

    // CASO 0B: NOTA INTERNA DE REMISIÓN DE DEPÓSITO Y EMISIÓN DE FACTURA
    if (esEmisionFactura.value) {
        b.push({ id: 'factura_encabezado_ni', tipo: 'factura_encabezado_ni' });
        b.push({ id: 'factura_tabla_cabecera', tipo: 'factura_tabla_cabecera' });
        b.push({ id: 'factura_parrafo_depositos', tipo: 'factura_parrafo_depositos' });
        b.push({ id: 'factura_tabla_depositos', tipo: 'factura_tabla_depositos' });
        b.push({ id: 'factura_parrafo_solicitud', tipo: 'factura_parrafo_solicitud' });
        b.push({ id: 'factura_tabla_detalle', tipo: 'factura_tabla_detalle' });
        b.push({ id: 'factura_cierre_y_pie', tipo: 'factura_cierre_y_pie' });
        return b;
    }

    // CASO 0C: ACTA DE REUNIÓN OPERATIVA (FILA DE LOGOS Y PAGINACIÓN DINÁMICA)
    if (esActaReunion.value) {
        b.push({ id: 'acta_titulo', tipo: 'acta_titulo' });
        b.push({ id: 'acta_cabecera_datos', tipo: 'acta_cabecera_datos' });
        b.push({ id: 'acta_sec1_header', tipo: 'acta_sec1_header' });

        // Rótulos de la plantilla; el valor de cada uno llega del expediente por su código
        const info = props.datos.info_general || {};
        const filasInfo = (props.datos.filas_info_general || []).map((fila, idx) => ({
            num: idx + 1,
            label: fila.etiqueta,
            valor: info[fila.codigo] || ''
        }));
        filasInfo.forEach((fila, idx) => {
            b.push({
                id: `acta_sec1_fila_${idx}`,
                tipo: 'acta_sec1_fila',
                data: { ...fila, esUltima: idx === filasInfo.length - 1 }
            });
        });

        b.push({ id: 'acta_sec2_header', tipo: 'acta_sec2_header' });
        // Temas fijos de la plantilla (definiciones del acta, sin anotaciones por tema)
        const agenda = Array.isArray(props.datos.temas_agenda) ? props.datos.temas_agenda : [];
        agenda.forEach((tema, idx) => {
            b.push({
                id: `acta_sec2_fila_${idx}`,
                tipo: 'acta_sec2_fila',
                data: {
                    numero: idx + 1,
                    detalle_texto: tema.texto || '',
                    esUltima: idx === agenda.length - 1
                }
            });
        });

        b.push({ id: 'acta_sec3_header', tipo: 'acta_sec3_header' });
        const condiciones = Array.isArray(props.datos.condiciones) ? props.datos.condiciones : [];
        condiciones.forEach((cond, idx) => {
            b.push({
                id: `acta_sec3_fila_${idx}`,
                tipo: 'acta_sec3_fila',
                data: {
                    actividad_nombre: cond.actividad_nombre || '',
                    fecha: cond.fecha || '',
                    hora_inicio: cond.hora_inicio || '',
                    hora_conclusion: cond.hora_conclusion || '',
                    esUltima: idx === condiciones.length - 1
                }
            });
        });
        b.push({ id: 'acta_nota_horarios', tipo: 'acta_nota_horarios' });
        b.push({ id: 'acta_acuerdos_box', tipo: 'acta_acuerdos_box' });
        b.push({ id: 'acta_firmas_organizador', tipo: 'acta_firmas_organizador' });
        b.push({ id: 'acta_firmas_cfcm', tipo: 'acta_firmas_cfcm' });
        return b;
    }

    // CASO 0D: INFORME DE INICIO. Textos y filas del cuadro vienen de la plantilla; las tablas paginan por fila
    if (esInformeInicio.value) {
        const d = props.datos;
        const parrafo = (id, texto, suelto = false) => texto && b.push({ id, tipo: 'inf_parrafo', data: { texto, suelto } });
        const titulo = (id, texto, centrado = false) => texto && b.push({ id, tipo: 'inf_titulo', data: { texto, centrado } });
        // Desarrollo: depósitos validados del expediente; conclusiones: los mismos, corregibles en el formulario
        const tablaDepositos = (grupo, depositos) => {
            titulo(`${grupo}_titulo`, grupo === 'dep_desarrollo' ? d.titulo_tabla_depositos : '', true);
            b.push({ id: `${grupo}_cabecera`, tipo: 'inf_depositos_cabecera', data: { grupo } });
            (Array.isArray(depositos) ? depositos : []).forEach((deposito, idx) => {
                b.push({ id: `${grupo}_fila_${idx}`, tipo: 'inf_deposito_fila', data: { grupo, deposito, numero: idx + 1 } });
            });
        };

        b.push({ id: 'inf_encabezado', tipo: 'inf_encabezado' });
        b.push({ id: 'inf_cabecera', tipo: 'inf_cabecera' });
        parrafo('inf_saludo', d.saludo);
        parrafo('inf_intro', d.parrafo_intro);
        titulo('inf_tit_antecedentes', d.titulo_antecedentes);
        (Array.isArray(d.antecedentes) ? d.antecedentes : []).forEach((texto, idx) => parrafo(`inf_antecedente_${idx}`, texto));
        titulo('inf_tit_desarrollo', d.titulo_desarrollo);
        parrafo('inf_des_solicitud', d.desarrollo_solicitud);
        parrafo('inf_des_respuesta', d.desarrollo_respuesta);
        parrafo('inf_des_deposito', d.desarrollo_deposito);
        tablaDepositos('dep_desarrollo', d.depositos);
        parrafo('inf_des_reunion', d.desarrollo_reunion);
        (Array.isArray(d.filas_resumen) ? d.filas_resumen : []).forEach((fila, idx) => {
            b.push({ id: `inf_resumen_${fila.codigo || idx}`, tipo: 'inf_resumen_fila', data: { grupo: 'resumen', fila, primera: idx === 0 } });
        });
        titulo('inf_tit_conclusiones', d.titulo_conclusiones);
        parrafo('inf_conclusion', d.conclusion);
        parrafo('inf_conclusion_depositos', d.conclusion_depositos);
        tablaDepositos('dep_conclusion', d.depositos);
        titulo('inf_tit_recomendaciones', d.titulo_recomendaciones);
        parrafo('inf_recomendacion', d.recomendacion);
        parrafo('inf_recomendacion_contrato', d.recomendacion_contrato);
        (Array.isArray(d.contacto) ? d.contacto : []).forEach((texto, idx) => parrafo(`inf_contacto_${idx}`, texto, true));
        parrafo('inf_cierre', d.formula_cierre);
        b.push({ id: 'inf_pie', tipo: 'inf_pie' });
        return b;
    }

    // 1. CITE Y FECHA
    b.push({ id: 'cite', tipo: 'cite' });

    // CASO A: ESTRUCTURA TABULAR (Informe Técnico, Memorándum, Nota Interna)
    if (esEstructuraTabular.value) {
        if (esMemorandum.value) b.push({ id: 'titulo_memo', tipo: 'titulo_memo' });
        else if (esInforme.value) b.push({ id: 'titulo_informe', tipo: 'titulo_informe' });

        b.push({ id: 'encabezado_tabular', tipo: 'encabezado_tabular' });

        if (esInforme.value) {
            if (props.datos.seccion_antecedentes) {
                b.push({ id: 'tit_antecedentes', tipo: 'titulo_seccion_bloque', data: { titulo: 'I. ANTECEDENTES', uppercase: true } });
                agregarBloquesMultilinea(b, 'sec_antecedentes', props.datos.seccion_antecedentes, 'mb-3', 'ml-4 leading-[1.15]');
            }
            if (props.datos.seccion_analisis) {
                b.push({ id: 'tit_analisis', tipo: 'titulo_seccion_bloque', data: { titulo: 'II. ANÁLISIS TÉCNICO', uppercase: true } });
                agregarBloquesMultilinea(b, 'sec_analisis', props.datos.seccion_analisis, 'mb-3', 'ml-4 leading-[1.15]');
            }
            if (props.datos.seccion_conclusiones) {
                b.push({ id: 'tit_conclusiones', tipo: 'titulo_seccion_bloque', data: { titulo: 'III. CONCLUSIONES', uppercase: true } });
                agregarBloquesMultilinea(b, 'sec_conclusiones', props.datos.seccion_conclusiones, 'mb-3', 'ml-4 leading-[1.15]');
            }
            if (props.datos.seccion_recomendaciones) {
                b.push({ id: 'tit_recomendaciones', tipo: 'titulo_seccion_bloque', data: { titulo: 'IV. RECOMENDACIONES', uppercase: true } });
                agregarBloquesMultilinea(b, 'sec_recomendaciones', props.datos.seccion_recomendaciones, 'mb-3', 'ml-4 leading-[1.15]');
            }
        }

        const parrafosTab = props.datos.parrafos_adicionales || [];
        parrafosTab.forEach((p, idx) => {
            if (p?.titulo) b.push({ id: `p_tab_tit_${p.id || idx}`, tipo: 'titulo_seccion_bloque', data: { titulo: p.titulo } });
            if (p?.texto !== undefined && p?.texto !== '') {
                agregarBloquesMultilinea(b, `p_tab_${p.id || idx}`, p.texto, 'mb-3');
            }
        });

        b.push({ id: 'firma_tabular', tipo: 'firma_tabular' });
        return b;
    }

    // CASO B: NOTA DE RESPUESTA A COTIZACIÓN. Cada texto viene de la plantilla; sin texto, no hay bloque.
    // La secuencia une ambos formatos oficiales: Arrendamiento (incisos anticipo/saldo/garantía) y
    // Servicios Adicionales (párrafo de solicitud, viñetas de pago y garantía, párrafo de documentación).
    if (esNotaRespuesta.value) {
        const d = props.datos;
        b.push({ id: 'destinatario_carta', tipo: 'destinatario_carta' });
        if (d.parrafo_agradecimiento) agregarBloquesMultilinea(b, 'parrafo_agradecimiento', d.parrafo_agradecimiento, 'mb-3');
        if (d.parrafo_disponibilidad) b.push({ id: 'parrafo_disponibilidad', tipo: 'parrafo_disponibilidad' });
        if (d.parrafo_solicitud) b.push({ id: 'parrafo_solicitud', tipo: 'parrafo_texto', data: { clave: 'parrafo_solicitud' } });
        if (d.parrafo_formalizacion) b.push({ id: 'formalizacion_intro', tipo: 'formalizacion_intro' });
        if (d.inciso_anticipo) b.push({ id: 'inciso_anticipo', tipo: 'inciso_anticipo' });
        if (d.vineta_pago) b.push({ id: 'vineta_pago', tipo: 'vineta_texto', data: { clave: 'vineta_pago' } });
        if (d.vineta_garantia) b.push({ id: 'vineta_garantia', tipo: 'vineta_texto', data: { clave: 'vineta_garantia' } });
        if (d.inciso_documentacion) b.push({ id: 'legal_intro', tipo: 'legal_intro' });
        if (d.parrafo_documentacion) b.push({ id: 'parrafo_documentacion', tipo: 'parrafo_texto', data: { clave: 'parrafo_documentacion', clase: 'mb-1' } });

        if (requisitosDataFiltradosArray.value) {
            b.push({ id: 'req_filtro_titulo', tipo: 'req_filtro_titulo', data: requisitosDataFiltradosArray.value.titulo });
            requisitosDataFiltradosArray.value.requisitos.forEach((item, rIdx) => {
                b.push({ id: `req_filtro_item_${rIdx}`, tipo: 'req_filtro_item', data: { texto: item, index: rIdx } });
            });
        }

        if (d.inciso_facturacion) b.push({ id: 'inciso_facturacion', tipo: 'inciso_facturacion' });
        if (d.parrafo_saldo) b.push({ id: 'saldo_intro', tipo: 'saldo_intro' });
        if (d.inciso_saldo) b.push({ id: 'inciso_saldo', tipo: 'inciso_saldo' });
        if (d.inciso_garantia) b.push({ id: 'inciso_garantia', tipo: 'inciso_garantia' });
        if (d.normativa_reglamento) agregarBloquesMultilinea(b, 'parrafo_normativa', d.normativa_reglamento, 'mb-3');

        // Párrafos adicionales libres (también soportan Enter y paginación fluida)
        (d.parrafos_adicionales || []).forEach((p, idx) => {
            if (p?.titulo) b.push({ id: `p_ext_tit_${p.id || idx}`, tipo: 'titulo_seccion_bloque', data: { titulo: p.titulo } });
            if (p?.texto !== undefined && p?.texto !== '') agregarBloquesMultilinea(b, `p_ext_${p.id || idx}`, p.texto, 'mb-3');
        });

        if (d.canales_intro) b.push({ id: 'canales_contacto', tipo: 'canales_contacto' });
        if (d.despedida) agregarBloquesMultilinea(b, 'despedida_texto', d.despedida, 'mb-3');
        if (d.formula_cierre) b.push({ id: 'formula_atentamente', tipo: 'formula_atentamente', data: { texto: d.formula_cierre } });
        b.push({ id: 'bloque_firma_qr', tipo: 'bloque_firma_qr' });
        return b;
    }

    // CASO C: DOCUMENTO GENÉRICO / CARTA EXTERNA
    b.push({ id: 'destinatario_carta', tipo: 'destinatario_carta' });
    if (props.datos.parrafo_intro) {
        agregarBloquesMultilinea(b, 'parrafo_intro', props.datos.parrafo_intro, 'mb-3');
    }
    const parrafos = props.datos.parrafos_adicionales || [];
    parrafos.forEach((p, idx) => {
        if (p?.titulo) {
            b.push({ id: `parrafo_adic_tit_${p.id || idx}`, tipo: 'titulo_seccion_bloque', data: { titulo: p.titulo } });
        }
        if (p?.texto !== undefined && p?.texto !== '') {
            agregarBloquesMultilinea(b, `parrafo_adic_${p.id || idx}`, p.texto, 'mb-3');
        }
    });
    if (props.datos.despedida) {
        agregarBloquesMultilinea(b, 'despedida_gen', props.datos.despedida, 'mb-2');
    }
    if (props.datos.formula_cierre) {
        b.push({ id: 'formula_atentamente', tipo: 'formula_atentamente', data: { texto: props.datos.formula_cierre } });
    }
    b.push({ id: 'firma_generica', tipo: 'firma_generica' });

    return b;
});

const requisitosDataFiltradosArray = computed(() => {
    // Requisitos de la naturaleza del cliente (tabla requisitos_legales_naturaleza)
    return props.datos.requisitos_filtrados?.requisitos ? props.datos.requisitos_filtrados : null;
});


// MOTOR DE PAGINACIÓN DINÁMICO CLIENTE (CALIBRADO AL MILÍMETRO CON LA HOJA CARTA)
function repaginar() {
    if (!medidorRef.value) {
        paginas.value = [listaBloques.value];
        return;
    }

    const elements = medidorRef.value.querySelectorAll('.bloque-medible');
    if (!elements || elements.length === 0) {
        paginas.value = [listaBloques.value];
        return;
    }

    // Altura utilizable calibrada (px) para que el salto de página coincida entre el navegador y DomPDF
    const ALTURA_MAXIMA_PAGINA_PX = alturaMaximaPagina.value;

    // Títulos que no deben quedar solos al pie: pasan a la hoja siguiente junto con su primer ítem
    const TITULOS_CON_SIGUIENTE = ['req_filtro_titulo', 'titulo_seccion_bloque', 'inf_titulo', 'inf_depositos_cabecera'];

    const nuevasPaginas = [];
    let paginaActual = [];
    let alturasActual = [];
    let alturaAcumulada = 0;

    elements.forEach((el, index) => {
        const bloqueData = listaBloques.value[index];
        if (!bloqueData) return;

        // Salto de página explícito (usado p.ej. entre Sección 1/Criterios y Sección 2/Resultado)
        if (bloqueData.tipo === 'salto_pagina_manual') {
            if (paginaActual.length > 0) {
                nuevasPaginas.push(paginaActual);
                paginaActual = [];
                alturasActual = [];
                alturaAcumulada = 0;
            }
            return;
        }

        const style = window.getComputedStyle(el);
        const marginTop = parseFloat(style.marginTop) || 0;
        const marginBottom = parseFloat(style.marginBottom) || 0;
        const alturaBloque = el.offsetHeight + marginTop + marginBottom;

        if (alturaAcumulada + alturaBloque > ALTURA_MAXIMA_PAGINA_PX && paginaActual.length > 0) {
            const ultimo = paginaActual[paginaActual.length - 1];
            const arrastrarTitulo = paginaActual.length > 1 && TITULOS_CON_SIGUIENTE.includes(ultimo.tipo);
            const alturaTitulo = arrastrarTitulo ? alturasActual[alturasActual.length - 1] : 0;
            if (arrastrarTitulo) paginaActual.pop();
            nuevasPaginas.push(paginaActual);
            if (bloqueData.tipo === 'verif_criterio_fila') {
                // Repetir encabezado de tabla de criterios al continuar en la siguiente hoja
                paginaActual = [
                    { id: `verif_criterios_header_rep_${index}`, tipo: 'verif_criterios_header' },
                    bloqueData
                ];
                alturasActual = [32, alturaBloque];
                alturaAcumulada = 32 + alturaBloque;
            } else {
                paginaActual = arrastrarTitulo ? [ultimo, bloqueData] : [bloqueData];
                alturasActual = arrastrarTitulo ? [alturaTitulo, alturaBloque] : [alturaBloque];
                alturaAcumulada = alturaTitulo + alturaBloque;
            }
        } else {
            paginaActual.push(bloqueData);
            alturasActual.push(alturaBloque);
            alturaAcumulada += alturaBloque;
        }
    });

    if (paginaActual.length > 0) {
        nuevasPaginas.push(paginaActual);
    }

    paginas.value = nuevasPaginas;
}

watch(
    () => [props.datos, props.naturalezaJuridica, listaBloques.value],
    () => {
        nextTick(repaginar);
    },
    { deep: true }
);

onMounted(() => {
    paginas.value = [listaBloques.value];
    nextTick(repaginar);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => nextTick(repaginar));
    }
});

const descargandoPdf = ref(false);
const imprimiendoPdf = ref(false);

function capturarHtml() {
    const scope = lienzoRef.value || document;
    const hojasElements = scope.querySelectorAll('.hoja-carta-fisica');
    if (!hojasElements || hojasElements.length === 0) {
        return '';
    }
    return Array.from(hojasElements)
        .map(el => el.outerHTML)
        .join('\n');
}

async function imprimirDocumento() {
    const htmlCompleto = capturarHtml();
    if (!htmlCompleto) return;

    const titulo = props.datos?.titulo || 'Documento_Oficial';
    try {
        imprimiendoPdf.value = true;
        const res = await plantillaDocumentoServices.htmlAPdf({
            html: htmlCompleto,
            titulo
        });
        const blob = new Blob([res.data], { type: 'application/pdf' });
        await imprimirPdfBlob(blob, titulo);
    } catch (e) {
        console.warn('Error al generar PDF para impresión, usando lienzo aislado:', e);
        if (lienzoRef.value) {
            imprimirLienzoHtmlAislado(lienzoRef.value, titulo);
        }
    } finally {
        imprimiendoPdf.value = false;
    }
}

async function descargarPdf() {
    try {
        descargandoPdf.value = true;
        const htmlCompleto = capturarHtml();
        if (!htmlCompleto) {
            return;
        }

        const payload = {
            html: htmlCompleto,
            titulo: props.datos?.titulo || 'Documento_Oficial'
        };

        const res = await plantillaDocumentoServices.htmlAPdf(payload);
        const blob = new Blob([res.data], { type: 'application/pdf' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        const nombreArchivo = (props.datos?.titulo || 'Documento_Oficial').replace(/[^a-zA-Z0-9_-]/g, '_');
        link.download = `${nombreArchivo}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => window.URL.revokeObjectURL(url), 1000);
    } catch (e) {
        console.error('Error al generar PDF vía DomPDF:', e);
    } finally {
        descargandoPdf.value = false;
    }
}

// Contenido para Word: los bloques en orden y sin paginar (Word pagina solo). Las filas de una tabla son bloques
// separados para paginar la vista previa; aquí se vuelven a unir en una sola tabla por grupo (data-grupo).
function capturarHtmlWord() {
    if (!medidorRef.value) return '';
    const contenedor = document.createElement('div');
    let tablaAbierta = null;
    medidorRef.value.querySelectorAll('.bloque-medible').forEach((el) => {
        const tabla = el.querySelector('table[data-grupo]');
        if (!tabla) {
            tablaAbierta = null;
            contenedor.insertAdjacentHTML('beforeend', el.innerHTML);
            return;
        }
        if (tablaAbierta?.dataset.grupo === tabla.dataset.grupo) {
            tabla.querySelectorAll(':scope > tbody > tr').forEach((tr) => tablaAbierta.tBodies[0].appendChild(tr.cloneNode(true)));
            return;
        }
        tablaAbierta = tabla.cloneNode(true);
        contenedor.appendChild(tablaAbierta);
    });
    return contenedor.innerHTML;
}

// Hoja de la plantilla para el Word: márgenes, logo e imágenes del pie (el backend arma encabezado y pie)
const hojaWord = () => ({
    margenes: margenes.value,
    logo_url: props.datos?.logo_url || null,
    pie_logo_izquierdo_url: props.datos?.pie_logo_izquierdo_url || null,
    pie_logo_derecho_url: props.datos?.pie_logo_derecho_url || null,
    mostrar_pie_pagina: props.datos?.mostrar_pie_pagina !== false
});

const descargandoWord = ref(false);

async function descargarWord() {
    try {
        descargandoWord.value = true;
        const titulo = props.datos?.titulo || 'Documento_Oficial';
        const res = await plantillaDocumentoServices.htmlADocx({ html: capturarHtmlWord(), titulo, hoja: hojaWord() });
        const blob = new Blob([res.data], { type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${titulo.replace(/[^a-zA-Z0-9_-]/g, '_')}.docx`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => window.URL.revokeObjectURL(url), 1000);
    } catch (e) {
        console.error('Error al generar el Word:', e);
    } finally {
        descargandoWord.value = false;
    }
}

defineExpose({
    capturarHtml,
    capturarHtmlWord,
    descargarPdf,
    imprimirDocumento,
    repaginar
});
</script>

<style scoped>
@font-face {
    font-family: 'Century Gothic';
    src: url('/fonts/CenturyGothic.ttf') format('truetype');
    font-weight: normal;
    font-style: normal;
}
@font-face {
    font-family: 'Century Gothic';
    src: url('/fonts/CenturyGothic-Bold.ttf') format('truetype');
    font-weight: bold;
    font-style: normal;
}
@font-face {
    font-family: 'Century Gothic';
    src: url('/fonts/CenturyGothic-BoldItalic.ttf') format('truetype');
    font-weight: bold;
    font-style: italic;
}

/* MEDIDOR INVISIBLE OFFSCREEN */
.medidor-invisible {
    position: absolute;
    left: -99999px;
    top: -99999px;
    width: 16.49cm; /* 21.59cm (carta) - 2.55cm (izq) - 2.55cm (der) = 16.49cm */
    font-family: 'Century Gothic', CenturyGothic, AppleGothic, sans-serif;
    font-size: 11pt;
    line-height: 1.15;
    visibility: hidden;
    pointer-events: none;
    box-sizing: border-box;
}

/* GEOMETRÍA FÍSICA EXACTA DE LA HOJA CARTA (21.59cm x 27.94cm) */
.hoja-carta-fisica {
    width: 21.59cm;
    min-height: 27.94cm;
    height: 27.94cm;
    padding-top: 3.76cm;
    padding-bottom: 3.35cm;
    padding-left: 2.55cm;
    padding-right: 2.55cm;
    font-family: 'Century Gothic', CenturyGothic, AppleGothic, sans-serif;
    font-size: 11pt;
    line-height: 1.15;
    color: #1a1a1a;
    background: #ffffff;
    box-sizing: border-box;
    overflow: hidden;
}

p {
    margin-top: 0;
    margin-bottom: 3px;
}


/* TABLAS OFICIALES DE VERIFICACIÓN DE HABILITACIÓN (PARIDAD 1:1 CON DOMPDF) */
:deep(.tabla-nota-interna-oficial) {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    margin-top: 4pt;
    margin-bottom: 6pt;
    font-size: 8.5pt;
    line-height: 1.12;
}
:deep(.tabla-nota-interna-oficial th),
:deep(.tabla-nota-interna-oficial td) {
    border: 1px solid #000000;
    padding: 3px 5px;
    vertical-align: middle;
    word-wrap: break-word;
    overflow-wrap: break-word;
}
:deep(.tabla-nota-interna-oficial th) {
    background-color: #d9d9d9;
    font-weight: bold;
    color: #000000;
    text-align: center;
}
:deep(.tabla-verificacion-oficial) {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    margin-bottom: 10pt;
    font-size: 10pt;
    line-height: 1.2;
}
:deep(.tabla-verificacion-oficial th),
:deep(.tabla-verificacion-oficial td) {
    border: 1px solid #000000;
    padding: 5px 8px;
    vertical-align: middle;
    word-wrap: break-word;
    overflow-wrap: break-word;
}
:deep(.tabla-verificacion-oficial .th-celeste) {
    background-color: #d9e2f3;
    font-weight: bold;
    color: #000000;
}
:deep(.tabla-criterios-continua) {
    margin-top: -1px;
}
:deep(.linea-dato-verif) {
    display: block;
    border-bottom: 1px solid #222222;
    min-height: 18px;
    padding-bottom: 1px;
}
:deep(.casilla-check-box) {
    display: inline-block;
    width: 12px;
    height: 12px;
    border: 1.2px solid #000000;
    text-align: center;
    line-height: 10px;
    font-size: 9px;
    font-weight: bold;
    margin-right: 6px;
    vertical-align: middle;
}
:deep(.opcion-resultado-fila) {
    margin-bottom: 8px;
    font-size: 10pt;
    line-height: 1.3;
    display: flex;
    align-items: center;
}
:deep(.opcion-resultado-fila:last-child) {
    margin-bottom: 0;
}
:deep(.linea-guia-justif) {
    border-bottom: 1px solid #333333;
    height: 22px;
    margin-bottom: 6px;
}
:deep(.verif-titulo-principal) {
    text-align: center;
    font-weight: bold;
    font-size: 10.5pt;
    line-height: 1.25;
    margin-bottom: 8px;
}
:deep(.verif-finalidad) {
    text-align: justify;
    font-size: 10pt;
    line-height: 1.22;
    margin-bottom: 12px;
}
:deep(.verif-nota-legal) {
    text-align: justify;
    font-size: 10pt;
    line-height: 1.25;
    margin-top: 10px;
}
:deep(.verif-si-no-opcion) {
    display: inline-block;
    margin: 0 6px;
    white-space: nowrap;
}

/* Marca de Agua Centrada */
.watermark-carta {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 14.5cm;
    height: 14.5cm;
    transform: translate(-50%, -50%);
}

/* Encabezado Institucional (Alineado con el margen izquierdo de 2.55cm) */
.header-logo-carta {
    position: absolute;
    top: 0.91cm;
    left: 2.55cm;
    height: 2.4cm;
}

/* Pie de Página Institucional Fijo (Ubicado en el margen inferior de 4.01cm) */
.footer-carta {
    position: absolute;
    bottom: 0.6cm;
    left: 1.8cm;
    right: 1.8cm;
    height: 2.4cm;
}

/* ESTILOS DE IMPRESIÓN DIRECTA DEL NAVEGADOR (PATRÓN MULTI-HOJA EXACTO CARTA) */
@media print {
    :global(html),
    :global(body),
    :global(#app),
    :global(main),
    :global(div) {
        overflow: visible !important;
        max-height: none !important;
        height: auto !important;
    }

    :global(body) {
        visibility: hidden !important;
        background: transparent !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    :global(body *) {
        visibility: hidden !important;
    }
    :global(#lienzo-impresion-documento),
    :global(#lienzo-impresion-documento *) {
        visibility: visible !important;
    }
    :global(#lienzo-impresion-documento) {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 21.59cm !important;
        margin: 0 !important;
        padding: 0 !important;
        transform: none !important;
        background: transparent !important;
        display: block !important;
        gap: 0 !important;
    }
    :global(.hoja-carta-fisica) {
        page-break-after: always !important;
        break-after: page !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        box-shadow: none !important;
        border: none !important;
        margin: 0 auto !important;
        width: 21.59cm !important;
        height: 27.94cm !important;
        min-height: 27.94cm !important;
        max-height: 27.94cm !important;
        padding-top: 3.76cm !important;
        padding-bottom: 3.35cm !important;
        padding-left: 2.55cm !important;
        padding-right: 2.55cm !important;
        font-family: 'Century Gothic', CenturyGothic, AppleGothic, sans-serif !important;
        font-size: 11pt !important;
        line-height: 1.15 !important;
        box-sizing: border-box !important;
        overflow: hidden !important;
        background: #ffffff !important;
        position: relative !important;
        display: block !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    :global(.hoja-carta-fisica:last-child) {
        page-break-after: avoid !important;
        break-after: avoid !important;
    }
    :global(.watermark-carta) {
        position: absolute !important;
        top: 50% !important;
        left: 50% !important;
        width: 14.5cm !important;
        height: 14.5cm !important;
        transform: translate(-50%, -50%) !important;
    }
    :global(.header-logo-carta) {
        position: absolute !important;
        top: 0.91cm !important;
        left: 2.55cm !important;
        height: 2.4cm !important;
    }
    :global(.footer-carta) {
        position: absolute !important;
        bottom: 0.6cm !important;
        left: 1.8cm !important;
        right: 1.8cm !important;
        height: 2.3cm !important;
    }
    @page {
        size: letter portrait;
        margin: 0;
    }
}
</style>
