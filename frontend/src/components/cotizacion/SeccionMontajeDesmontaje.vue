<template>
    <div
        v-if="alcanzoEstado(cotizacion, ESTADO.MONTAJE_DESMONTAJE)"
        data-seccion-montaje-desmontaje
        class="mb-6 p-4 sm:p-5 rounded-xl bg-surface-50/60 dark:bg-surface-800/30 border border-surface-200 dark:border-surface-700 space-y-4"
    >
        <!-- CABECERA: nombre de la etapa desde el catálogo `estados` -->
        <div class="flex items-center gap-3 pb-3 border-b border-surface-200 dark:border-surface-700">
            <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                <i :class="[presentacionEstado(ESTADO.MONTAJE_DESMONTAJE).icon, 'text-base']"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="text-sm font-bold text-surface-900 dark:text-surface-0 m-0">{{ estadoEtapa?.nombre }}</h3>
                    <Tag v-if="enEstado(cotizacion, ESTADO.CONCLUIDO)" :value="estadosStore.porCodigo[ESTADO.CONCLUIDO]?.nombre" :severity="presentacionEstado(ESTADO.CONCLUIDO).severity" :icon="presentacionEstado(ESTADO.CONCLUIDO).icon" class="text-xs font-bold" />
                </div>
                <p class="text-xs text-surface-600 dark:text-surface-400 m-0 mt-0.5">{{ estadoEtapa?.descripcion }}</p>
            </div>
        </div>

        <div v-if="cargando && !pasos.length" class="py-6 flex items-center justify-center gap-2 text-sm text-muted-color">
            <i class="pi pi-spin pi-spinner"></i> Cargando documentos...
        </div>

        <!-- Documentos en orden: cada uno se habilita cuando el anterior está firmado (regla del backend) -->
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
            <div
                v-for="(paso, idx) in pasos"
                :key="paso.codigo"
                class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-800 border shadow-xs flex flex-col justify-between gap-3"
                :class="paso.completo ? 'border-emerald-200 dark:border-emerald-800/60' : paso.documento ? 'border-amber-200 dark:border-amber-800/60' : 'border-dashed border-surface-300 dark:border-surface-700'"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div
                            :class="[
                                'w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-xs font-bold',
                                paso.completo ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : paso.habilitado ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400' : 'bg-surface-100 dark:bg-surface-700 text-surface-500'
                            ]"
                        >
                            <i v-if="paso.completo" class="pi pi-lock text-base" />
                            <span v-else>{{ idx + 1 }}</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">{{ paso.titulo }}</p>
                            <p class="text-xs text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">{{ subtitulo(paso) }}</p>
                        </div>
                    </div>
                    <Tag v-if="paso.completo" :value="esActa(paso) ? 'Subida' : 'Firmado'" severity="success" icon="pi pi-check-circle" class="text-xs px-2 py-0.5 shrink-0" />
                    <Tag v-else-if="paso.documento" value="Pendiente Firma" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                    <Tag v-else-if="paso.habilitado" value="Pendiente" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                    <Tag v-else value="En espera" severity="secondary" class="text-xs px-2 py-0.5 shrink-0" />
                </div>

                <!-- Miniatura del PDF firmado -->
                <div v-if="paso.completo" class="relative rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                    <iframe :src="getStorageUrl(paso.documento.pdf_firmado_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'" class="w-full h-[150px] border-0 pointer-events-none select-none bg-white" loading="lazy" />
                    <div class="absolute inset-0 cursor-pointer" title="Click para ampliar" @click="verFirmado(paso)" />
                </div>
                <div v-else-if="paso.documento" class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-amber-500/30 bg-surface-50/50 dark:bg-surface-800/40 p-3 text-center gap-1.5">
                    <i class="pi pi-file-word text-2xl text-blue-700 dark:text-blue-400"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Registrado el {{ formatoFecha(paso.documento.fecha) }}</span>
                    <span class="text-xs text-surface-500 dark:text-surface-400">Descárguelo en Word, hágalo firmar y suba el PDF firmado</span>
                </div>
                <div v-else class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-dashed border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-800/40 p-3 text-center gap-1.5">
                    <i :class="['text-2xl', paso.habilitado ? (esActa(paso) ? 'pi pi-file-pdf text-amber-500' : 'pi pi-file-edit text-amber-500') : 'pi pi-clock text-surface-400']"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">{{ mensajeVacio(paso, idx) }}</span>
                </div>

                <!-- Acciones -->
                <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60 min-h-[2.25rem]">
                    <template v-if="paso.completo">
                        <Button label="Ver" icon="pi pi-verified" severity="success" class="!py-1.5 !px-3 text-xs font-semibold flex-1" @click="verFirmado(paso)" />
                        <Button v-if="!esActa(paso)" label="Word" icon="pi pi-file-word" severity="secondary" outlined :loading="descargando === paso.codigo" class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0" title="Descargar el original en Word" @click="descargarWord(paso)" />
                        <Button v-if="esActa(paso) && puedeRegistrar(paso) && !siguienteRegistrado(idx)" icon="pi pi-refresh" severity="secondary" text class="!py-1.5 !px-2 text-xs shrink-0" title="Reemplazar acta" @click="$emit('abrir-acta', { tipo: RUTAS[paso.codigo], titulo: paso.titulo, documento: paso.documento })" />
                    </template>
                    <template v-else-if="paso.documento">
                        <Button label="Descargar Word" icon="pi pi-file-word" severity="secondary" outlined :loading="descargando === paso.codigo" class="!py-1.5 !px-2.5 text-xs font-semibold flex-1" @click="descargarWord(paso)" />
                        <template v-if="puedeRegistrar(paso)">
                            <Button label="Subir Firmado" icon="pi pi-upload" severity="success" outlined class="!py-1.5 !px-2.5 text-xs font-semibold flex-1" @click="$emit('abrir-subir-firmado', { tipo: RUTAS[paso.codigo], doc: paso.documento })" />
                            <Button icon="pi pi-pencil" severity="secondary" text class="!py-1.5 !px-2 text-xs shrink-0" title="Editar documento" @click="$emit('abrir-documento', RUTAS[paso.codigo])" />
                        </template>
                    </template>
                    <template v-else-if="puedeRegistrar(paso)">
                        <Button v-if="esActa(paso)" label="Subir acta" icon="pi pi-upload" severity="primary" class="!py-1.5 !px-3 text-xs font-bold flex-1" @click="$emit('abrir-acta', { tipo: RUTAS[paso.codigo], titulo: paso.titulo, documento: null })" />
                        <Button v-else label="Llenar documento" icon="pi pi-file-edit" severity="primary" class="!py-1.5 !px-3 text-xs font-bold flex-1" @click="$emit('abrir-documento', RUTAS[paso.codigo])" />
                    </template>
                    <span v-else-if="paso.habilitado && !puedeGestionar" class="text-xs font-semibold text-surface-600 dark:text-surface-400 py-1.5"><i class="pi pi-lock text-xs mr-1"></i>Lo registra el ejecutivo comercial del expediente.</span>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { useAuthStore } from '@/stores/auth';
import { useEstadosStore } from '@/stores/estados';
import { alcanzoEstado, enEstado, presentacionEstado, ESTADO } from '@/utils/cotizacionProcesos';
import documentoServices from '@/services/documento.services';

// Última etapa: Logística, Nota a Seguridad y Registro de Vehículos (Word, se suben firmados), las actas de
// entrega y devolución (solo PDF) y el Informe de Cierre (Word; firmado, el expediente pasa a Concluido). El orden y quién registra los decide el backend (GET montaje-desmontaje).
const props = defineProps({
    cotizacion: { type: Object, required: true }
});

const emit = defineEmits(['abrir-documento', 'abrir-subir-firmado', 'abrir-acta', 'ver-pdf']);

// Código del documento → segmento de su ruta en la API
const RUTAS = {
    LOGISTICA_EVENTO: 'logistica-evento',
    NOTA_SEGURIDAD: 'nota-seguridad',
    REGISTRO_VEHICULOS: 'registro-vehiculos',
    ACTA_ENTREGA: 'entrega',
    ACTA_DEVOLUCION: 'devolucion',
    INFORME_CIERRE: 'informe-cierre'
};

const avisar = useAvisar();
const authStore = useAuthStore();
const estadosStore = useEstadosStore();
const estadoEtapa = computed(() => estadosStore.porCodigo[ESTADO.MONTAJE_DESMONTAJE]);

const pasos = ref([]);
const enEtapa = ref(false);
const esPropietario = ref(false);
const cargando = ref(false);
const descargando = ref(null);

const cargar = async () => {
    if (!props.cotizacion?.id || !alcanzoEstado(props.cotizacion, ESTADO.MONTAJE_DESMONTAJE)) return;
    try {
        cargando.value = true;
        const { data } = await documentoServices.getMontajeDesmontaje(props.cotizacion.id);
        pasos.value = data.pasos || [];
        enEtapa.value = !!data.en_etapa;
        esPropietario.value = !!data.es_propietario;
    } catch (e) {
        avisar({ titulo: 'Error', mensaje: e.response?.data?.message || 'No se pudieron cargar los documentos de la etapa.', severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        cargando.value = false;
    }
};

// El detalle vuelve a cargar la cotización tras cada guardado: se recargan los pasos
watch(() => props.cotizacion, cargar, { immediate: true });

const puedeGestionar = computed(() => enEtapa.value && esPropietario.value && !authStore.isJefe && authStore.can('cotizaciones.editar'));
const puedeRegistrar = (paso) => puedeGestionar.value && paso.habilitado && (!paso.documento || Number(paso.documento.usuario_id) === Number(authStore.user?.id));
const esActa = (paso) => paso.formato === 'pdf';
const siguienteRegistrado = (idx) => !!pasos.value[idx + 1]?.documento;

const subtitulo = (paso) => {
    if (esActa(paso)) return paso.documento?.fecha ? `Del ${formatoFecha(paso.documento.fecha)}` : 'Se sube en PDF';
    return paso.documento?.cite ? `N° ${paso.documento.cite}` : 'Se entrega en Word';
};

const mensajeVacio = (paso, idx) => {
    if (!paso.habilitado) return `Se habilita al firmar: ${pasos.value[idx - 1]?.titulo}`;
    if (esActa(paso)) return 'Acta pendiente de subir';
    return 'Documento pendiente de registro';
};

const getStorageUrl = (path) => {
    if (!path) return '';
    if (path.startsWith('http') || path.startsWith('blob:')) return path;
    const defaultOrigin = typeof window !== 'undefined' && window.location ? `http://${window.location.hostname}:8081` : 'http://localhost:8081';
    const baseUrl = import.meta.env.VITE_API_URL ? import.meta.env.VITE_API_URL.replace(/\/api\/?$/, '') : defaultOrigin;
    return `${baseUrl}/storage/${path.replace(/^\/+/, '')}`;
};

const verFirmado = (paso) => emit('ver-pdf', { titulo: `${paso.titulo}${esActa(paso) ? '' : ' (FIRMADO)'}`, subtitulo: props.cotizacion?.codigo || '', path: paso.documento.pdf_firmado_path });

// El Word se arma en el backend con el contenido congelado al guardar el documento
const descargarWord = async (paso) => {
    try {
        descargando.value = paso.codigo;
        const res = await documentoServices.getDocumentoWord(props.cotizacion.id, paso.documento.id);
        const url = URL.createObjectURL(new Blob([res.data], { type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = `${paso.titulo}_${paso.documento.cite || props.cotizacion?.codigo || props.cotizacion?.id}`.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-zA-Z0-9_-]/g, '_') + '.docx';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (e) {
        avisar({ titulo: 'Error', mensaje: `No se pudo generar el Word de ${paso.titulo}.`, severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        descargando.value = null;
    }
};

const formatoFecha = (fecha) => {
    if (!fecha) return '-';
    const d = new Date(String(fecha).slice(0, 10) + 'T12:00:00');
    return isNaN(d) ? fecha : d.toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' });
};
</script>
