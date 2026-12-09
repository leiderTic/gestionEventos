<template>
    <Dialog
        :visible="visible"
        modal
        :header="`${documento ? 'Reemplazar' : 'Subir'} ${titulo}`"
        :style="{ width: '34rem' }"
        :breakpoints="{ '640px': '95vw' }"
        :closable="!guardando"
        @update:visible="(v) => !v && cerrar()"
    >
        <div class="space-y-3.5 text-sm">
            <div>
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Fecha del acta <span class="text-red-500">*</span></label>
                <DatePicker v-model="form.fecha" dateFormat="dd/mm/yy" showIcon fluid :invalid="!!errores.fecha" />
                <small v-if="errores.fecha" data-error-campo="fecha" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha }}</small>
            </div>

            <div>
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Acta firmada (PDF) <span class="text-red-500">*</span></label>
                <div
                    class="flex items-center gap-3 p-3 rounded-lg border border-dashed cursor-pointer"
                    :class="errores.archivo ? 'border-red-400' : 'border-surface-300 dark:border-surface-600 hover:border-primary'"
                    @click="archivoRef?.click()"
                >
                    <i :class="['text-xl', form.archivo ? 'pi pi-check-circle text-emerald-500' : 'pi pi-upload text-surface-400']"></i>
                    <span class="font-semibold truncate">{{ form.archivo?.name || 'Seleccionar PDF' }}</span>
                </div>
                <input ref="archivoRef" type="file" accept="application/pdf" class="hidden" @change="(e) => (form.archivo = e.target.files?.[0] || null)" />
                <small v-if="errores.archivo" data-error-campo="archivo" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.archivo }}</small>
            </div>
        </div>

        <template #footer>
            <Button label="Cancelar" severity="secondary" text :disabled="guardando" @click="cerrar" />
            <Button :label="documento ? 'Reemplazar acta' : 'Subir acta'" icon="pi pi-upload" :loading="guardando" @click="guardar" />
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, watch } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { useErroresValidacion } from '@/composables/useErroresValidacion';
import documentoServices from '@/services/documento.services';

// Actas de Entrega y de Devolución de ambientes de Montaje y desmontaje: solo se sube el PDF firmado (reglas en el backend)
const props = defineProps({
    visible: { type: Boolean, default: false },
    cotizacion: { type: Object, required: true },
    // 'entrega' | 'devolucion'
    tipo: { type: String, default: 'entrega' },
    titulo: { type: String, default: 'Acta' },
    documento: { type: Object, default: null }
});
const emit = defineEmits(['update:visible', 'guardado']);

const avisar = useAvisar();
const archivoRef = ref(null);
const guardando = ref(false);
const form = reactive({ fecha: new Date(), archivo: null });

const fechaYMD = (d) => (d instanceof Date && !isNaN(d) ? `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}` : '');
const payload = () => ({ fecha: fechaYMD(form.fecha), archivo: form.archivo });
const { errores, reiniciar, manejarError } = useErroresValidacion(payload);

watch(
    () => props.visible,
    (abierto) => {
        if (!abierto) return;
        reiniciar();
        form.fecha = props.documento?.fecha ? new Date(String(props.documento.fecha).slice(0, 10) + 'T12:00:00') : new Date();
        form.archivo = null;
        if (archivoRef.value) archivoRef.value.value = '';
    }
);

const cerrar = () => emit('update:visible', false);

const guardar = async () => {
    const fd = new FormData();
    Object.entries(payload()).forEach(([clave, valor]) => {
        if (valor !== null && valor !== undefined && valor !== '') fd.append(clave, valor);
    });
    try {
        guardando.value = true;
        const res = await documentoServices.subirActaAmbientes(props.cotizacion.id, props.tipo, fd);
        cerrar();
        emit('guardado');
        avisar({ titulo: 'Acta registrada', mensaje: res.data?.message || `${props.titulo} registrada.` });
    } catch (e) {
        manejarError(e, 'No se pudo subir el acta.');
    } finally {
        guardando.value = false;
    }
};
</script>
