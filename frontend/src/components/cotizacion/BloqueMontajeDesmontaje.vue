<template>
    <!-- ===================== LOGÍSTICA INTERNA DEL EVENTO ===================== -->
    <p v-if="bloque.tipo === 'mon_log_titulo'" :style="estilo.tituloSubrayado">
        <DocumentoTextoPlantilla :texto="datos.titulo_documento" :datos="datosTexto" :clase-variable="claseVariable" />
    </p>

    <!-- Filas de la tabla única de la Logística (en Word se unen por data-grupo; rejilla de 4 columnas) -->
    <table v-else-if="bloque.tipo.startsWith('mon_log_')" :style="estilo.tabla" data-grupo="logistica">
        <tbody>
            <tr v-if="bloque.tipo === 'mon_log_seccion'">
                <td colspan="4" :style="{ ...celda(100), ...estilo.celdaSeccion }">{{ bloque.data.texto }}</td>
            </tr>

            <tr v-else-if="bloque.tipo === 'mon_log_cliente'">
                <td colspan="4" :style="celda(100)">
                    <p v-for="(linea, idx) in bloque.data.lineas" :key="idx" :style="{ ...estilo.texto, marginBottom: '6pt' }">
                        <DocumentoTextoPlantilla :texto="linea" :datos="datosTexto" :clase-variable="claseVariable" />
                    </p>
                </td>
            </tr>

            <tr v-else-if="bloque.tipo === 'mon_log_pares'">
                <template v-for="(par, idx) in bloque.data.pares" :key="idx">
                    <td :style="{ ...celda(25), ...estilo.rotulo }">{{ par.etiqueta }}</td>
                    <td :colspan="bloque.data.pares.length === 1 ? 3 : 1" :style="celda(bloque.data.pares.length === 1 ? 75 : 25)">
                        <p :style="estilo.texto"><DocumentoTextoPlantilla :texto="par.valor" :datos="datosTexto" :clase-variable="claseVariable" /></p>
                    </td>
                </template>
            </tr>

            <tr v-else-if="bloque.tipo === 'mon_log_area'">
                <td colspan="4" :style="celda(100)">
                    <p :style="{ ...estilo.textoNegrita, marginBottom: '6pt' }">{{ bloque.data.titulo }}</p>
                    <p v-for="(item, idx) in bloque.data.items" :key="idx" :style="estilo.item">
                        ✓ <DocumentoTextoPlantilla :texto="item.texto" :datos="{ ...datosTexto, ...item.datos }" :clase-variable="claseVariable" />
                    </p>
                </td>
            </tr>

            <tr v-else-if="bloque.tipo === 'mon_log_observaciones'">
                <td colspan="4" :style="celda(100)">
                    <p :style="{ ...estilo.textoNegrita, textAlign: 'center', marginBottom: '4pt' }">{{ datos.titulo_observaciones }}</p>
                    <p :style="estilo.texto">{{ datos.observaciones }}</p>
                </td>
            </tr>

            <tr v-else-if="bloque.tipo === 'mon_log_firmas'">
                <td colspan="2" :style="celda(50)">
                    <!-- Espacio para la firma: renglones en blanco (Word no respeta el alto de la celda) -->
                    <p v-for="n in 4" :key="n" :style="estilo.texto">&nbsp;</p>
                    <p :style="estilo.textoNegrita">{{ datos.rotulo_orden }} <span :class="claseVariable" :style="estilo.normal">{{ datos.orden_tomada_por }}</span></p>
                </td>
                <td colspan="2" :style="celda(50)">
                    <!-- Espacio para la firma: renglones en blanco (Word no respeta el alto de la celda) -->
                    <p v-for="n in 4" :key="n" :style="estilo.texto">&nbsp;</p>
                    <p :style="estilo.textoNegrita">{{ datos.rotulo_jefe }} <span :class="claseVariable" :style="estilo.normal">{{ datos.jefe_unidad }}</span></p>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- ===================== NOTA INTERNA A SEGURIDAD ===================== -->
    <div v-else-if="bloque.tipo === 'mon_seg_cabecera'">
        <p :style="estilo.linea"><DocumentoTextoPlantilla :texto="datos.lugar_fecha" :datos="datosTexto" :clase-variable="claseVariable" /></p>
        <p :style="{ ...estilo.lineaNegrita, marginBottom: '14pt' }">{{ datos.prefijo_cite }} <span :class="claseVariable">{{ datos.cite }}</span>/{{ datos.anio }}</p>
        <p :style="estilo.linea">{{ datos.tratamiento }}</p>
        <p :style="estilo.linea"><span :class="claseVariable">{{ datos.destinatario_nombre }}</span></p>
        <p :style="estilo.lineaNegrita">{{ datos.destinatario_cargo }}</p>
        <p :style="estilo.lineaNegrita">{{ datos.destinatario_entidad }}</p>
        <p :style="{ ...estilo.linea, textDecoration: 'underline', marginBottom: '12pt' }">{{ datos.presente }}</p>
    </div>

    <p v-else-if="bloque.tipo === 'mon_seg_referencia'" :style="estilo.referencia">
        <DocumentoTextoPlantilla :texto="datos.referencia" :datos="datosTexto" :clase-variable="claseVariable" />
    </p>

    <p v-else-if="bloque.tipo === 'mon_parrafo'" :style="estilo.parrafo">
        <DocumentoTextoPlantilla :texto="bloque.data.texto" :datos="datosTexto" :clase-variable="claseVariable" />
    </p>

    <div v-else-if="bloque.tipo === 'mon_seg_pie'" :style="{ marginTop: '18pt' }">
        <p v-if="datos.moscas" :style="estilo.pie">{{ datos.moscas }}</p>
        <p v-if="datos.copia" :style="estilo.pie">{{ datos.copia }}</p>
    </div>

    <!-- Horarios: cabecera, título de grupo y filas (en Word, una sola tabla de 5 columnas) -->
    <table v-else-if="bloque.tipo.startsWith('mon_seg_')" :style="estilo.tabla" data-grupo="horarios_seguridad">
        <tbody>
            <tr v-if="bloque.tipo === 'mon_seg_horarios_cabecera'">
                <td v-for="(columna, idx) in columnasHorarios" :key="idx" :style="celdaHorario(idx, true)">{{ columna }}</td>
            </tr>
            <tr v-else-if="bloque.tipo === 'mon_seg_horarios_grupo'">
                <td colspan="5" :style="{ ...celdaHorario(-1), fontWeight: 'bold', textAlign: 'center' }">{{ bloque.data.titulo }}</td>
            </tr>
            <tr v-else-if="bloque.tipo === 'mon_seg_horarios_fila'">
                <td :style="celdaHorario(0)"><span :class="claseVariable">{{ bloque.data.fila.fecha_texto }}</span></td>
                <td :style="celdaHorario(1)">
                    <p :style="estilo.celdaNegrita">{{ bloque.data.fila.actividad }}</p>
                    <p :style="estilo.celdaNegrita"><span :class="claseVariable">{{ bloque.data.fila.ambiente }}</span></p>
                </td>
                <td :style="celdaHorario(2)">• <span :class="claseVariable">{{ bloque.data.fila.lugar_acceso }}</span></td>
                <td :style="celdaHorario(3)"><span :class="claseVariable">{{ bloque.data.fila.hora_ingreso }}</span></td>
                <td :style="celdaHorario(4)"><span :class="claseVariable">{{ bloque.data.fila.hora_salida }}</span></td>
            </tr>
        </tbody>
    </table>

    <!-- ===================== FORMULARIO DE REGISTRO DE VEHÍCULOS ===================== -->
    <div v-else-if="bloque.tipo === 'mon_veh_encabezado'" :style="{ marginBottom: '14pt' }">
        <p :style="{ ...estilo.centro, fontWeight: 'bold', textDecoration: 'underline' }">{{ datos.titulo_documento }}</p>
        <p :style="estilo.centro">{{ datos.subtitulo }}</p>
    </div>

    <p v-else-if="bloque.tipo === 'mon_veh_linea'" :style="{ ...estilo.lineaVehiculo, marginBottom: '10pt' }">
        <DocumentoTextoPlantilla :texto="bloque.data.texto" :datos="datosTexto" :clase-variable="claseVariable" />
    </p>

    <table v-else-if="bloque.tipo.startsWith('mon_veh_')" :style="estilo.tabla" data-grupo="vehiculos">
        <tbody>
            <tr v-if="bloque.tipo === 'mon_veh_cabecera'">
                <td v-for="(columna, idx) in columnasVehiculos" :key="idx" :style="celdaVehiculo(idx, true)">{{ columna }}</td>
            </tr>
            <tr v-else-if="bloque.tipo === 'mon_veh_fila'">
                <td :style="celdaVehiculo(0)">{{ bloque.data.numero }}</td>
                <td :style="celdaVehiculo(1)"><span :class="claseVariable">{{ bloque.data.vehiculo.placa }}</span></td>
                <td :style="celdaVehiculo(2)"><span :class="claseVariable">{{ bloque.data.vehiculo.fecha_ingreso_texto }}</span></td>
                <td :style="celdaVehiculo(3)"><span :class="claseVariable">{{ bloque.data.vehiculo.fecha_salida_texto }}</span></td>
            </tr>
        </tbody>
    </table>
