<template>
    <!-- Fases de ocupación: inicio y fin de cada fase del catálogo (premontaje, montaje, desmontaje, postmontaje) -->
    <div class="p-4 rounded-xl border border-surface-200 dark:border-surface-700 bg-surface-0 dark:bg-surface-900 space-y-3">
        <div class="flex items-center justify-between border-b border-surface-100 dark:border-surface-800 pb-2">
            <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">Ocupación del espacio</span>
            <span class="text-xs font-semibold text-surface-500 dark:text-surface-400">Antes y después del evento</span>
        </div>
        <p class="m-0 text-xs font-semibold text-surface-500 dark:text-surface-400">
            Puede dejarlas vacías si aún no se conocen. <span v-if="exigidas">{{ exigidas }} se piden al generar el Acta.</span>
        </p>
        <small v-if="errores.fases" data-error-campo="fases" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fases }}</small>

        <div v-for="(fila, idx) in modelValue" :key="fila.fase_ocupacion_id" class="grid grid-cols-1 sm:grid-cols-[8rem_1fr_1fr] gap-2 sm:gap-3 items-start">
            <span class="text-sm font-semibold text-surface-800 dark:text-surface-100 sm:pt-2">
                {{ nombreFase(fila.fase_ocupacion_id) }}
                <i v-if="bloqueo(fila)" v-tooltip.top="`Figura en un documento firmado: ${bloqueo(fila)}`" class="pi pi-lock text-xs text-surface-400" />
            </span>
            <div>
                <DatePicker
                    :modelValue="fila.fecha_inicio"
                    @update:modelValue="cambiar(idx, 'fecha_inicio', $event)"
                    showIcon
                    showClear
                    fluid
                    placeholder="Inicio"
                    dateFormat="dd/mm/yy"
                    :disabled="disabled || !!bloqueo(fila)"
                    :invalid="!!errores[`fases.${idx}.fecha_inicio`]"
                />
                <small v-if="errores[`fases.${idx}.fecha_inicio`]" :data-error-campo="`fases.${idx}.fecha_inicio`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`fases.${idx}.fecha_inicio`] }}</small>
            </div>
            <div>
                <DatePicker
                    :modelValue="fila.fecha_fin"
                    @update:modelValue="cambiar(idx, 'fecha_fin', $event)"
                    showIcon
                    showClear
                    fluid
                    placeholder="Fin"
                    dateFormat="dd/mm/yy"
                    :minDate="fila.fecha_inicio || undefined"
                    :disabled="disabled || !!bloqueo(fila)"
                    :invalid="!!errores[`fases.${idx}.fecha_fin`]"
                />
                <small v-if="errores[`fases.${idx}.fecha_fin`]" :data-error-campo="`fases.${idx}.fecha_fin`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`fases.${idx}.fecha_fin`] }}</small>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import cotizacionServices from '@/services/cotizacion.services';
import { filasFases } from '@/utils/fasesOcupacion';

// v-model: [{ fase_ocupacion_id, fecha_inicio: Date|null, fecha_fin: Date|null }] en el orden del catálogo
const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    // Fechas ya guardadas (Y-m-d) para armar las filas al abrir una cotización existente
    guardadas: { type: Array, default: () => [] },
    // Errores del 422 con la clave de Laravel (fases.N.fecha_inicio); se quitan al cambiar el valor
    errores: { type: Object, default: () => ({}) },
    disabled: { type: Boolean, default: false },
    // Fases que ya no se editan: { MONTAJE: 'título del documento firmado' } (datos_bloqueados del backend)
    bloqueadas: { type: Object, default: () => ({}) }
});
const emit = defineEmits(['update:modelValue', 'limpiar-error']);

const catalogo = ref([]);
const fase = (id) => catalogo.value.find((f) => Number(f.id) === Number(id));
const nombreFase = (id) => fase(id)?.nombre || '';
const bloqueo = (fila) => props.bloqueadas[fase(fila.fase_ocupacion_id)?.codigo];
// Se pueden dejar vacías al cotizar; las obligatorias las exige el backend al generar el Acta
const exigidas = computed(() => catalogo.value.filter((f) => f.obligatoria).map((f) => f.nombre).join(' y '));

const cambiar = (idx, campo, valor) => {
    const filas = props.modelValue.map((f, i) => (i === idx ? { ...f, [campo]: valor } : f));
    emit('update:modelValue', filas);
    emit('limpiar-error', `fases.${idx}.${campo}`);
};

onMounted(async () => {
    const res = await cotizacionServices.fasesOcupacion();
    catalogo.value = res.data || [];
    // Primera vez: una fila por fase del catálogo, con lo guardado si existe
    if (!props.modelValue.length) {
        emit('update:modelValue', filasFases(catalogo.value, props.guardadas));
    }
});
</script>
