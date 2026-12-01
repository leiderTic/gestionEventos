<template>
    <Dialog :visible="visible" @update:visible="$emit('update:visible', $event)"
        :header="tituloModal" modal :style="{ width: '38rem' }"
        :breakpoints="{ '960px': '75vw', '640px': '95vw' }">
        <div class="space-y-4 pt-2">
            <p class="text-xs text-surface-600 dark:text-surface-400 m-0">
                {{ descripcionModal }}
            </p>

            <!-- Campo 1: Solicitud de Arrendamiento (Visible si tipo === 'todos' o tipo === 'solicitud') -->
            <div
                v-if="mostrarSolicitud"
                class="border border-surface-200 dark:border-surface-700 rounded-xl p-3 bg-surface-50 dark:bg-surface-900/40">
                <label class="block text-xs font-bold text-surface-900 dark:text-surface-0 uppercase tracking-wider mb-1">
                    Solicitud de Arrendamiento (PDF)
                </label>
                <p class="text-[11px] text-muted-color mb-2">Borrador de fechas, espacios y servicios firmado por el
                    cliente.</p>
                <div v-if="cotizacion?.solicitud_arrendamiento_path"
                    class="mb-2 text-xs text-emerald-600 flex items-center gap-1 font-medium">
                    <i class="pi pi-check-circle"></i>
                    <span>Archivo actual registrado en el expediente.</span>
                </div>
                <input type="file" accept="application/pdf,.pdf" @change="onSolicitudChange"
                    class="w-full text-xs text-surface-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer" />
            </div>

            <!-- Campo 2: Verificación de Habilitación (Visible si tipo === 'todos' o tipo === 'habilitacion') -->
            <div
                v-if="mostrarHabilitacion"
                class="border border-surface-200 dark:border-surface-700 rounded-xl p-3 bg-surface-50 dark:bg-surface-900/40">
                <label class="block text-xs font-bold text-surface-900 dark:text-surface-0 uppercase tracking-wider mb-1">
                    Verificación de Habilitación (PDF)
                </label>
                <p class="text-[11px] text-muted-color mb-2">Certificación administrativa de habilitación y buen
                    expediente.</p>
                <div v-if="cotizacion?.verificacion_habilitacion_path"
                    class="mb-2 text-xs text-teal-600 flex items-center gap-1 font-medium">
                    <i class="pi pi-check-circle"></i>
                    <span>Archivo actual registrado en el expediente.</span>
                </div>
                <input type="file" accept="application/pdf,.pdf" @change="onHabilitacionChange"
                    class="w-full text-xs text-surface-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 cursor-pointer" />
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 pt-3">
                <Button label="Cancelar" icon="pi pi-times" text severity="secondary"
                    @click="$emit('update:visible', false)" />
                <Button :label="labelBotonGuardar" icon="pi pi-check" :loading="guardando"
                    :disabled="botonDeshabilitado" @click="guardarDocumentos" />
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, watch, computed } from 'vue';
import { useToast } from 'primevue/usetoast';
import documentoServices from '@/services/documento.services';

const props = defineProps({
    visible: {
        type: Boolean,
        default: false
    },
    tipo: {
        type: String,
        default: 'todos' // 'solicitud' | 'habilitacion' | 'todos'
    },
    cotizacion: {
        type: Object,
        default: null
    }
});

const emit = defineEmits(['update:visible', 'saved']);
const toast = useToast();

const guardando = ref(false);
const archivoSolicitud = ref(null);
const archivoHabilitacion = ref(null);

const tieneVerifLlenada = computed(() => Boolean(props.cotizacion?.verificacion_habilitacion));
const mostrarSolicitud = computed(() => props.tipo === 'todos' || props.tipo === 'solicitud');
const mostrarHabilitacion = computed(() =>
    (props.tipo === 'todos' && tieneVerifLlenada.value) ||
    (props.tipo === 'habilitacion' && tieneVerifLlenada.value)
);

const tituloModal = computed(() => {
    if (props.tipo === 'solicitud') {
        return props.cotizacion?.solicitud_arrendamiento_path
            ? 'Actualizar Solicitud de Arrendamiento'
            : 'Subir Solicitud de Arrendamiento';
    }
    if (props.tipo === 'habilitacion') return 'Subir Verificación de Habilitación Firmada';
    return 'Documentos Base de la Cotización';
});

const descripcionModal = computed(() => {
    if (props.tipo === 'solicitud') {
        return 'Seleccione el nuevo archivo PDF para actualizar la Solicitud de Arrendamiento del expediente.';
    }
    if (props.tipo === 'habilitacion') {
        return 'Seleccione el nuevo archivo PDF para actualizar la Verificación de Habilitación del expediente.';
    }
    return 'Adjunte o actualice la Solicitud de Arrendamiento y la Verificación de Habilitación en formato PDF.';
});

const labelBotonGuardar = computed(() => {
    if (props.tipo === 'solicitud') return 'Guardar Solicitud';
    if (props.tipo === 'habilitacion') return 'Guardar Verificación';
    return 'Guardar Documentos';
});

const botonDeshabilitado = computed(() => {
    if (props.tipo === 'solicitud') return !archivoSolicitud.value;
    if (props.tipo === 'habilitacion') return !archivoHabilitacion.value;
    return !archivoSolicitud.value && !archivoHabilitacion.value;
});

watch(
    () => props.visible,
    (newVal) => {
        if (newVal) {
            archivoSolicitud.value = null;
            archivoHabilitacion.value = null;
        }
    }
);

const validarArchivoPdf = (file, event) => {
    if (!file) return null;
    if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
        toast.add({ severity: 'error', summary: 'Archivo no válido', detail: 'Debe ser un archivo PDF.', life: 4000 });
        if (event?.target) event.target.value = '';
        return null;
    }
    if (file.size > 10 * 1024 * 1024) {
        toast.add({ severity: 'error', summary: 'Archivo muy grande', detail: 'El archivo excede el límite de 10 MB.', life: 4000 });
        if (event?.target) event.target.value = '';
        return null;
    }
    return file;
};

const onSolicitudChange = (event) => {
    archivoSolicitud.value = validarArchivoPdf(event.target.files?.[0], event);
};

const onHabilitacionChange = (event) => {
    archivoHabilitacion.value = validarArchivoPdf(event.target.files?.[0], event);
};

const guardarDocumentos = async () => {
    if (!props.cotizacion?.id) return;
    if (props.tipo === 'solicitud' && !archivoSolicitud.value) return;
    if (props.tipo === 'habilitacion' && !archivoHabilitacion.value) return;
    if (props.tipo === 'todos' && !archivoSolicitud.value && !archivoHabilitacion.value) return;

    try {
        guardando.value = true;
        const formData = new FormData();
        if (archivoSolicitud.value) {
            formData.append('solicitud_arrendamiento', archivoSolicitud.value);
        }
        if (archivoHabilitacion.value) {
            formData.append('verificacion_habilitacion', archivoHabilitacion.value);
        }

        const res = await documentoServices.subirDocumentosBase(props.cotizacion.id, formData);

        toast.add({
            severity: 'success',
            summary: 'Documento actualizado',
            detail: res.data?.message || 'El documento fue actualizado correctamente.',
            life: 5000
        });

        emit('saved', res.data);
        emit('update:visible', false);
    } catch (e) {
        console.error('Error al guardar documento base', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: e.response?.data?.message || 'No se pudo guardar el documento.',
            life: 5000
        });
    } finally {
        guardando.value = false;
    }
};
</script>
