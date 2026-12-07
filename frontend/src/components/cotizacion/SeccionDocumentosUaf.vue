<template>
    <div
        v-if="devuelto || (enRevision && puedeGestionarUaf)"
        class="mb-6 p-4 sm:p-5 rounded-xl bg-amber-50/40 dark:bg-amber-950/15 border border-amber-200 dark:border-amber-800/50 space-y-4"
    >
        <!-- CABECERA DIFERENCIADA UAF -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-amber-200/80 dark:border-amber-800/40">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-amber-500/15 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                    <i class="pi pi-receipt text-base"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-sm font-bold text-surface-900 dark:text-surface-0 m-0">
                            Documentos Financieros UAF · {{ estadosStore.porCodigo[etapa]?.nombre }}
                        </h3>
                        <Tag
                            v-if="devuelto"
                            value="Devuelto a Comercial"
                            severity="info"
                            icon="pi pi-check-circle"
                            class="text-[11px] font-bold"
                        />
                        <Tag
                            v-else-if="obligatoriosCompletos"
                            value="Listo para devolver a Comercial"
                            severity="success"
                            class="text-[11px] font-bold"
                        />
                        <Tag
                            v-else
                            value="Pendiente de carga UAF"
                            severity="warn"
                            class="text-[11px] font-bold"
                        />
                    </div>
                    <p class="text-xs text-surface-600 dark:text-surface-400 m-0 mt-0.5">
                        Sección exclusiva de Tesorería / UAF para adjuntar por separado: {{ tiposDocumento.map((t) => t.nombre).join(', ') }}.
                    </p>
                </div>
            </div>

            <div v-if="enRevision && puedeGestionarUaf" v-tooltip.bottom="tooltipDevolver" class="shrink-0">
                <Button
                    label="Devolver a Comercial"
                    icon="pi pi-reply"
                    severity="success"
                    size="small"
                    class="font-bold text-xs shadow-xs"
                    :disabled="!puedeDevolverAComercial"
                    :loading="devolviendo"
                    @click="devolverAComercial"
                />
            </div>
        </div>

        <!-- 2 TARJETAS INDEPENDIENTES CON MINIATURA PDF -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="item in tarjetasUaf"
                :key="item.tipo"
                class="p-3.5 rounded-xl bg-white dark:bg-surface-900 border shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm"
                :class="item.doc ? 'border-emerald-300 dark:border-emerald-800/60' : 'border-dashed border-surface-300 dark:border-surface-700'"
            >
                <!-- Encabezado tarjeta -->
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div
                            class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                            :class="item.doc ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-600'"
                        >
                            <i class="pi pi-file-pdf text-base"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                {{ item.titulo }}
                            </p>
                            <p class="text-[11px] text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                {{ item.doc ? (item.doc.nombre_archivo_original || 'Documento PDF cargado') : item.subtitulo }}
                            </p>
                            <p v-if="item.doc" class="text-[10px] text-emerald-700 dark:text-emerald-300 truncate m-0 mt-0.5 font-medium">
                                Subido por <b>{{ item.doc.user?.name || 'UAF' }}</b> · {{ formatDateTime(item.doc.updated_at || item.doc.created_at) }}
                            </p>
                        </div>
                    </div>
                    <Tag
                        :value="item.doc ? 'Cargado' : 'Pendiente'"
                        :severity="item.doc ? 'success' : 'warn'"
                        class="text-[10px] px-2 py-0.5 shrink-0"
                    />
                </div>

                <!-- Miniatura PDF interactiva (abre ModalVisorPdf) -->
                <div
                    v-if="item.doc?.archivo_path"
                    class="relative group rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]"
                >
                    <iframe
                        :src="getStorageUrl(item.doc.archivo_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                        class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                        loading="lazy"
                    />
                    <div
                        class="absolute inset-0 cursor-pointer"
                        title="Click para ampliar en visor modal"
                        @click="abrirEnModal(item)"
                    />
                    <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                        <span class="text-xs text-white font-bold truncate max-w-[55%]">
                            {{ item.doc.nombre_archivo_original || item.titulo }}
                        </span>
                        <span class="text-xs text-emerald-300 font-bold flex items-center gap-1 shrink-0">
                            <i class="pi pi-search-plus text-xs"></i> Click para ampliar
                        </span>
                    </div>
                </div>

                <div
                    v-else
                    class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-dashed border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-800/40 p-3 text-center gap-1.5"
                >
                    <i class="pi pi-cloud-upload text-2xl text-amber-500"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">{{ item.titulo }} pendiente</span>
                    <span class="text-[11px] text-surface-400">Formato obligatorio: PDF</span>
                </div>

                <!-- Botonera -->
                <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                    <template v-if="item.doc?.archivo_path">
                        <Button
                            label="Ver PDF"
                            icon="pi pi-eye"
                            severity="secondary"
                            outlined
                            class="!py-1.5 !px-3 text-xs font-semibold flex-1"
                            @click="abrirEnModal(item)"
                        />
                        <a
                            :href="getStorageUrl(item.doc.archivo_path)"
                            target="_blank"
                            download
                            class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold shrink-0 flex items-center justify-center no-underline"
                            title="Descargar PDF"
                        >
                            <i class="pi pi-download text-xs"></i>
                        </a>
                        <Button
                            v-if="enRevision && puedeGestionarUaf && esPropietarioDoc(item.doc)"
                            label="Cambiar"
                            icon="pi pi-refresh"
                            severity="warning"
                            outlined
                            :loading="subiendoTipo === item.tipo"
                            class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0"
                            @click="triggerUpload(item.tipo)"
                        />
                    </template>
                    <template v-else>
                        <Button
                            v-if="enRevision && puedeGestionarUaf"
                            :label="`Subir ${item.corto} (PDF)`"
                            icon="pi pi-upload"
                            severity="primary"
                            :loading="subiendoTipo === item.tipo"
                            class="!py-1.5 !px-3 text-xs font-bold flex-1"
                            @click="triggerUpload(item.tipo)"
                        />
                        <span v-else class="text-xs text-surface-400 italic w-full text-center py-1">
                            Pendiente de carga por Tesorería / UAF
                        </span>
                    </template>
                </div>
            </div>
        </div>

        <input
            ref="fileInputRef"
            type="file"
            accept="application/pdf,.pdf"
            class="hidden"
            @change="onFileSelected"
        />
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useAuthStore } from '@/stores/auth';
import { enEstado, alcanzoEstado, idEstado, pagosDeEtapa, REVISIONES_UAF, ESTADO_PAGO, pagoEn } from '@/utils/cotizacionProcesos';
import { useEstadosStore } from '@/stores/estados';
import documentoUafServices from '@/services/documentoUaf.services';
import tipoDocumentoUafServices from '@/services/tipoDocumentoUaf.services';
import { useConfirmar } from '@/composables/useConfirmar';

