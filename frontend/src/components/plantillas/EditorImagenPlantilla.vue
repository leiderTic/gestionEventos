<template>
    <div class="p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-2.5">
        <div class="flex items-center gap-3">
            <div class="w-16 h-12 bg-white rounded-lg p-1.5 flex items-center justify-center border border-surface-200 dark:border-surface-600 shrink-0">
                <img v-if="modelValue" :src="modelValue" :alt="etiqueta" class="max-h-full max-w-full object-contain" />
                <i v-else class="pi pi-image text-surface-400"></i>
            </div>
            <div class="min-w-0 flex-1">
                <span class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">{{ etiqueta }}</span>
                <span class="block text-sm text-muted-color truncate">{{ modelValue ? nombreArchivo : 'Sin imagen' }}</span>
            </div>
        </div>
        <div class="flex items-center gap-2 pt-1 border-t border-surface-200/60 dark:border-surface-700/60">
            <label class="text-xs px-2.5 py-1.5 rounded-lg bg-surface-0 dark:bg-surface-700 hover:bg-surface-100 dark:hover:bg-surface-600 border border-surface-200 dark:border-surface-600 text-surface-700 dark:text-surface-200 cursor-pointer flex items-center gap-1.5 font-semibold">
                <i :class="subiendo ? 'pi pi-spin pi-spinner' : 'pi pi-upload'" class="text-primary"></i>
                <span>{{ subiendo ? 'Subiendo...' : 'Cambiar imagen' }}</span>
                <input type="file" accept="image/*" class="hidden" :disabled="subiendo" @change="subir" />
            </label>
            <button
                v-if="modelValue"
                type="button"
                class="text-xs px-2.5 py-1.5 rounded-lg bg-surface-0 dark:bg-surface-700 hover:bg-surface-100 dark:hover:bg-surface-600 border border-surface-200 dark:border-surface-600 text-muted-color cursor-pointer flex items-center gap-1.5 font-semibold"
                @click="emit('update:modelValue', '')"
            >
                <i class="pi pi-times"></i>
                <span>Quitar</span>
            </button>
        </div>
    </div>
</template>

<script setup>
// Una imagen de la hoja que pertenece a la plantilla (p. ej. las del pie de página): vista previa, subir y quitar.
import { ref, computed } from 'vue';
import plantillaDocumentoServices from '@/services/plantillaDocumento.services';
import { useAvisar } from '@/composables/useAvisar';

const props = defineProps({
    modelValue: { type: String, default: '' },
    etiqueta: { type: String, required: true },
    // Carpeta de destino en el servidor (tipos que acepta upload-imagen)
    tipo: { type: String, default: 'pie' }
});
const emit = defineEmits(['update:modelValue']);
const avisar = useAvisar();

const subiendo = ref(false);
const nombreArchivo = computed(() => String(props.modelValue).split('/').pop());

const subir = async (evento) => {
    const archivo = evento.target.files?.[0];
    evento.target.value = '';
    if (!archivo) return;
    try {
        subiendo.value = true;
        const { data } = await plantillaDocumentoServices.subirImagen(archivo, props.tipo);
        if (data?.url) emit('update:modelValue', data.url);
    } catch (e) {
        avisar({
            titulo: 'No se pudo subir la imagen',
            mensaje: e.response?.data?.errors?.imagen?.[0] || e.response?.data?.message || 'Intente con otra imagen (máx. 4 MB).',
            severity: 'danger',
            icono: 'pi pi-times-circle'
        });
    } finally {
        subiendo.value = false;
    }
};
</script>
