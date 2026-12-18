<script setup>
import ReporteHoja from '@/components/reportes/ReporteHoja.vue';
import ReporteIndicadores from '@/components/reportes/ReporteIndicadores.vue';
import ReporteBarrasTecnico from '@/components/reportes/ReporteBarrasTecnico.vue';
import ReporteTablaTecnicos from '@/components/reportes/ReporteTablaTecnicos.vue';
import ReporteDispersionConversion from '@/components/reportes/ReporteDispersionConversion.vue';
import { formatDecimal } from '@/composables/useColoresGrafico';

const dias = (v) => (v === null || v === undefined ? '—' : `${formatDecimal(v)} d`);

const tarjetas = (r) => [
    {
        titulo: 'Pagaron el anticipo',
        valor: r.resumen.con_anticipo,
        icono: 'pi pi-check-circle',
        detalle: `${formatDecimal(r.resumen.porcentaje_anticipo)} % de las cotizaciones · validado por UAF`,
        ver: { titulo: 'Pagaron el anticipo', filtro: (e) => e.con_anticipo }
    },
    { titulo: 'Sin anticipo validado', valor: r.resumen.sin_anticipo, icono: 'pi pi-hourglass', detalle: 'No pagaron o UAF aún no valida', ver: { titulo: 'Sin anticipo validado', filtro: (e) => !e.con_anticipo } },
    { titulo: 'Días hasta el anticipo', valor: dias(r.resumen.dias_anticipo), icono: 'pi pi-clock', detalle: 'Promedio desde que se cotiza hasta que UAF valida' }
];

const seriesConversion = [
    { campo: 'con_anticipo', label: 'Pagaron', color: 'primario', titulo: (t) => `${t.nombre} · pagaron el anticipo`, filtro: (t) => (e) => e.user_id === t.id && e.con_anticipo },
    { campo: 'sin_anticipo', label: 'Sin anticipo', color: 'neutro', titulo: (t) => `${t.nombre} · sin anticipo`, filtro: (t) => (e) => e.user_id === t.id && !e.con_anticipo }
];

const seriesDias = [
    { campo: 'dias_anticipo', label: 'Días', color: 'primario', titulo: (t) => `${t.nombre} · pagaron el anticipo`, filtro: (t) => (e) => e.user_id === t.id && e.dias_anticipo !== null }
];

const columnas = [
    { campo: 'cotizaciones', titulo: 'Cotizaciones' },
    { campo: 'con_anticipo', titulo: 'Pagaron' },
    { campo: 'porcentaje_anticipo', titulo: '% que pagó', barra: true, formato: (v) => `${formatDecimal(v)} %` },
    { campo: 'dias_anticipo', titulo: 'Días hasta el anticipo', formato: dias }
];
</script>

<template>
    <ReporteHoja pregunta="¿Cuántos clientes pagan el anticipo?" descripcion="Cotizaciones que se concretan con el anticipo mínimo validado por UAF (la misma regla que reserva el espacio).">
        <template #default="{ reporte, ver }">
            <ReporteIndicadores :tarjetas="tarjetas(reporte)" @ver="ver" />
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                <ReporteBarrasTecnico titulo="Pagaron vs. sin anticipo" descripcion="Cotizaciones de cada técnico según si ya tienen el anticipo validado." :tecnicos="reporte.tecnicos" :series="seriesConversion" apilado @ver="ver" />
                <ReporteDispersionConversion :tecnicos="reporte.tecnicos" :resumen="reporte.resumen" @ver="ver" />
            </div>
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
                <ReporteBarrasTecnico titulo="Días hasta el anticipo" descripcion="Promedio por técnico: menos días, cierre más rápido." :tecnicos="reporte.tecnicos" :series="seriesDias" :formato="dias" @ver="ver" />
                <div class="xl:col-span-2">
                    <ReporteTablaTecnicos titulo="Conversión por técnico" :tecnicos="reporte.tecnicos" :columnas="columnas" :totales="reporte.resumen" orden="porcentaje_anticipo" @ver="ver" />
                </div>
            </div>
        </template>
    </ReporteHoja>
</template>
