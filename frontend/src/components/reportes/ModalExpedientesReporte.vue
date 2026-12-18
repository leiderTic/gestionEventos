<script setup>
import { useRouter } from 'vue-router';
import { formatMonedaCompacta, formatFechaCorta, presentacionEstado } from '@/utils/cotizacionProcesos';

defineProps({
    visible: { type: Boolean, default: false },
    titulo: { type: String, default: '' },
    expedientes: { type: Array, default: () => [] }
});

const emit = defineEmits(['update:visible']);
const router = useRouter();

const abrir = (expediente) => router.push(`/admin/cotizacion/${expediente.id}`);
</script>

<template>
    <Dialog :visible="visible" modal :header="titulo" :style="{ width: '64rem' }" :breakpoints="{ '1199px': '90vw' }" @update:visible="emit('update:visible', $event)">
        <DataTable :value="expedientes" size="small" stripedRows rowHover paginator :rows="10" class="text-sm" @row-click="abrir($event.data)">
            <template #empty>No hay expedientes.</template>
            <Column field="codigo" header="Código" sortable>
                <template #body="{ data }"><span class="text-xs font-bold tracking-wide text-primary">{{ data.codigo }}</span></template>
            </Column>
            <Column field="nombre_evento" header="Evento" sortable>
                <template #body="{ data }">
                    <div class="font-semibold text-surface-900 dark:text-surface-0">{{ data.nombre_evento }}</div>
                    <div class="text-xs font-semibold text-surface-600 dark:text-surface-400">{{ data.instituciones.join(', ') || 'Sin cliente' }}</div>
                </template>
            </Column>
            <Column field="tecnico" header="Técnico" sortable />
            <Column field="fecha_ini" header="Fecha del evento" sortable>
                <template #body="{ data }">{{ formatFechaCorta(data.fecha_ini) }}</template>
            </Column>
            <Column field="estado_orden" header="Etapa" sortable>
                <template #body="{ data }">
                    <Tag :value="data.estado_nombre" :severity="presentacionEstado(data.estado_codigo).severity" :icon="presentacionEstado(data.estado_codigo).icon" />
                </template>
            </Column>
            <Column field="monto_total" header="Monto (Bs)" sortable class="text-right">
                <template #body="{ data }">{{ formatMonedaCompacta(data.monto_total) }}</template>
            </Column>
            <Column field="con_anticipo" header="Anticipo" sortable class="text-center">
                <template #body="{ data }">
                    <i v-if="data.con_anticipo" v-tooltip.top="'Anticipo validado por UAF'" class="pi pi-check-circle text-primary" />
                    <i v-else class="pi pi-minus text-surface-400" />
                </template>
            </Column>
        </DataTable>
    </Dialog>
</template>
