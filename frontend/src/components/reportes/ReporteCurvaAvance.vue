<script setup>
import { computed } from 'vue';
import { useColoresGrafico, opcionesBase, partirEtiqueta, PLUGINS_GRAFICO } from '@/composables/useColoresGrafico';
import { useReporteComercial } from '@/composables/useReporteComercial';

// Curva de avance: % de las cotizaciones de cada técnico que llegó a cada etapa (una línea por técnico)
const props = defineProps({
    tecnicos: { type: Array, required: true },
    estados: { type: Array, required: true }
});

const emit = defineEmits(['ver']);
const colores = useColoresGrafico();
const { indiceTecnico } = useReporteComercial();

const conDatos = computed(() => props.tecnicos.filter((t) => t.cotizaciones > 0));
const porcentaje = (t, codigo) => Math.round(((t.embudo[codigo] || 0) * 100) / t.cotizaciones);

const datos = computed(() => {
    const paleta = colores.value.categoricos(10);
    return {
        labels: props.estados.map((e) => partirEtiqueta(e.nombre)),
        datasets: conDatos.value.map((t) => {
            const color = paleta[indiceTecnico(t.id) % paleta.length];
            return { label: t.nombre, data: props.estados.map((e) => porcentaje(t, e.codigo)), borderColor: color, backgroundColor: color, tension: 0, pointRadius: 4, pointHoverRadius: 6 };
        })
    };
});

const opciones = computed(() => {
    const base = opcionesBase(colores.value, { formatoValor: (v) => `${v} %` });
    base.scales.y.max = 100;
    base.scales.x.ticks.maxRotation = 0;
    base.scales.x.ticks.autoSkip = false;
    base.plugins.tooltip.callbacks.label = (ctx) => {
        const t = conDatos.value[ctx.datasetIndex];
        const codigo = props.estados[ctx.dataIndex].codigo;
        return ` ${t.nombre}: ${ctx.parsed.y} % (${t.embudo[codigo] || 0} de ${t.cotizaciones})`;
    };
    return base;
});

function seleccionar({ element }) {
    const tecnico = conDatos.value[element.datasetIndex];
    const estado = props.estados[element.index];
    emit('ver', { titulo: `${tecnico.nombre} · llegaron a ${estado.nombre}`, filtro: (e) => e.user_id === tecnico.id && e.estado_orden >= estado.orden });
}
</script>

<template>
    <div class="card !mb-0 flex flex-col gap-3">
        <div>
            <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0">Hasta dónde llegan las cotizaciones de cada técnico</h3>
            <p class="text-sm text-surface-600 dark:text-surface-400 m-0">Porcentaje de sus cotizaciones que llegó a cada etapa. Una curva que cae rápido indica cotizaciones que no avanzan.</p>
        </div>
        <Chart v-if="conDatos.length" type="line" :data="datos" :options="opciones" :plugins="PLUGINS_GRAFICO" class="h-[22rem]" @select="seleccionar" />
        <p v-else class="text-sm text-surface-600 dark:text-surface-400 m-0">Sin cotizaciones en el período.</p>
    </div>
</template>
