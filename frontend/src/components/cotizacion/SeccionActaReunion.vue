<template>
    <div
        v-if="alcanzoEstado(cotizacion, ESTADO.REUNION_OPERATIVA)"
        data-seccion-acta
        class="mb-6 p-4 sm:p-5 rounded-xl bg-surface-50/60 dark:bg-surface-800/30 border border-surface-200 dark:border-surface-700 space-y-4"
    >
        <!-- CABECERA: nombre de la etapa desde el catálogo `estados` -->
        <div class="flex items-center gap-3 pb-3 border-b border-surface-200 dark:border-surface-700">
            <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                <i :class="[presentacionEstado(ESTADO.REUNION_OPERATIVA).icon, 'text-base']"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-surface-900 dark:text-surface-0 m-0">{{ estadoEtapa?.nombre }}</h3>
                <p class="text-xs text-surface-600 dark:text-surface-400 m-0 mt-0.5">{{ estadoEtapa?.descripcion }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
            <!-- Acta de Reunión Operativa: pendiente → pendiente de firma → firmada -->
            <div
                class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-800 border shadow-xs flex flex-col justify-between gap-3"
                :class="docActa ? 'border-amber-200 dark:border-amber-800/60' : 'border-dashed border-surface-300 dark:border-surface-700'"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div
                            :class="[
                                'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                                firmado ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400'
                            ]"
                        >
                            <i :class="['text-base', firmado ? 'pi pi-lock' : 'pi pi-clipboard']" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">Acta de Reunión Operativa</p>
                            <p class="text-xs text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                {{ docActa ? `Reunión del ${formatDateShort(docActa.fecha)}` : 'Reunión con el organizador' }}
                            </p>
                        </div>
                    </div>
                    <Tag v-if="firmado" value="Firmado" severity="success" icon="pi pi-check-circle" class="text-xs px-2 py-0.5 shrink-0" />
                    <Tag v-else-if="docActa" value="Pendiente Firma" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                    <Tag v-else value="Pendiente" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                </div>

                <!-- Miniatura del PDF firmado -->
                <div v-if="firmado" class="relative rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                    <iframe :src="getStorageUrl(docActa.pdf_firmado_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'" class="w-full h-[150px] border-0 pointer-events-none select-none bg-white" loading="lazy" />
                    <div class="absolute inset-0 cursor-pointer" title="Click para ampliar" @click="verFirmado" />
                </div>

                <!-- Miniatura del PDF sin firmar -->
                <div v-else-if="docActa" class="relative rounded-xl overflow-hidden border-2 border-amber-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                    <iframe v-if="miniaturaUrl" :src="miniaturaUrl + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'" class="w-full h-[150px] border-0 pointer-events-none select-none bg-white" loading="lazy" />
                    <div v-else class="flex flex-col items-center justify-center w-full h-[150px] p-3 text-center gap-2">
                        <i :class="cargandoMiniatura ? 'pi pi-spin pi-spinner' : 'pi pi-file-pdf'" class="text-2xl text-amber-500"></i>
                        <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">{{ cargandoMiniatura ? 'Generando vista previa...' : 'Pendiente de firma' }}</span>
                    </div>
                    <div class="absolute inset-0 cursor-pointer" title="Click para ver sin firmar" @click="verSinFirmar" />
                </div>

                <!-- Pendiente de llenado: zona de acción solo para quien la registra; los demás ven un aviso de solo lectura -->
                <div v-else-if="canEditar" class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-dashed border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-800/40 p-3 text-center gap-1.5">
                    <i class="pi pi-file-edit text-2xl text-amber-500"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Acta pendiente de registro</span>
                </div>
                <div v-else class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border border-surface-200 dark:border-surface-700 bg-surface-50 dark:bg-surface-800/60 p-3 text-center gap-1.5">
                    <i class="pi pi-clock text-2xl text-surface-400"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Acta aún no registrada</span>
                    <span v-if="cotizacion?.user?.name" class="text-sm text-surface-600 dark:text-surface-400">A cargo de {{ cotizacion.user.name }}</span>
                </div>

                <!-- Acciones -->
                <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                    <template v-if="firmado">
                        <Button label="Ver Firmado" icon="pi pi-verified" severity="success" class="!py-1.5 !px-3 text-xs font-semibold flex-1" @click="verFirmado" />
                        <!-- Las actas antiguas solo tienen el escaneo: sin original que imprimir -->
                        <Button v-if="tieneOriginal" label="Original" icon="pi pi-eye" severity="secondary" outlined :loading="cargandoPdf" class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0" @click="verSinFirmar" />
                        <a :href="getStorageUrl(docActa.pdf_firmado_path)" target="_blank" download class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold shrink-0 flex items-center justify-center no-underline" title="Descargar PDF firmado">
                            <i class="pi pi-download text-xs" />
                        </a>
                    </template>
                    <template v-else-if="docActa">
                        <Button label="Ver / Imprimir" icon="pi pi-print" severity="secondary" outlined :loading="cargandoPdf" class="!py-1.5 !px-2.5 text-xs font-semibold flex-1" @click="verSinFirmar" />
                        <Button v-if="canEditar" label="Subir Firmado" icon="pi pi-upload" severity="success" outlined class="!py-1.5 !px-2.5 text-xs font-semibold flex-1" @click="$emit('abrir-subir-firmado', { tipo: TIPO_RUTA, doc: docActa })" />
                        <Button icon="pi pi-download" severity="secondary" outlined :loading="descargando" class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0" title="Descargar PDF sin firmar" @click="descargarSinFirmar" />
                        <Button v-if="canEditar" icon="pi pi-pencil" severity="secondary" text class="!py-1.5 !px-2 text-xs shrink-0" title="Editar acta" @click="$emit('abrir-acta')" />
                    </template>
                    <template v-else>
                        <Button v-if="canEditar" label="Llenar Acta" icon="pi pi-file-edit" severity="primary" class="!py-1.5 !px-3 text-xs font-bold flex-1" @click="$emit('abrir-acta')" />
                        <span v-else class="text-xs font-semibold text-surface-600 dark:text-surface-400 py-1.5"><i class="pi pi-lock text-xs mr-1"></i>Solo el ejecutivo comercial del expediente registra el acta.</span>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { useEstadosStore } from '@/stores/estados';
import { alcanzoEstado, presentacionEstado, ESTADO } from '@/utils/cotizacionProcesos';
import documentoServices from '@/services/documento.services';
import plantillaDocumentoServices from '@/services/plantillaDocumento.services';

// Documentos de la etapa en que Comercial prepara el evento (hoy el Acta de Reunión Operativa),
// con el ciclo de 3 estados de la skill flujo-documentos-cotizacion-cfchm.
const props = defineProps({
    cotizacion: { type: Object, required: true },
    docActa: { type: Object, default: null },
    canEditar: { type: Boolean, default: false },
});

const emit = defineEmits(['abrir-acta', 'abrir-subir-firmado', 'ver-pdf']);

const TIPO_RUTA = 'acta-reunion-operativa';
const avisar = useAvisar();
const estadosStore = useEstadosStore();

const estadoEtapa = computed(() => estadosStore.porCodigo[ESTADO.REUNION_OPERATIVA]);
const firmado = computed(() => !!(props.docActa && (props.docActa.bloqueado || props.docActa.pdf_firmado_path)));
const tieneOriginal = computed(() => !!props.docActa?.snapshot_datos?.html_canvas);
const nombreArchivo = computed(() => `Acta_Reunion_Operativa_${props.cotizacion?.codigo || props.cotizacion?.id}`.replace(/[^a-zA-Z0-9_-]/g, '_'));

const miniaturaUrl = ref(null);
const cargandoMiniatura = ref(false);
const cargandoPdf = ref(false);
const descargando = ref(false);

const getStorageUrl = (path) => {
    if (!path) return '';
    if (path.startsWith('http') || path.startsWith('blob:')) return path;
    const defaultOrigin = typeof window !== 'undefined' && window.location ? `http://${window.location.hostname}:8081` : 'http://localhost:8081';
    const baseUrl = import.meta.env.VITE_API_URL ? import.meta.env.VITE_API_URL.replace(/\/api\/?$/, '') : defaultOrigin;
    return `${baseUrl}/storage/${path.replace(/^\/+/, '')}`;
};

const pdfSinFirmar = async () => {
    const res = await documentoServices.getDocumentoPdf(props.cotizacion.id, props.docActa.id);
    return new Blob([res.data], { type: 'application/pdf' });
};

const errorPdf = () => avisar({ titulo: 'Error', mensaje: 'No se pudo generar el PDF del acta.', severity: 'danger', icono: 'pi pi-times-circle' });

watch(
    () => [props.docActa?.id, props.docActa?.updated_at, firmado.value],
    async () => {
        if (!props.docActa?.id || firmado.value) return;
        try {
            cargandoMiniatura.value = true;
            const blob = await pdfSinFirmar();
            if (miniaturaUrl.value) URL.revokeObjectURL(miniaturaUrl.value);
            miniaturaUrl.value = URL.createObjectURL(blob);
        } catch (e) {
            console.warn('No se pudo cargar la miniatura del acta:', e);
        } finally {
            cargandoMiniatura.value = false;
        }
    },
    { immediate: true }
);

onUnmounted(() => {
    if (miniaturaUrl.value) URL.revokeObjectURL(miniaturaUrl.value);
});

const verFirmado = () => emit('ver-pdf', { titulo: 'Acta de Reunión Operativa (FIRMADA)', subtitulo: props.cotizacion?.codigo || '', path: props.docActa.pdf_firmado_path });

const verSinFirmar = async () => {
    try {
        cargandoPdf.value = true;
        const blob = await pdfSinFirmar();
        emit('ver-pdf', { titulo: 'Acta de Reunión Operativa', subtitulo: `${props.cotizacion?.codigo || ''} (sin firmar)`, path: URL.createObjectURL(blob) });
    } catch (e) {
        errorPdf();
    } finally {
        cargandoPdf.value = false;
    }
};

const descargarSinFirmar = async () => {
    try {
        descargando.value = true;
        const html = props.docActa?.snapshot_datos?.html_canvas;
        const blob = html
            ? new Blob([(await plantillaDocumentoServices.htmlAPdf({ html, titulo: nombreArchivo.value })).data], { type: 'application/pdf' })
            : await pdfSinFirmar();
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${nombreArchivo.value}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (e) {
        errorPdf();
    } finally {
        descargando.value = false;
    }
};

const formatDateShort = (fecha) => {
    if (!fecha) return '-';
    const d = new Date(String(fecha).slice(0, 10) + 'T12:00:00');
    return isNaN(d) ? fecha : d.toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' });
};
</script>
