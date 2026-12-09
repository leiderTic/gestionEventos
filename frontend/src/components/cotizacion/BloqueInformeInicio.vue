<template>
    <!-- ENCABEZADO: unidad, nombre del documento y CITE -->
    <div v-if="bloque.tipo === 'inf_encabezado'">
        <p :style="estilo.centroNegrita">{{ datos.titulo_superior }}</p>
        <p :style="estilo.centroNegrita">{{ datos.subtitulo_documento }}</p>
        <p :style="{ ...estilo.centroNegrita, marginBottom: '12pt' }">{{ datos.prefijo_cite }} <span :class="claseVariable">{{ datos.cite }}</span>/{{ datos.anio }}</p>
    </div>

    <!-- A / De / Ref. / Fecha, con la línea que cierra la cabecera -->
    <div v-else-if="bloque.tipo === 'inf_cabecera'">
        <table :style="estilo.tablaSinBorde">
            <tbody>
                <tr>
                    <td :style="estilo.rotulo">A</td>
                    <td :style="estilo.dosPuntos">:</td>
                    <td :style="estilo.valorCabecera">
                        <template v-for="(persona, idx) in destinatarios" :key="idx">
                            <p :style="{ ...estilo.linea, marginTop: idx ? '8pt' : '0' }">{{ persona.nombre }}</p>
                            <p :style="estilo.lineaNegrita">{{ persona.cargo }}</p>
                        </template>
                    </td>
                </tr>
                <!-- Vía (Informe de Cierre): solo si la plantilla la define en sus firmantes -->
                <tr v-if="via.length">
                    <td :style="estilo.rotulo">Vía</td>
                    <td :style="estilo.dosPuntos">:</td>
                    <td :style="estilo.valorCabecera">
                        <template v-for="(persona, idx) in via" :key="idx">
                            <p :style="{ ...estilo.linea, marginTop: idx ? '8pt' : '0' }">{{ persona.nombre }}</p>
                            <p :style="estilo.lineaNegrita">{{ persona.cargo }}</p>
                        </template>
                    </td>
                </tr>
                <tr>
                    <td :style="estilo.rotulo">De</td>
                    <td :style="estilo.dosPuntos">:</td>
                    <td :style="estilo.valorCabecera">
                        <p :style="estilo.linea"><span :class="claseVariable">{{ datos.remitente_nombre }}</span></p>
                        <p :style="estilo.lineaNegrita">{{ datos.remitente_cargo }}</p>
                    </td>
                </tr>
                <tr>
                    <td :style="estilo.rotulo">Ref.</td>
                    <td :style="estilo.dosPuntos">:</td>
                    <td :style="estilo.valorCabecera">
                        <p :style="estilo.lineaNegrita"><DocumentoTextoPlantilla :texto="datos.referencia" :datos="datosTexto" :clase-variable="claseVariable" /></p>
                    </td>
                </tr>
                <tr>
                    <td :style="estilo.rotulo">Fecha</td>
                    <td :style="estilo.dosPuntos">:</td>
                    <td :style="estilo.valorCabecera">
                        <p :style="estilo.linea">La Paz, <span :class="claseVariable">{{ fechaFormateada }}</span></p>
                    </td>
                </tr>
            </tbody>
        </table>
        <hr :style="estilo.lineaCierre" />
    </div>

    <!-- Párrafo justificado o línea suelta, con las marcas de la plantilla -->
    <p v-else-if="bloque.tipo === 'inf_parrafo'" :style="bloque.data.suelto ? estilo.parrafoSuelto : estilo.parrafo">
        <DocumentoTextoPlantilla :texto="bloque.data.texto" :datos="datosTexto" :clase-variable="claseVariable" />
    </p>

    <!-- Título de sección (1. ANTECEDENTES, ...) y título centrado de la tabla de depósitos -->
    <p v-else-if="bloque.tipo === 'inf_titulo'" :style="bloque.data.centrado ? estilo.tituloTabla : estilo.titulo">{{ bloque.data.texto }}</p>

    <!-- Depósitos bancarios: la cabecera y cada fila son bloques (paginan solos); en Word se unen en una tabla -->
    <table v-else-if="bloque.tipo === 'inf_depositos_cabecera'" :style="estilo.tabla" :data-grupo="bloque.data.grupo">
        <tbody>
            <tr>
                <td v-for="(columna, idx) in columnasDepositos" :key="idx" :style="celdaDeposito(idx, true)">{{ columna }}</td>
            </tr>
        </tbody>
    </table>
    <table v-else-if="bloque.tipo === 'inf_deposito_fila'" :style="estilo.tabla" :data-grupo="bloque.data.grupo">
        <tbody>
            <tr>
                <td :style="celdaDeposito(0)">{{ bloque.data.numero }}</td>
                <td :style="celdaDeposito(1)"><span :class="claseVariable">{{ bloque.data.deposito.cuenta }}</span></td>
                <td :style="celdaDeposito(2)"><span :class="claseVariable">{{ bloque.data.deposito.concepto }}</span></td>
                <td :style="celdaDeposito(3)"><span :class="claseVariable">{{ bloque.data.deposito.fecha }}</span></td>
                <td :style="celdaDeposito(4)"><span :class="claseVariable">{{ bloque.data.deposito.comprobante }}</span></td>
                <td :style="celdaDeposito(5)"><span :class="claseVariable">{{ bloque.data.deposito.monto }}</span></td>
            </tr>
        </tbody>
    </table>

    <!-- Cuadro del evento: una fila por bloque, rótulo y párrafos de la plantilla -->
    <table v-else-if="bloque.tipo === 'inf_resumen_fila'" :style="estilo.tabla" :data-grupo="bloque.data.grupo">
        <tbody>
            <tr>
                <td :style="celdaResumen(0)"><p :style="estilo.lineaNegrita">{{ bloque.data.fila.etiqueta }}</p></td>
                <td :style="celdaResumen(1)">
                    <p v-for="(parrafo, idx) in bloque.data.fila.parrafos || []" :key="idx" :style="estilo.parrafoCelda">
                        <DocumentoTextoPlantilla :texto="parrafo" :datos="datosTexto" :clase-variable="claseVariable" />
                    </p>
                    <!-- Cuadro de servicios adicionales (Informe de Cierre), dentro de la celda -->
                    <table v-if="bloque.data.servicios?.length" :style="{ ...estilo.tabla, marginBottom: '2pt' }">
                        <tbody>
                            <tr>
                                <td v-for="(columna, idx) in columnasServicios" :key="idx" :style="celdaServicio(idx, true)">{{ columna }}</td>
                            </tr>
                            <tr v-for="(servicio, sIdx) in bloque.data.servicios" :key="sIdx">
                                <td :style="celdaServicio(0)"><span :class="claseVariable">{{ servicio.nombre }}</span></td>
                                <td :style="celdaServicio(1)"><span :class="claseVariable">{{ servicio.cantidad }}</span></td>
                                <td :style="celdaServicio(2)"><span :class="claseVariable">{{ servicio.dias }}</span></td>
                                <td :style="celdaServicio(3)"><span :class="claseVariable">{{ servicio.tarifa }}</span></td>
                                <td :style="celdaServicio(4)"><span :class="claseVariable">{{ servicio.total }}</span></td>
                            </tr>
                            <tr>
                                <td colspan="4" :style="{ ...celdaServicio(3, true), width: '82%', textAlign: 'right' }">{{ datos.texto_total_servicios }}</td>
                                <td :style="{ ...celdaServicio(4, true), textAlign: 'right' }"><span :class="claseVariable">{{ datos.total_servicios }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Viñeta de conclusiones y recomendaciones (Word no lee la sangría: el punto va en el texto) -->
    <p v-else-if="bloque.tipo === 'inf_vineta'" :style="estilo.parrafo">
        •&nbsp;&nbsp;<DocumentoTextoPlantilla :texto="bloque.data.texto" :datos="datosTexto" :clase-variable="claseVariable" />
    </p>

    <!-- Fila de una tabla simple (garantía a devolver, evaluación del cliente): en Word se unen por data-grupo -->
    <table v-else-if="bloque.tipo === 'inf_tabla_fila'" :style="estilo.tabla" :data-grupo="bloque.data.grupo">
        <tbody>
            <tr>
                <td v-for="(celda, idx) in bloque.data.celdas" :key="idx" :style="celdaSimple(idx)">
                    <DocumentoTextoPlantilla :texto="String(celda ?? '')" :datos="datosTexto" :clase-variable="bloque.data.cabecera ? '' : claseVariable" />
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Títulos centrados de un anexo (empieza en hoja nueva: salto_pagina_manual antes) -->
    <div v-else-if="bloque.tipo === 'inf_anexo_titulo'" :style="{ marginBottom: '12pt' }">
        <p v-for="(linea, idx) in bloque.data.lineas" :key="idx" :style="estilo.centroNegrita">{{ linea }}</p>
    </div>

    <!-- Pie: hoja de ruta, moscas, adjuntos y copia -->
    <div v-else-if="bloque.tipo === 'inf_pie'" :style="{ marginTop: '12pt' }">
        <p v-if="datos.hoja_ruta_texto" :style="estilo.pie"><DocumentoTextoPlantilla :texto="datos.hoja_ruta_texto" :datos="datosTexto" :clase-variable="claseVariable" /></p>
        <p v-if="datos.moscas" :style="estilo.pie">{{ datos.moscas }}</p>
        <p v-if="datos.adjuntos" :style="estilo.pie">{{ datos.adjuntos }}</p>
        <p v-if="datos.copia" :style="estilo.pie">{{ datos.copia }}</p>
    </div>
</template>

<script setup>
// Bloques del Informe de Inicio. El mismo HTML es la vista previa y la fuente del Word (PhpWord lo convierte):
// solo estilos en línea que Word entiende (bordes "ancho color estilo" con color de 6 dígitos, ancho y letra en
// cada celda, margin-top/margin-bottom por separado). Sin clases de Tailwind que cambien el aspecto.
import { computed } from 'vue';
import DocumentoTextoPlantilla from './DocumentoTextoPlantilla.vue';

const props = defineProps({
    bloque: { type: Object, required: true },
    // Primera fila de una tabla al pasar a otra hoja: cierra su borde superior (solo en la vista previa)
    primeroDeHoja: { type: Boolean, default: false },
    datos: { type: Object, default: () => ({}) },
    datosTexto: { type: Object, default: () => ({}) },
    fechaFormateada: { type: String, default: '' },
    claseVariable: { type: String, default: '' }
});

const BORDE = '1px #000000 solid';
const FUENTE = { fontFamily: "'Century Gothic'", color: '#000000' };

const estilo = {
    centroNegrita: { ...FUENTE, fontSize: '11pt', fontWeight: 'bold', textAlign: 'center', marginTop: '0', marginBottom: '0' },
    tablaSinBorde: { width: '100%', borderCollapse: 'collapse' },
    rotulo: { ...FUENTE, fontSize: '11pt', width: '14%', verticalAlign: 'top', padding: '1pt 0' },
    dosPuntos: { ...FUENTE, fontSize: '11pt', width: '4%', verticalAlign: 'top', padding: '1pt 0' },
    valorCabecera: { ...FUENTE, fontSize: '11pt', width: '82%', verticalAlign: 'top', padding: '1pt 0 4pt 0' },
    linea: { ...FUENTE, fontSize: '11pt', marginTop: '0', marginBottom: '0' },
    lineaNegrita: { ...FUENTE, fontSize: '11pt', fontWeight: 'bold', marginTop: '0', marginBottom: '0' },
    lineaCierre: { border: 'none', borderTop: BORDE, marginTop: '4pt', marginBottom: '10pt' },
    parrafo: { ...FUENTE, fontSize: '11pt', textAlign: 'justify', marginTop: '0', marginBottom: '8pt', lineHeight: '1.15' },
    parrafoSuelto: { ...FUENTE, fontSize: '11pt', textAlign: 'left', marginTop: '0', marginBottom: '0', lineHeight: '1.15' },
    titulo: { ...FUENTE, fontSize: '11pt', fontWeight: 'bold', marginTop: '6pt', marginBottom: '6pt' },
    tituloTabla: { ...FUENTE, fontSize: '11pt', fontWeight: 'bold', textAlign: 'center', marginTop: '0', marginBottom: '4pt' },
    tabla: { width: '100%', borderCollapse: 'collapse' },
    parrafoCelda: { ...FUENTE, fontSize: '11pt', textAlign: 'justify', marginTop: '0', marginBottom: '2pt' },
    pie: { ...FUENTE, fontSize: '6pt', marginTop: '0', marginBottom: '0' }
};

const columnasDepositos = computed(() => (Array.isArray(props.datos.columnas_depositos) ? props.datos.columnas_depositos : []));

// Ancho (%) y alineación de cada columna de las tablas
const COLUMNAS_DEPOSITO = [
    { ancho: 6, alineacion: 'center' },
    { ancho: 30, alineacion: 'left' },
    { ancho: 24, alineacion: 'left' },
    { ancho: 12, alineacion: 'center' },
    { ancho: 14, alineacion: 'center' },
    { ancho: 14, alineacion: 'right' }
];
const COLUMNAS_RESUMEN = [35, 65];

// La primera fila de cada tabla lleva borde superior; las demás lo reciben de la anterior
const bordes = (conSuperior) => ({
    borderLeft: BORDE,
    borderRight: BORDE,
    borderBottom: BORDE,
    ...(conSuperior || props.primeroDeHoja ? { borderTop: BORDE } : {})
});

const celdaDeposito = (idx, cabecera = false) => ({
    ...FUENTE,
    ...bordes(cabecera),
    fontSize: '8pt',
    width: `${COLUMNAS_DEPOSITO[idx]?.ancho}%`,
    textAlign: cabecera ? 'center' : COLUMNAS_DEPOSITO[idx]?.alineacion,
    verticalAlign: 'middle',
    padding: '1pt 3pt',
    ...(cabecera ? { fontWeight: 'bold' } : {})
});

const celdaResumen = (idx) => ({
    ...FUENTE,
    ...bordes(props.bloque.data?.primera),
    fontSize: '11pt',
    width: `${COLUMNAS_RESUMEN[idx]}%`,
    verticalAlign: 'top',
    padding: '2pt 4pt'
});

const destinatarios = computed(() => (Array.isArray(props.datos.destinatarios) ? props.datos.destinatarios.filter(Boolean) : []));
const via = computed(() => (Array.isArray(props.datos.via) ? props.datos.via.filter(Boolean) : []));

// Cuadro de servicios adicionales (Informe de Cierre): todas sus celdas con borde, letra pequeña
const columnasServicios = computed(() => (Array.isArray(props.datos.columnas_servicios) ? props.datos.columnas_servicios : []));
const COLUMNAS_SERVICIO = [
    { ancho: 40, alineacion: 'left' },
    { ancho: 14, alineacion: 'center' },
    { ancho: 10, alineacion: 'center' },
    { ancho: 18, alineacion: 'right' },
    { ancho: 18, alineacion: 'right' }
];
const celdaServicio = (idx, cabecera = false) => ({
    ...FUENTE,
    border: BORDE,
    fontSize: '8pt',
    width: `${COLUMNAS_SERVICIO[idx]?.ancho}%`,
    textAlign: cabecera ? 'center' : COLUMNAS_SERVICIO[idx]?.alineacion,
    verticalAlign: 'middle',
    padding: '1pt 3pt',
    ...(cabecera ? { fontWeight: 'bold' } : {})
});

// Tabla simple: anchos (%) y tamaño de letra los da el bloque; la cabecera va en negrita y centrada
const celdaSimple = (idx) => ({
    ...FUENTE,
    ...bordes(props.bloque.data?.cabecera),
    fontSize: props.bloque.data?.tamano || '10pt',
    width: `${props.bloque.data?.anchos?.[idx] ?? 100 / (props.bloque.data?.celdas?.length || 1)}%`,
    textAlign: props.bloque.data?.cabecera ? 'center' : props.bloque.data?.alineaciones?.[idx] || 'left',
    verticalAlign: 'middle',
    padding: '1pt 3pt',
    ...(props.bloque.data?.cabecera ? { fontWeight: 'bold' } : {})
});
</script>
