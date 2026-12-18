<script setup>
import { computed } from 'vue';
import { useColoresGrafico, opcionesBase, PLUGINS_GRAFICO } from '@/composables/useColoresGrafico';

/**
 * Barras por técnico comercial. series: [{ campo, label, color: 'primario'|'primarioSuave'|'neutro', titulo(t), filtro(t) }]
 * `titulo` y `filtro` arman la lista de expedientes al hacer clic en una barra.
 */
const props = defineProps({
    titulo: { type: String, required: true },
    descripcion: { type: String, default: '' },
    tecnicos: { type: Array, required: true },
    series: { type: Array, required: true },
    apilado: { type: Boolean, default: false },
    // Horizontal por defecto: los nombres de los técnicos se leen sin inclinarse
    horizontal: { type: Boolean, default: true },
    formato: { type: Function, default: (v) => v },
    // Tope del eje de valores (p. ej. 100 para porcentajes)
    maximo: { type: Number, default: null },
    alto: { type: String, default: 'h-[20rem]' }
});

const emit = defineEmits(['ver']);
const colores = useColoresGrafico();

// Solo técnicos con cotizaciones en el período (los que no tienen siguen en las tablas, con sus ceros)
const conDatos = computed(() => props.tecnicos.filter((t) => t.cotizaciones > 0));

const datos = computed(() => ({
    labels: conDatos.value.map((t) => t.nombre),
    datasets: props.series.map((s) => ({
        label: s.label,
        // null = sin dato (no se dibuja); 0 es un valor real
        data: conDatos.value.map((t) => t[s.campo] ?? null),
        backgroundColor: colores.value[s.color || 'primario'],
        textoSobre: (s.color || 'primario') === 'primario' ? colores.value.sobrePrimario : colores.value.sobreSuave,
        borderRadius: props.apilado ? 0 : 4,
        maxBarThickness: 36
    }))
}));

const opciones = computed(() => opcionesBase(colores.value, { horizontal: props.horizontal, apilado: props.apilado, leyenda: props.series.length > 1, formatoValor: props.formato, etiquetas: true, maximo: props.maximo }));

function seleccionar({ element }) {
    const tecnico = conDatos.value[element.index];
    const serie = props.series[element.datasetIndex];
    if (serie.filtro) emit('ver', { titulo: serie.titulo ? serie.titulo(tecnico) : tecnico.nombre, filtro: serie.filtro(tecnico) });
}
</script>

<template>
    <div class="card !mb-0 h-full flex flex-col gap-3">
        <div>
            <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0">{{ titulo }}</h3>
            <p v-if="descripcion" class="text-sm text-surface-600 dark:text-surface-400 m-0">{{ descripcion }}</p>
        </div>
        <Chart v-if="conDatos.length" type="bar" :data="datos" :options="opciones" :plugins="PLUGINS_GRAFICO" :class="alto" @select="seleccionar" />
        <p v-else class="text-sm text-surface-600 dark:text-surface-400 m-0">Sin cotizaciones en el período.</p>
    </div>
</template>
