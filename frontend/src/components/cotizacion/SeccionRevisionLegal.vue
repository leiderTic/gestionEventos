<template>
    <div
        v-if="alcanzoEstado(cotizacion, ESTADO.REVISION_LEGAL)"
        data-seccion-revision-legal
        class="mb-6 p-4 sm:p-5 rounded-xl bg-surface-50/60 dark:bg-surface-800/30 border border-surface-200 dark:border-surface-700 space-y-4"
    >
        <!-- CABECERA: nombre de la etapa desde el catálogo `estados` -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-surface-200 dark:border-surface-700">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i :class="[presentacionEstado(ESTADO.REVISION_LEGAL).icon, 'text-base']"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-sm font-bold text-surface-900 dark:text-surface-0 m-0">{{ estadoEtapa?.nombre }}</h3>
                        <Tag v-if="!enEstado(cotizacion, ESTADO.REVISION_LEGAL)" value="Devuelto a Comercial" severity="warn" icon="pi pi-check-circle" class="text-xs font-bold" />
                    </div>
                    <p class="text-xs text-surface-600 dark:text-surface-400 m-0 mt-0.5">{{ estadoEtapa?.descripcion }}</p>
                </div>
            </div>
            <span v-if="puedeSubir" v-tooltip.bottom="puedeDevolver ? 'Todo listo para devolver a Comercial' : 'Falta subir el Contrato Administrativo de Arrendamiento.'" class="inline-block shrink-0">
                <Button label="Volver a Comercial" icon="pi pi-reply" severity="success" size="small" class="font-bold text-xs shadow-xs" :disabled="!puedeDevolver" :loading="devolviendo" @click="devolverAComercial" />
            </span>
        </div>

        <Message v-if="puedeSubir && !contrato" severity="info" icon="pi pi-info-circle" class="m-0">
            Revise el Informe de Inicio firmado y suba el Contrato Administrativo de Arrendamiento en PDF.
        </Message>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
            <!-- Contrato Administrativo de Arrendamiento: pendiente → cargado -->
            <div
                class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-800 border shadow-xs flex flex-col justify-between gap-3"
                :class="contrato ? 'border-emerald-200 dark:border-emerald-800/60' : 'border-dashed border-surface-300 dark:border-surface-700'"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div
                            :class="[
                                'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                                contrato ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : 'bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400'
                            ]"
                        >
                            <i class="pi pi-file-check text-base" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">Contrato Administrativo de Arrendamiento</p>
                            <p class="text-xs text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                {{ contrato ? `N° ${contrato.cite} · ${formatoFecha(contrato.fecha)}` : 'A cargo de Asesoría Jurídica' }}
                            </p>
                        </div>
                    </div>
                    <Tag v-if="contrato" value="Cargado" severity="success" icon="pi pi-check-circle" class="text-xs px-2 py-0.5 shrink-0" />
                    <Tag v-else value="Pendiente" severity="info" class="text-xs px-2 py-0.5 shrink-0" />
                </div>

                <div v-if="contrato" class="relative rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                    <iframe :src="getStorageUrl(contrato.pdf_firmado_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'" class="w-full h-[150px] border-0 pointer-events-none select-none bg-white" loading="lazy" />
                    <div class="absolute inset-0 cursor-pointer" title="Click para ampliar" @click="verContrato" />
                </div>
                <div v-else class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border border-surface-200 dark:border-surface-700 bg-surface-50 dark:bg-surface-800/60 p-3 text-center gap-1.5">
                    <i :class="['text-2xl', puedeSubir ? 'pi pi-upload text-blue-500' : 'pi pi-clock text-surface-400']"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">{{ puedeSubir ? 'Contrato pendiente de carga' : 'En revisión del Área Legal' }}</span>
                </div>

                <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                    <template v-if="contrato">
                        <Button label="Ver contrato" icon="pi pi-eye" severity="success" class="!py-1.5 !px-3 text-xs font-semibold flex-1" @click="verContrato" />
                        <Button v-if="puedeReemplazar" icon="pi pi-refresh" severity="secondary" outlined class="!py-1.5 !px-2.5 text-xs shrink-0" title="Reemplazar contrato" @click="$emit('abrir-contrato')" />
                        <a :href="getStorageUrl(contrato.pdf_firmado_path)" target="_blank" download class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold shrink-0 flex items-center justify-center no-underline" title="Descargar contrato">
                            <i class="pi pi-download text-xs" />
                        </a>
                    </template>
                    <Button v-else-if="puedeSubir" label="Subir contrato" icon="pi pi-upload" severity="primary" class="!py-1.5 !px-3 text-xs font-bold flex-1" @click="$emit('abrir-contrato')" />
                    <span v-else class="text-xs font-semibold text-surface-600 dark:text-surface-400 py-1.5"><i class="pi pi-lock text-xs mr-1"></i>Lo registra Asesoría Jurídica.</span>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { useConfirmar } from '@/composables/useConfirmar';
import { useAuthStore } from '@/stores/auth';
import { useEstadosStore } from '@/stores/estados';
import { alcanzoEstado, enEstado, presentacionEstado, ESTADO } from '@/utils/cotizacionProcesos';
import documentoServices from '@/services/documento.services';

// Etapa Revisión legal: Asesoría Jurídica revisa el Informe de Inicio firmado, sube el contrato y devuelve el
// expediente a Comercial (Montaje y desmontaje). El contrato de la revisión en curso solo lo recibe de la API quien lo subió
// (los demás lo ven al devolver el expediente).
const props = defineProps({
    cotizacion: { type: Object, required: true }
});

const emit = defineEmits(['abrir-contrato', 'ver-pdf', 'updated']);

const authStore = useAuthStore();
const estadosStore = useEstadosStore();
const estadoEtapa = computed(() => estadosStore.porCodigo[ESTADO.REVISION_LEGAL]);
const contrato = computed(() => props.cotizacion?.documentos?.find((d) => d.codigo_tipo === 'CONTRATO_ARRENDAMIENTO') || null);
const puedeSubir = computed(() => !authStore.isJefe && authStore.can('legal.revisar') && enEstado(props.cotizacion, ESTADO.REVISION_LEGAL));
const puedeReemplazar = computed(() => puedeSubir.value && Number(contrato.value?.usuario_id) === Number(authStore.user?.id));
// Devuelve quien subió el contrato (el backend lo exige)
const puedeDevolver = computed(() => puedeReemplazar.value && !!contrato.value?.pdf_firmado_path);

const avisar = useAvisar();
const confirmar = useConfirmar();
const devolviendo = ref(false);

const devolverAComercial = async () => {
    const ok = await confirmar({
        titulo: '¿Devolver el expediente a Comercial?',
        mensaje: `Pasará a ${estadosStore.porCodigo[ESTADO.MONTAJE_DESMONTAJE]?.nombre} con el contrato N° ${contrato.value?.cite}.`,
        detalle: 'El contrato quedará bloqueado y visible para Comercial.',
        aceptar: 'Sí, devolver a Comercial',
        severity: 'success',
        icono: 'pi pi-reply'
    });
    if (!ok) return;
    try {
        devolviendo.value = true;
        const res = await documentoServices.devolverDeLegalAComercial(props.cotizacion.id);
        emit('updated');
        avisar({ titulo: 'Devuelto a Comercial', mensaje: res.data?.message || 'Expediente devuelto al Área Comercial.' });
    } catch (e) {
        avisar({ titulo: 'No se pudo devolver', mensaje: e.response?.data?.message || 'No se pudo devolver el expediente a Comercial.', severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        devolviendo.value = false;
    }
};

const getStorageUrl = (path) => {
    if (!path) return '';
    if (path.startsWith('http') || path.startsWith('blob:')) return path;
    const defaultOrigin = typeof window !== 'undefined' && window.location ? `http://${window.location.hostname}:8081` : 'http://localhost:8081';
    const baseUrl = import.meta.env.VITE_API_URL ? import.meta.env.VITE_API_URL.replace(/\/api\/?$/, '') : defaultOrigin;
    return `${baseUrl}/storage/${path.replace(/^\/+/, '')}`;
};

const verContrato = () => emit('ver-pdf', { titulo: 'Contrato Administrativo de Arrendamiento', subtitulo: props.cotizacion?.codigo || '', path: contrato.value.pdf_firmado_path });

const formatoFecha = (fecha) => {
    if (!fecha) return '-';
    const d = new Date(String(fecha).slice(0, 10) + 'T12:00:00');
    return isNaN(d) ? fecha : d.toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' });
};
</script>
