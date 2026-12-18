<script setup>
import { ref, computed, onMounted } from 'vue';
import { useReporteComercial } from '@/composables/useReporteComercial';
import ModalExpedientesReporte from '@/components/reportes/ModalExpedientesReporte.vue';

// Marco común de cada hoja de Reportes: la pregunta, los filtros compartidos y el detalle de expedientes
defineProps({
    pregunta: { type: String, required: true },
    descripcion: { type: String, default: '' }
});

const { filtros, reporte, cargando, cargar } = useReporteComercial();
onMounted(cargar);

// Sin valor = todos (el Select muestra el placeholder y se limpia con la X)
const opcionesGestion = computed(() => (reporte.value?.filtros.gestiones || []).map((g) => ({ label: `Gestión ${g}`, value: g })));

const detalle = ref({ visible: false, titulo: '', expedientes: [] });
function ver({ titulo, filtro }) {
    detalle.value = { visible: true, titulo, expedientes: reporte.value.expedientes.filter(filtro) };
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="card !mb-0 flex flex-col gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-primary">Desempeño de los técnicos comerciales</span>
                <h2 class="text-xl font-bold text-surface-900 dark:text-surface-0 m-0 mt-1">{{ pregunta }}</h2>
                <p v-if="descripcion" class="text-sm text-surface-600 dark:text-surface-400 m-0 mt-1">{{ descripcion }}</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <Select v-model="filtros.gestion" :options="opcionesGestion" optionLabel="label" optionValue="value" placeholder="Todas las gestiones" showClear fluid />
                <Select v-model="filtros.tecnico_id" :options="reporte?.filtros.tecnicos || []" optionLabel="name" optionValue="id" placeholder="Todos los técnicos" filter showClear fluid />
                <Select v-model="filtros.evento_id" :options="reporte?.filtros.eventos || []" optionLabel="descripcion" optionValue="id" placeholder="Todos los tipos de evento" showClear fluid />
            </div>
        </div>

        <div v-if="!reporte" class="card !mb-0 flex justify-center py-12"><ProgressSpinner /></div>
        <div v-else :class="{ 'opacity-60 pointer-events-none': cargando }" class="flex flex-col gap-5 transition-opacity">
            <slot :reporte="reporte" :ver="ver" />
            <p class="text-xs font-semibold text-surface-600 dark:text-surface-400 m-0">Período según la fecha del evento. Haga clic en un gráfico, una tarjeta o una fila para ver los expedientes.</p>
        </div>

        <ModalExpedientesReporte v-model:visible="detalle.visible" :titulo="detalle.titulo" :expedientes="detalle.expedientes" />
    </div>
</template>
