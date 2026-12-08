<template>
    <div
        v-if="alcanzoEstado(cotizacion, ESTADO.INFORME_INICIO)"
        data-seccion-informe-inicio
        class="mb-6 p-4 sm:p-5 rounded-xl bg-surface-50/60 dark:bg-surface-800/30 border border-surface-200 dark:border-surface-700 space-y-4"
    >
        <!-- CABECERA: nombre de la etapa desde el catálogo `estados` -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-surface-200 dark:border-surface-700">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i :class="[presentacionEstado(ESTADO.INFORME_INICIO).icon, 'text-base']"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-sm font-bold text-surface-900 dark:text-surface-0 m-0">{{ estadoEtapa?.nombre }}</h3>
                        <Tag v-if="!enEstado(cotizacion, ESTADO.INFORME_INICIO)" value="Enviado al Área Legal" severity="info" icon="pi pi-check-circle" class="text-xs font-bold" />
                    </div>
                    <p class="text-xs text-surface-600 dark:text-surface-400 m-0 mt-0.5">{{ estadoEtapa?.descripcion }}</p>
                </div>
            </div>
            <span v-if="canEditar" v-tooltip.bottom="firmado ? 'Todo listo para enviar al Área Legal' : 'Falta subir el Informe de Inicio firmado.'" class="inline-block shrink-0">
                <Button label="Enviar al área legal" icon="pi pi-send" severity="success" size="small" class="font-bold text-xs shadow-xs" :disabled="!firmado" :loading="enviando" @click="enviarALegal" />
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
            <!-- Informe de Inicio: pendiente → pendiente de firma → firmado -->
            <div
                class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-800 border shadow-xs flex flex-col justify-between gap-3"
                :class="docInforme ? 'border-amber-200 dark:border-amber-800/60' : 'border-dashed border-surface-300 dark:border-surface-700'"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div
                            :class="[
                                'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                                firmado ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400'
                            ]"
                        >
                            <i :class="['text-base', firmado ? 'pi pi-lock' : 'pi pi-file-word']" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">Informe de Inicio</p>
                            <p class="text-xs text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">{{ docInforme?.cite ? `INF N° ${docInforme.cite}` : 'Se entrega en Word' }}</p>
                        </div>
                    </div>
                    <Tag v-if="firmado" value="Firmado" severity="success" icon="pi pi-check-circle" class="text-xs px-2 py-0.5 shrink-0" />
                    <Tag v-else-if="docInforme" value="Pendiente Firma" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                    <Tag v-else value="Pendiente" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                </div>

                <!-- Miniatura del PDF firmado -->
                <div v-if="firmado" class="relative rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                    <iframe :src="getStorageUrl(docInforme.pdf_firmado_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'" class="w-full h-[150px] border-0 pointer-events-none select-none bg-white" loading="lazy" />
                    <div class="absolute inset-0 cursor-pointer" title="Click para ampliar" @click="verFirmado" />
                </div>

                <!-- Guardado, pendiente de firma: el original se descarga en Word -->
                <div v-else-if="docInforme" class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-amber-500/30 bg-surface-50/50 dark:bg-surface-800/40 p-3 text-center gap-1.5">
                    <i class="pi pi-file-word text-2xl text-blue-700 dark:text-blue-400"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Informe del {{ formatoFecha(docInforme.fecha) }}</span>
                    <span class="text-xs text-surface-500 dark:text-surface-400">Descárguelo en Word, hágalo firmar y suba el PDF firmado</span>
                </div>
                <div v-else-if="canEditar" class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-dashed border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-800/40 p-3 text-center gap-1.5">
                    <i class="pi pi-file-edit text-2xl text-amber-500"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Informe pendiente de registro</span>
                </div>
                <div v-else class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border border-surface-200 dark:border-surface-700 bg-surface-50 dark:bg-surface-800/60 p-3 text-center gap-1.5">
                    <i class="pi pi-clock text-2xl text-surface-400"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Informe aún no registrado</span>
                    <span v-if="cotizacion?.user?.name" class="text-sm text-surface-600 dark:text-surface-400">A cargo de {{ cotizacion.user.name }}</span>
                </div>

                <!-- Acciones -->
                <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                    <template v-if="firmado">
                        <Button label="Ver Firmado" icon="pi pi-verified" severity="success" class="!py-1.5 !px-3 text-xs font-semibold flex-1" @click="verFirmado" />
                        <Button label="Word" icon="pi pi-file-word" severity="secondary" outlined :loading="descargando" class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0" title="Descargar el original en Word" @click="descargarWord" />
                        <a :href="getStorageUrl(docInforme.pdf_firmado_path)" target="_blank" download class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold shrink-0 flex items-center justify-center no-underline" title="Descargar PDF firmado">
                            <i class="pi pi-download text-xs" />
                        </a>
                    </template>
                    <template v-else-if="docInforme">
                        <Button label="Descargar Word" icon="pi pi-file-word" severity="secondary" outlined :loading="descargando" class="!py-1.5 !px-2.5 text-xs font-semibold flex-1" @click="descargarWord" />
                        <Button v-if="canEditar" label="Subir Firmado" icon="pi pi-upload" severity="success" outlined class="!py-1.5 !px-2.5 text-xs font-semibold flex-1" @click="$emit('abrir-subir-firmado', { tipo: TIPO_RUTA, doc: docInforme })" />
                        <Button v-if="canEditar" icon="pi pi-pencil" severity="secondary" text class="!py-1.5 !px-2 text-xs shrink-0" title="Editar informe" @click="$emit('abrir-informe')" />
                    </template>
                    <template v-else>
                        <Button v-if="canEditar" label="Llenar informe" icon="pi pi-file-edit" severity="primary" class="!py-1.5 !px-3 text-xs font-bold flex-1" @click="$emit('abrir-informe')" />
                        <span v-else class="text-xs font-semibold text-surface-600 dark:text-surface-400 py-1.5"><i class="pi pi-lock text-xs mr-1"></i>Solo el ejecutivo comercial del expediente registra el informe.</span>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { useConfirmar } from '@/composables/useConfirmar';
import { useEstadosStore } from '@/stores/estados';
import { alcanzoEstado, enEstado, presentacionEstado, ESTADO } from '@/utils/cotizacionProcesos';
import documentoServices from '@/services/documento.services';

// Documentos de la etapa Informe de Inicio (hoy el informe, que se entrega en Word), con el ciclo de 3 estados
// de la skill flujo-documentos-cotizacion-cfchm.
const props = defineProps({
    cotizacion: { type: Object, required: true },
    docInforme: { type: Object, default: null },
    canEditar: { type: Boolean, default: false }
});

const emit = defineEmits(['abrir-informe', 'abrir-subir-firmado', 'ver-pdf', 'updated']);

const TIPO_RUTA = 'informe-inicio';
const avisar = useAvisar();
const estadosStore = useEstadosStore();
const descargando = ref(false);
const enviando = ref(false);
const confirmar = useConfirmar();

const enviarALegal = async () => {
    const ok = await confirmar({
        titulo: '¿Enviar el expediente al Área Legal?',
        mensaje: `Pasará a ${estadosStore.porCodigo[ESTADO.REVISION_LEGAL]?.nombre} para que Asesoría Jurídica revise el informe y suba el Contrato Administrativo de Arrendamiento.`,
        aceptar: 'Sí, enviar al Área Legal',
        severity: 'success',
        icono: 'pi pi-send'
    });
    if (!ok) return;
    try {
        enviando.value = true;
        const res = await documentoServices.enviarALegal(props.cotizacion.id);
        emit('updated');
        avisar({ titulo: 'Enviado al Área Legal', mensaje: res.data?.message || 'Expediente enviado al Área Legal.' });
    } catch (e) {
        avisar({ titulo: 'No se pudo enviar', mensaje: e.response?.data?.message || 'No se pudo enviar el expediente al Área Legal.', severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        enviando.value = false;
    }
};
const estadoEtapa = computed(() => estadosStore.porCodigo[ESTADO.INFORME_INICIO]);
const firmado = computed(() => !!(props.docInforme && (props.docInforme.bloqueado || props.docInforme.pdf_firmado_path)));

const getStorageUrl = (path) => {
    if (!path) return '';
    if (path.startsWith('http') || path.startsWith('blob:')) return path;
    const defaultOrigin = typeof window !== 'undefined' && window.location ? `http://${window.location.hostname}:8081` : 'http://localhost:8081';
    const baseUrl = import.meta.env.VITE_API_URL ? import.meta.env.VITE_API_URL.replace(/\/api\/?$/, '') : defaultOrigin;
    return `${baseUrl}/storage/${path.replace(/^\/+/, '')}`;
};

const verFirmado = () => emit('ver-pdf', { titulo: 'Informe de Inicio (FIRMADO)', subtitulo: props.cotizacion?.codigo || '', path: props.docInforme.pdf_firmado_path });

// El Word se arma en el backend con el contenido congelado al guardar el informe
const descargarWord = async () => {
    try {
        descargando.value = true;
        const res = await documentoServices.getDocumentoWord(props.cotizacion.id, props.docInforme.id);
        const url = URL.createObjectURL(new Blob([res.data], { type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = `Informe_Inicio_${props.docInforme.cite || props.cotizacion?.codigo || props.cotizacion?.id}`.replace(/[^a-zA-Z0-9_-]/g, '_') + '.docx';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (e) {
        avisar({ titulo: 'Error', mensaje: 'No se pudo generar el Word del informe.', severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        descargando.value = false;
    }
};

const formatoFecha = (fecha) => {
    if (!fecha) return '-';
    const d = new Date(String(fecha).slice(0, 10) + 'T12:00:00');
    return isNaN(d) ? fecha : d.toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' });
};
</script>
