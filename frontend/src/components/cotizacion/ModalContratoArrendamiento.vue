<template>
    <Dialog
        :visible="visible"
        modal
        :header="contrato ? 'Reemplazar Contrato Administrativo de Arrendamiento' : 'Subir Contrato Administrativo de Arrendamiento'"
        :style="{ width: '34rem' }"
        :breakpoints="{ '640px': '95vw' }"
        :closable="!guardando"
        @update:visible="(v) => !v && cerrar()"
    >
        <div class="space-y-3.5 text-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">N° de contrato <span class="text-red-500">*</span></label>
                    <InputText v-model.trim="form.numero" fluid placeholder="Ej: 015/2026" :invalid="!!errores.numero" />
                    <small v-if="errores.numero" data-error-campo="numero" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.numero }}</small>
                </div>
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Fecha del contrato <span class="text-red-500">*</span></label>
                    <DatePicker v-model="form.fecha" dateFormat="yy-mm-dd" showIcon fluid :invalid="!!errores.fecha" />
                    <small v-if="errores.fecha" data-error-campo="fecha" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha }}</small>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Contrato firmado (PDF) <span class="text-red-500">*</span></label>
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
            <Button :label="contrato ? 'Reemplazar contrato' : 'Subir contrato'" icon="pi pi-upload" :loading="guardando" @click="guardar" />
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, watch } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { useErroresValidacion } from '@/composables/useErroresValidacion';
import documentoServices from '@/services/documento.services';

// Contrato Administrativo de Arrendamiento que Asesoría Jurídica sube en Revisión legal (las reglas, en el backend)
const props = defineProps({
    visible: { type: Boolean, default: false },
    cotizacion: { type: Object, required: true },
    contrato: { type: Object, default: null }
});
const emit = defineEmits(['update:visible', 'guardado']);

const avisar = useAvisar();
const archivoRef = ref(null);
const guardando = ref(false);
const form = reactive({ numero: '', fecha: new Date(), archivo: null });

const fechaYMD = (d) => (d instanceof Date && !isNaN(d) ? `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}` : '');
const payload = () => ({ numero: form.numero, fecha: fechaYMD(form.fecha), archivo: form.archivo });
const { errores, reiniciar, manejarError } = useErroresValidacion(payload);

watch(
    () => props.visible,
    (abierto) => {
        if (!abierto) return;
        reiniciar();
        form.numero = props.contrato?.cite || '';
        form.fecha = props.contrato?.fecha ? new Date(String(props.contrato.fecha).slice(0, 10) + 'T12:00:00') : new Date();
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
        const res = await documentoServices.subirContratoArrendamiento(props.cotizacion.id, fd);
        cerrar();
        emit('guardado');
        avisar({ titulo: 'Contrato registrado', mensaje: res.data?.message || 'Contrato Administrativo de Arrendamiento registrado.' });
    } catch (e) {
        manejarError(e, 'No se pudo subir el contrato.');
    } finally {
        guardando.value = false;
    }
};
</script>