</template>

<script setup>
// Bloques de los documentos de Montaje y desmontaje (Logística, Nota a Seguridad y Registro de Vehículos). Como en
// BloqueInformeInicio, el mismo HTML es la vista previa y la fuente del Word: solo estilos en línea que Word
// entiende (bordes "ancho #RRGGBB estilo", ancho y letra en cada celda, margin-top/margin-bottom por separado).
import { computed } from 'vue';
import DocumentoTextoPlantilla from './DocumentoTextoPlantilla.vue';

const props = defineProps({
    bloque: { type: Object, required: true },
    // Primera fila de una tabla al pasar a otra hoja: cierra su borde superior (solo en la vista previa)
    primeroDeHoja: { type: Boolean, default: false },
    datos: { type: Object, default: () => ({}) },
    datosTexto: { type: Object, default: () => ({}) },
    claseVariable: { type: String, default: '' }
});

const BORDE = '1px #000000 solid';
const FUENTE = { fontFamily: "'Century Gothic'", color: '#000000' };
// Fondo de los títulos de sección de la Logística (formato oficial)
const AZUL_SECCION = '#0070C0';

const estilo = {
    tabla: { width: '100%', borderCollapse: 'collapse' },
    tituloSubrayado: { ...FUENTE, fontSize: '11pt', fontWeight: 'bold', textAlign: 'center', textDecoration: 'underline', marginTop: '0', marginBottom: '8pt' },
    celdaSeccion: { backgroundColor: AZUL_SECCION, color: '#FFFFFF', fontWeight: 'bold', textAlign: 'center' },
    texto: { ...FUENTE, fontSize: '10pt', marginTop: '0', marginBottom: '0' },
    textoNegrita: { ...FUENTE, fontSize: '10pt', fontWeight: 'bold', marginTop: '0', marginBottom: '0' },
    normal: { fontWeight: 'normal' },
    rotulo: { fontWeight: 'bold' },
    item: { ...FUENTE, fontSize: '10pt', textAlign: 'justify', marginTop: '0', marginBottom: '6pt' },
    linea: { ...FUENTE, fontSize: '10pt', marginTop: '0', marginBottom: '0' },
    lineaNegrita: { ...FUENTE, fontSize: '10pt', fontWeight: 'bold', marginTop: '0', marginBottom: '0' },
    referencia: { ...FUENTE, fontSize: '10pt', fontWeight: 'bold', textAlign: 'right', marginTop: '0', marginBottom: '12pt' },
    parrafo: { ...FUENTE, fontSize: '10pt', textAlign: 'justify', marginTop: '0', marginBottom: '10pt', lineHeight: '1.15' },
    celdaNegrita: { ...FUENTE, fontSize: '8pt', fontWeight: 'bold', marginTop: '0', marginBottom: '0' },
    pie: { ...FUENTE, fontSize: '6pt', marginTop: '0', marginBottom: '0' },
    centro: { ...FUENTE, fontSize: '10.5pt', textAlign: 'center', marginTop: '0', marginBottom: '0' },
    lineaVehiculo: { ...FUENTE, fontSize: '10.5pt', marginTop: '0' }
};

