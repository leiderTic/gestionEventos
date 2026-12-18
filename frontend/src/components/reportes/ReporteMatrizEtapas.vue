<script setup>
import { computed } from 'vue';

/**
 * Tabla resaltada (técnico × etapa): cuántos expedientes de cada técnico están hoy en cada etapa. El tono de la celda
 * crece con la cantidad (sobre el máximo de la tabla); la columna y la fila Total cuadran con las cotizaciones.
 */
const props = defineProps({
    tecnicos: { type: Array, required: true },
    estados: { type: Array, required: true }
});

const emit = defineEmits(['ver']);

const filas = computed(() => props.tecnicos.filter((t) => t.cotizaciones > 0));
const maximo = computed(() => Math.max(1, ...filas.value.flatMap((t) => props.estados.map((e) => t.por_estado[e.codigo] || 0))));
const totalEtapa = (codigo) => filas.value.reduce((suma, t) => suma + (t.por_estado[codigo] || 0), 0);
const total = computed(() => filas.value.reduce((suma, t) => suma + t.cotizaciones, 0));

// Relleno con el color primario del tema mezclado según la cantidad (sin colores fijos)
const intensidad = (n) => (n ? 15 + Math.round((n / maximo.value) * 70) : 0);
const estiloCelda = (n) => (n ? { backgroundColor: `color-mix(in srgb, var(--p-primary-500) ${intensidad(n)}%, transparent)` } : {});

function verCelda(tecnico, estado) {
    if (!tecnico.por_estado[estado.codigo]) return;
    emit('ver', { titulo: `${tecnico.nombre} · en ${estado.nombre}`, filtro: (e) => e.user_id === tecnico.id && e.estado_codigo === estado.codigo });
}
const verEtapa = (estado) => emit('ver', { titulo: `En ${estado.nombre}`, filtro: (e) => e.estado_codigo === estado.codigo });
const verTecnico = (t) => emit('ver', { titulo: `Cotizaciones de ${t.nombre}`, filtro: (e) => e.user_id === t.id });
</script>

<template>
    <div class="card !mb-0 flex flex-col gap-3">
        <div>
            <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0">Dónde están hoy los expedientes de cada técnico</h3>
            <p class="text-sm text-surface-600 dark:text-surface-400 m-0">Cantidad de expedientes por etapa actual. Más intenso = más expedientes detenidos en esa etapa.</p>
        </div>
        <div v-if="filas.length" class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr>
                        <th class="text-left text-xs font-bold text-surface-600 dark:text-surface-400 p-2">Técnico</th>
                        <th v-for="estado in estados" :key="estado.codigo" class="text-xs font-bold text-surface-600 dark:text-surface-400 p-2 text-center align-bottom min-w-20">{{ estado.nombre }}</th>
                        <th class="text-xs font-bold text-surface-900 dark:text-surface-0 p-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="t in filas" :key="t.id" class="border-t border-surface-200 dark:border-surface-700">
                        <td class="p-2 font-semibold text-surface-900 dark:text-surface-0 whitespace-nowrap cursor-pointer hover:text-primary" @click="verTecnico(t)">{{ t.nombre }}</td>
                        <td
                            v-for="estado in estados"
                            :key="estado.codigo"
                            class="p-2 text-center tabular-nums font-bold"
                            :class="[
                                t.por_estado[estado.codigo] ? 'cursor-pointer hover:outline hover:outline-2 hover:outline-primary' : 'text-surface-300 dark:text-surface-600',
                                intensidad(t.por_estado[estado.codigo]) > 55 ? 'text-primary-contrast' : 'text-surface-900 dark:text-surface-0'
                            ]"
                            :style="estiloCelda(t.por_estado[estado.codigo])"
                            @click="verCelda(t, estado)"
                        >
                            {{ t.por_estado[estado.codigo] || '·' }}
                        </td>
                        <td class="p-2 text-right tabular-nums font-bold text-surface-900 dark:text-surface-0">{{ t.cotizaciones }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-surface-300 dark:border-surface-600">
                        <td class="p-2 font-bold text-surface-900 dark:text-surface-0">Total</td>
                        <td v-for="estado in estados" :key="estado.codigo" class="p-2 text-center tabular-nums font-bold text-surface-900 dark:text-surface-0 cursor-pointer hover:text-primary" @click="verEtapa(estado)">
                            {{ totalEtapa(estado.codigo) }}
                        </td>
                        <td class="p-2 text-right tabular-nums font-bold text-surface-900 dark:text-surface-0">{{ total }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p v-else class="text-sm text-surface-600 dark:text-surface-400 m-0">Sin cotizaciones en el período.</p>
    </div>
</template>
