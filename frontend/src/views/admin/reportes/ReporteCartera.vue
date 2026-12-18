<script setup>
import ReporteHoja from '@/components/reportes/ReporteHoja.vue';
import ReporteIndicadores from '@/components/reportes/ReporteIndicadores.vue';
import ReporteBarrasTecnico from '@/components/reportes/ReporteBarrasTecnico.vue';
import ReporteTablaTecnicos from '@/components/reportes/ReporteTablaTecnicos.vue';
import { formatDecimal } from '@/composables/useColoresGrafico';

const delTecnico = (t) => (e) => e.user_id === t.id;
const enCurso = (e) => !e.vencido && e.estado_codigo !== 'CONCLUIDO';

const tarjetas = (r) => [
    { titulo: 'Clientes atendidos', valor: r.resumen.clientes, icono: 'pi pi-building', detalle: 'Instituciones distintas' },
    { titulo: 'Cotizaciones', valor: r.resumen.cotizaciones, icono: 'pi pi-file', detalle: 'Con evento en el período', ver: { titulo: 'Cotizaciones del período', filtro: () => true } },
    { titulo: 'En curso', valor: r.resumen.en_curso, icono: 'pi pi-spinner', detalle: 'Ni concluidas ni vencidas', ver: { titulo: 'Cotizaciones en curso', filtro: enCurso } },
    {
        titulo: 'Técnicos con cartera',
        valor: `${r.tecnicos.filter((t) => t.cotizaciones > 0).length} de ${r.tecnicos.length}`,
        icono: 'pi pi-users',
        detalle: 'Técnicos con al menos una cotización'
    }
];

const seriesCartera = [
    { campo: 'clientes', label: 'Clientes', color: 'primarioSuave', titulo: (t) => `Cotizaciones de ${t.nombre}`, filtro: delTecnico },
    { campo: 'cotizaciones', label: 'Cotizaciones', color: 'primario', titulo: (t) => `Cotizaciones de ${t.nombre}`, filtro: delTecnico }
];

const seriesEstado = [
    { campo: 'en_curso', label: 'En curso', color: 'primario', titulo: (t) => `${t.nombre} · en curso`, filtro: (t) => (e) => e.user_id === t.id && enCurso(e) },
    { campo: 'concluidos', label: 'Concluidas', color: 'primarioSuave', titulo: (t) => `${t.nombre} · concluidas`, filtro: (t) => (e) => e.user_id === t.id && e.estado_codigo === 'CONCLUIDO' },
    { campo: 'vencidas', label: 'Vencidas', color: 'neutro', titulo: (t) => `${t.nombre} · vencidas`, filtro: (t) => (e) => e.user_id === t.id && e.vencido }
];

const columnas = [
    { campo: 'clientes', titulo: 'Clientes' },
    { campo: 'cotizaciones', titulo: 'Cotizaciones' },
    { campo: 'cotizaciones', titulo: 'Cotizaciones por cliente', formato: (v, t) => (t.clientes ? formatDecimal(v / t.clientes) : '—') },
    { campo: 'en_curso', titulo: 'En curso' },
    { campo: 'concluidos', titulo: 'Concluidas' },
    { campo: 'vencidas', titulo: 'Vencidas' }
];
</script>

<template>
    <ReporteHoja pregunta="¿Cuántos clientes atiende cada técnico?" descripcion="Tamaño y estado de la cartera de cada técnico comercial.">
        <template #default="{ reporte, ver }">
            <ReporteIndicadores :tarjetas="tarjetas(reporte)" @ver="ver" />
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                <ReporteBarrasTecnico titulo="Clientes y cotizaciones por técnico" descripcion="Un cliente puede tener varias cotizaciones." :tecnicos="reporte.tecnicos" :series="seriesCartera" @ver="ver" />
                <ReporteBarrasTecnico titulo="Estado de la cartera" descripcion="Cotizaciones en curso, concluidas y vencidas de cada técnico." :tecnicos="reporte.tecnicos" :series="seriesEstado" apilado @ver="ver" />
            </div>
            <ReporteTablaTecnicos
                titulo="Cartera por técnico"
                :tecnicos="reporte.tecnicos"
                :columnas="columnas"
                :totales="reporte.resumen"
                nota="Total de clientes: instituciones distintas. Una institución atendida por dos técnicos cuenta en la fila de cada uno, por eso la columna puede sumar más que el total."
                orden="clientes"
                @ver="ver"
            />
        </template>
    </ReporteHoja>
</template>