// La primera fila de cada tabla lleva borde superior; las demás lo reciben de la anterior
const bordes = (conSuperior) => ({
    borderLeft: BORDE,
    borderRight: BORDE,
    borderBottom: BORDE,
    ...(conSuperior || props.primeroDeHoja ? { borderTop: BORDE } : {})
});

const celda = (ancho) => ({
    ...FUENTE,
    ...bordes(props.bloque.data?.primera),
    fontSize: '10pt',
    width: `${ancho}%`,
    verticalAlign: 'top',
    padding: '2pt 4pt'
});

const columnasHorarios = computed(() => (Array.isArray(props.datos.columnas_horarios) ? props.datos.columnas_horarios : []));
const ANCHOS_HORARIO = [12, 30, 38, 10, 10];
const celdaHorario = (idx, cabecera = false) => ({
    ...FUENTE,
    ...bordes(cabecera),
    fontSize: '8pt',
    width: idx < 0 ? '100%' : `${ANCHOS_HORARIO[idx]}%`,
    textAlign: idx === 1 || idx === 2 ? 'left' : 'center',
    verticalAlign: 'middle',
    padding: '1pt 3pt',
    ...(cabecera ? { fontWeight: 'bold', textAlign: 'center' } : {})
});

const columnasVehiculos = computed(() => (Array.isArray(props.datos.columnas) ? props.datos.columnas : []));
const ANCHOS_VEHICULO = [9, 38, 27, 26];
const celdaVehiculo = (idx, cabecera = false) => ({
    ...FUENTE,
    ...bordes(cabecera),
    fontSize: '9pt',
    width: `${ANCHOS_VEHICULO[idx]}%`,
    textAlign: 'center',
    verticalAlign: 'middle',
    padding: '1pt 3pt',
    ...(cabecera ? { fontWeight: 'bold' } : {})
});
</script>
