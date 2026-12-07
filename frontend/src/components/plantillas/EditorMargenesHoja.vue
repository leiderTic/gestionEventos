<template>
    <div class="space-y-2.5">
        <div class="flex items-center justify-between">
            <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase">
                <i class="pi pi-arrows-alt text-primary mr-1"></i> Márgenes de la Hoja
            </label>
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold text-muted-color">{{ propios ? 'Propios' : 'De la hoja base' }}</span>
                <InputSwitch :model-value="propios" @update:model-value="alternar" />
            </div>
        </div>
        <p class="text-xs text-muted-color m-0">
            Carta 21,59 × 27,94 cm. Sin márgenes propios se usan los de la hoja base (los de las notas).
        </p>
        <div v-if="propios" class="grid grid-cols-2 sm:grid-cols-5 gap-2">
            <div v-for="campo in CAMPOS" :key="campo.clave">
                <label class="block text-xs font-semibold text-muted-color mb-0.5">{{ campo.etiqueta }}</label>
                <InputNumber
                    :model-value="modelValue[campo.clave]"
                    :min="0"
                    :max="10"
                    :min-fraction-digits="2"
                    :max-fraction-digits="2"
                    suffix=" cm"
                    fluid
                    class="text-xs"
                    @update:model-value="(valor) => actualizar(campo.clave, valor)"
                />
            </div>
        </div>
    </div>
</template>

<script setup>
// Márgenes propios de una plantilla (contenido_estatico.margenes). null = los de la hoja base.
import { computed } from 'vue';
import { MARGENES_BASE } from '@/utils/hojaCarta';

const props = defineProps({
    modelValue: { type: Object, default: null }
});
const emit = defineEmits(['update:modelValue']);

const CAMPOS = [
    { clave: 'superior', etiqueta: 'Superior' },
    { clave: 'inferior', etiqueta: 'Inferior' },
    { clave: 'izquierdo', etiqueta: 'Izquierdo' },
    { clave: 'derecho', etiqueta: 'Derecho' },
    { clave: 'encabezado', etiqueta: 'Logos (desde arriba)' }
];

const propios = computed(() => !!props.modelValue && typeof props.modelValue === 'object');

const alternar = (activar) => emit('update:modelValue', activar ? { ...MARGENES_BASE } : null);
const actualizar = (clave, valor) => emit('update:modelValue', { ...props.modelValue, [clave]: valor ?? 0 });
</script>