const getStorageUrl = (path) => {
    if (!path) return '';
    if (path.startsWith('http') || path.startsWith('blob:')) return path;
    const defaultOrigin = typeof window !== 'undefined' && window.location
        ? `http://${window.location.hostname}:8081`
        : 'http://localhost:8081';
    const baseUrl = import.meta.env.VITE_API_URL
        ? import.meta.env.VITE_API_URL.replace(/\/api\/?$/, '')
        : defaultOrigin;
    return `${baseUrl}/storage/${path.replace(/^\/+/, '')}`;
};

// Una sección por revisión de UAF (Verificación UAF, Liquidación): cada una con sus bouchers y su propio C31 y Factura
const props = defineProps({
    cotizacion: {
        type: Object,
        required: true
    },
    etapa: {
        type: String,
        required: true
    }
});

const emit = defineEmits(['updated', 'ver-pdf']);
const toast = useToast();
const confirmar = useConfirmar();
const authStore = useAuthStore();
const estadosStore = useEstadosStore();

const revision = computed(() => REVISIONES_UAF[props.etapa]);
const enRevision = computed(() => enEstado(props.cotizacion, props.etapa));
const devuelto = computed(() => alcanzoEstado(props.cotizacion, revision.value.devuelveA));

const fileInputRef = ref(null);
const tipoObjetivo = ref(null);
const subiendoTipo = ref(null);
const devolviendo = ref(false);

const puedeGestionarUaf = computed(() => {
    return !authStore.isJefe && authStore.can('uaf.subir_c21_factura');
});

const esPropietarioDoc = (doc) => {
    if (!doc?.user_id) return false;
    return Number(doc.user_id) === Number(authStore.user?.id);
};

// Tipos de documento desde el catálogo `tipos_documento_uaf` (cuáles son obligatorios es dato del catálogo)
const tiposDocumento = ref([]);
onMounted(async () => {
    try {
        tiposDocumento.value = (await tipoDocumentoUafServices.listar()).data || [];
    } catch (e) {
        console.error('Error al cargar tipos de documento UAF', e);
    }
});

const tarjetasUaf = computed(() =>
    tiposDocumento.value.map((t) => ({
        tipo: t.codigo,
        corto: t.nombre_corto,
        titulo: t.nombre,
        subtitulo: t.descripcion,
        obligatorio: t.obligatorio,
        doc: (props.cotizacion?.documentos_uaf || []).find((d) => d.tipo_documento?.codigo === t.codigo && Number(d.estado_id) === Number(idEstado(props.etapa))) || null
    }))
);

