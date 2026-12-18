<script setup>
import { computed } from 'vue';
import { useColoresGrafico, opcionesBase, PLUGINS_GRAFICO, formatDecimal } from '@/composables/useColoresGrafico';
import { useReporteComercial } from '@/composables/useReporteComercial';

/**
 * Dispersión volumen vs. conversión: un punto por técnico (cotizaciones en X, % que pagó el anticipo en Y). Las líneas
 * punteadas son el promedio de cotizaciones por técnico y la conversión del período: dividen el gráfico en cuadrantes.
 */
const props = defineProps({
    tecnicos: { type: Array, required: true },
    resumen: { type: Object, required: true }
});

const emit = defineEmits(['ver']);
const colores = useColoresGrafico();
const { indiceTecnico } = useReporteComercial();

const puntos = computed(() => props.tecnicos.filter((t) => t.cotizaciones > 0));
const promedioCotizaciones = computed(() => (puntos.value.length ? puntos.value.reduce((s, t) => s + t.cotizaciones, 0) / puntos.value.length : 0));
// Margen a la derecha y arriba para que el nombre del punto no se corte
const maxX = computed(() => Math.ceil(Math.max(...puntos.value.map((t) => t.cotizaciones), 1) * 1.2) + 1);

const datos = computed(() => {
    const paleta = colores.value.categoricos(10);
    const guia = { type: 'line', borderColor: colores.value.textoSecundario, borderDash: [5, 5], borderWidth: 1, pointRadius: 0, datalabels: { display: false } };
    return {
        datasets: [
            {
                type: 'scatter',
                label: 'Técnicos',
                data: puntos.value.map((t) => ({ x: t.cotizaciones, y: t.porcentaje_anticipo })),
                backgroundColor: puntos.value.map((t) => paleta[indiceTecnico(t.id) % paleta.length]),
                pointRadius: 9,
                pointHoverRadius: 11,
                datalabels: { display: true, align: 'top', offset: 8, color: colores.value.texto, font: { weight: 'bold', size: 11 }, formatter: (_, ctx) => puntos.value[ctx.dataIndex].nombre }
            },
            { ...guia, label: 'Conversión del período', data: [{ x: 0, y: props.resumen.porcentaje_anticipo }, { x: maxX.value, y: props.resumen.porcentaje_anticipo }] },
            { ...guia, label: 'Promedio de cotizaciones', data: [{ x: promedioCotizaciones.value, y: 0 }, { x: promedioCotizaciones.value, y: 100 }] }
        ]
    };
});

const opciones = computed(() => {
    const base = opcionesBase(colores.value, { leyenda: false });
    base.layout = { padding: { top: 24, right: 16 } };
    base.scales = {
        x: { type: 'linear', min: 0, max: maxX.value, title: { display: true, text: 'Cotizaciones', color: colores.value.texto }, ticks: { color: colores.value.textoSecundario, precision: 0 }, grid: { color: colores.value.borde } },
        y: { min: 0, max: 100, title: { display: true, text: '% que pagó el anticipo', color: colores.value.texto }, ticks: { color: colores.value.textoSecundario, callback: (v) => `${v} %` }, grid: { color: colores.value.borde } }
    };
    base.plugins.tooltip.filter = (item) => item.datasetIndex === 0;
    base.plugins.tooltip.callbacks.label = (ctx) => {
        const t = puntos.value[ctx.dataIndex];
        return ` ${t.nombre}: ${t.cotizaciones} cotizaciones · ${formatDecimal(t.porcentaje_anticipo)} % pagó (${t.con_anticipo})`;
    };
    return base;
});

function seleccionar({ element }) {
    if (element.datasetIndex !== 0) return;
    const t = puntos.value[element.index];
    emit('ver', { titulo: `Cotizaciones de ${t.nombre}`, filtro: (e) => e.user_id === t.id });
}
</script>

<template>
    <div class="card !mb-0 h-full flex flex-col gap-3">
        <div>
            <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0">Volumen vs. conversión</h3>
            <p class="text-sm text-surface-600 dark:text-surface-400 m-0">
                Arriba a la derecha: cotiza mucho y concreta. Abajo a la derecha: cotiza mucho y concreta poco. Líneas punteadas: promedios del período.
            </p>
        </div>
        <Chart v-if="puntos.length" type="scatter" :data="datos" :options="opciones" :plugins="PLUGINS_GRAFICO" class="h-[20rem]" @select="seleccionar" />
        <p v-else class="text-sm text-surface-600 dark:text-surface-400 m-0">Sin cotizaciones en el período.</p>
    </div>
</template>
