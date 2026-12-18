<script setup>
/**
 * Tabla por técnico comercial. columnas: [{ campo, titulo, formato?(valor, t), barra?: true }]; `barra` dibuja el
 * porcentaje con una barra de progreso. Una fila abre los expedientes del técnico. `totales` (el resumen del reporte)
 * escribe la fila Total con las mismas cifras de las tarjetas, para que la tabla cuadre con ellas.
 */
defineProps({
    titulo: { type: String, required: true },
    totales: { type: Object, default: null },
    nota: { type: String, default: '' },
    tecnicos: { type: Array, required: true },
    columnas: { type: Array, required: true },
    orden: { type: String, default: 'cotizaciones' }
});

const emit = defineEmits(['ver']);
const formatear = (col, fila) => (col.formato ? col.formato(fila[col.campo], fila) : fila[col.campo]);
const ver = (t) => emit('ver', { titulo: `Cotizaciones de ${t.nombre}`, filtro: (e) => e.user_id === t.id });
</script>

<template>
    <div class="card !mb-0 flex flex-col gap-3">
        <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0">{{ titulo }}</h3>
        <DataTable :value="tecnicos" :sortField="orden" :sortOrder="-1" size="small" stripedRows rowHover class="text-sm" @row-click="ver($event.data)">
            <Column field="nombre" header="Técnico" sortable :footer="totales ? 'Total' : undefined">
                <template #body="{ data }"><span class="font-semibold text-surface-900 dark:text-surface-0">{{ data.nombre }}</span></template>
            </Column>
            <!-- Cifras a la derecha, para compararlas de un vistazo -->
            <Column v-for="col in columnas" :key="col.titulo" :field="col.campo" :header="col.titulo" sortable :pt="{ columnHeaderContent: { class: 'justify-end' } }">
                <template #body="{ data }">
                    <div v-if="col.barra" class="flex items-center justify-end gap-2 min-w-36">
                        <ProgressBar :value="data[col.campo]" :showValue="false" class="!h-2 flex-1" />
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-200 w-14 text-right">{{ formatear(col, data) }}</span>
                    </div>
                    <div v-else class="text-right tabular-nums">{{ formatear(col, data) }}</div>
                </template>
                <template v-if="totales" #footer>
                    <div class="text-right tabular-nums font-bold">{{ formatear(col, totales) }}</div>
                </template>
            </Column>
        </DataTable>
        <p v-if="nota" class="text-xs font-semibold text-surface-600 dark:text-surface-400 m-0">{{ nota }}</p>
    </div>
</template>