const obligatoriosFaltantes = computed(() => tarjetasUaf.value.filter((t) => t.obligatorio && !t.doc));
const obligatoriosCompletos = computed(() => tiposDocumento.value.length > 0 && obligatoriosFaltantes.value.length === 0);

// Los bouchers de la etapa de cobro que revisa; los rechazados son historial: solo bloquean los que UAF aún no revisó
const bouchersValidados = computed(() => {
    const pagos = pagosDeEtapa(props.cotizacion, revision.value.revisa);
    return pagos.length > 0 && !pagos.some((p) => pagoEn(p, ESTADO_PAGO.PENDIENTE));
});

const puedeDevolverAComercial = computed(() => {
    return enRevision.value && obligatoriosCompletos.value && bouchersValidados.value;
});

const tooltipDevolver = computed(() => {
    if (!bouchersValidados.value) return 'Primero valide todos los bouchers registrados en UAF.';
    if (obligatoriosFaltantes.value.length) return `Falta subir en PDF: ${obligatoriosFaltantes.value.map((t) => t.titulo).join(', ')}.`;
    return `Todo listo: devolver el expediente a Comercial (${estadosStore.porCodigo[revision.value.devuelveA]?.nombre})`;
});

const triggerUpload = (tipo) => {
    tipoObjetivo.value = tipo;
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
        fileInputRef.value.click();
    }
};

const onFileSelected = async (event) => {
    const file = event.target.files?.[0];
    const tipo = tipoObjetivo.value;
    if (!file || !tipo || !props.cotizacion?.id) return;

    if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
        toast.add({ severity: 'warn', summary: 'Formato inválido', detail: 'Solo se permiten archivos en formato PDF.', life: 3500 });
        return;
    }

    const tarjeta = tarjetasUaf.value.find((t) => t.tipo === tipo);
    const docExistente = tarjeta?.doc;
    if (docExistente) {
        const confirmado = await confirmar({
            titulo: `¿Reemplazar ${tarjeta.titulo}?`,
            mensaje: `Ya existe un archivo cargado: ${docExistente.nombre_archivo_original || 'documento actual'}.`,
            detalle: `Se reemplazará por ${file.name}.`,
            aceptar: 'Sí, reemplazar PDF',
            severity: 'warn',
            icono: 'pi pi-exclamation-triangle'
        });
        if (!confirmado) return;
    }

    const fd = new FormData();
    fd.append('tipo_documento', tipo);
    fd.append('archivo', file);

    try {
        subiendoTipo.value = tipo;
        const res = await documentoUafServices.subirDocumento(props.cotizacion.id, fd);
        toast.add({
            severity: 'success',
            summary: 'Documento UAF Cargado',
            detail: res.data?.message || 'Documento guardado correctamente.',
            life: 3500
        });
        emit('updated');
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: e.response?.data?.message || 'No se pudo subir el archivo PDF.',
            life: 4500
        });
    } finally {
        subiendoTipo.value = null;
    }
};

const devolverAComercial = async () => {
    if (!props.cotizacion?.id || !puedeDevolverAComercial.value) return;

    const confirmado = await confirmar({
        titulo: '¿Devolver expediente a Comercial?',
        mensaje: 'Se enviará la cotización al Área Comercial con los documentos UAF adjuntos.',
        detalle: 'Una vez devuelto, los documentos UAF quedarán visibles para Comercial y ya no podrán modificarse.',
        aceptar: 'Sí, devolver a Comercial',
        severity: 'success',
        icono: 'pi pi-send'
    });
    if (!confirmado) return;

    try {
        devolviendo.value = true;
        const res = await documentoUafServices.devolverAComercial(props.cotizacion.id);
        toast.add({
            severity: 'success',
            summary: 'Devuelto a Comercial',
            detail: res.data?.message || 'Expediente devuelto al Área Comercial.',
            life: 5000
        });
        emit('updated');
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Pendientes en UAF',
            detail: e.response?.data?.message || 'No se pudo devolver el expediente.',
            life: 4500
        });
    } finally {
        devolviendo.value = false;
    }
};

const abrirEnModal = (item) => {
    if (!item?.doc?.archivo_path) return;
    emit('ver-pdf', {
        titulo: item.titulo,
        subtitulo: item.doc.nombre_archivo_original || 'Documento Financiero UAF',
        path: item.doc.archivo_path
    });
};

const formatDateTime = (val) => {
    if (!val) return '';
    const d = new Date(val);
    if (isNaN(d.getTime())) return String(val);
    return d.toLocaleDateString('es-BO', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};
</script>
