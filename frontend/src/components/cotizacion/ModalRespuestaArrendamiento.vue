<template>
    <Dialog :visible="visible" @update:visible="$emit('update:visible', $event)" modal
        :style="{ width: '95vw', maxWidth: '1520px' }" :breakpoints="{ '1280px': '96vw', '960px': '98vw', '640px': '99vw' }">
        <template #header>
            <div class="flex items-center gap-3">
                <div :class="[
                    'w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0',
                    esServiciosAdicionales
                        ? 'bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300'
                        : 'bg-sky-100 dark:bg-sky-900/40 text-sky-700 dark:text-sky-300'
                ]">
                    <i class="pi pi-file-edit text-lg"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0 leading-tight">
                        {{ tituloModal }}
                    </h3>
                    <p class="text-xs text-muted-color m-0 mt-0.5">
                        Lienzo reactivo en tiempo real con membrete oficial UCPP, Century Gothic y vinculación legal automática
                    </p>
                </div>
            </div>
        </template>

        <div v-if="cargandoFormulario" class="py-16 flex flex-col items-center justify-center gap-3 text-muted-color">
            <i class="pi pi-spin pi-spinner text-2xl text-primary"></i>
            <span class="text-xs font-medium">Cargando datos preestablecidos de la cotización y plantilla...</span>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5 pt-1 items-start">
            <!-- COLUMNA IZQUIERDA: ENTRADAS OPERATIVAS (TÉCNICO COMERCIAL) -->
            <div class="lg:col-span-5 xl:col-span-5 space-y-4 max-h-[76vh] overflow-y-auto pr-1">
                <!-- Banner informativo -->
                <div :class="[
                    'flex items-start gap-3 p-3.5 rounded-xl border text-xs',
                    esServiciosAdicionales
                        ? 'bg-indigo-50/70 dark:bg-indigo-950/20 border-indigo-200 dark:border-indigo-800 text-indigo-900 dark:text-indigo-200'
                        : 'bg-sky-50/70 dark:bg-sky-950/20 border-sky-200 dark:border-sky-800 text-sky-900 dark:text-sky-200'
                ]">
                    <i :class="[
                        'pi pi-info-circle mt-0.5 text-base flex-shrink-0',
                        esServiciosAdicionales ? 'text-indigo-600 dark:text-indigo-400' : 'text-sky-600 dark:text-sky-400'
                    ]"></i>
                    <div class="leading-relaxed">
                        <span class="font-bold">{{ esServiciosAdicionales ? 'Nota de Servicios Adicionales:' : 'Emisión previa obligatoria:' }}</span>
                        {{ descripcionBanner }}
                    </div>
                </div>

                <!-- Identificación de la Naturaleza Jurídica del Cliente -->
                <div class="p-3 rounded-xl border border-surface-200 dark:border-surface-700 bg-surface-50 dark:bg-surface-800/70 flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-primary-100 dark:bg-primary-950/60 text-primary flex items-center justify-center font-bold shrink-0">
                            <i class="pi pi-shield text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[10px] text-muted-color uppercase font-bold tracking-tight">Naturaleza Jurídica del Cliente</div>
                            <div class="font-bold text-surface-900 dark:text-surface-0 truncate" :title="naturalezaCliente || 'Persona Natural'">
                                {{ naturalezaCliente || 'Persona Natural / Sin clasificar' }}
                            </div>
                        </div>
                    </div>
                    <Tag :value="requisitosFiltrados ? 'Cláusula B Vinculada' : 'Plantilla General'" :severity="requisitosFiltrados ? 'success' : 'secondary'" class="text-[10px] shrink-0" />
                </div>

            <!-- SECCIÓN 1: DATOS DE LA NOTA (FORMULARIO PRINCIPAL) -->
            <div
                class="p-4 rounded-xl bg-surface-50 dark:bg-surface-900/50 border border-surface-200 dark:border-surface-700 space-y-4">
                <div class="flex items-center justify-between border-b border-surface-200 dark:border-surface-700 pb-2">
                    <span
                        class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                        <i class="pi pi-file text-primary"></i> Datos de la Nota Institucional
                    </span>
                    <span class="text-[11px] text-muted-color">Campos requeridos para la emisión</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Fecha de la Nota -->
                    <div>
                        <label
                            class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-tight mb-1.5">
                            Fecha de la Nota <span class="text-red-500">*</span>
                        </label>
                        <DatePicker v-model="form.fecha" dateFormat="yy-mm-dd" showIcon fluid :invalid="!!errores.fecha"
                            placeholder="aaaa-mm-dd" @input="onDateTyping('fecha', $event)" />
                        <small v-if="errores.fecha" data-error-campo="fecha" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha }}</small>
                        <p class="text-[11px] text-muted-color mt-1">Fecha con la que se emitirá la nota oficial.</p>
                    </div>

                    <!-- CITE (Número) -->
                    <div>
                        <label
                            class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-tight mb-1.5">
                            CITE / Número de Nota <span class="text-red-500">*</span>
                        </label>
                        <div
                            :class="['flex items-stretch rounded-lg overflow-hidden border focus-within:ring-1 focus-within:ring-primary focus-within:border-primary',
                                errores.cite ? 'border-red-500 dark:border-red-400' : 'border-surface-300 dark:border-surface-600']">
                            <span
                                class="bg-surface-100 dark:bg-surface-800 text-surface-600 dark:text-surface-300 px-3 flex items-center text-xs font-semibold select-none border-r border-surface-300 dark:border-surface-600">
                                {{ form.prefijo_cite || 'MEFP/UCPP/ UCFCM/NE N°' }}
                            </span>
                            <InputText v-model.trim="form.cite" class="!border-none !ring-0 flex-1 text-sm font-bold"
                                placeholder="001" />
                            <span
                                class="bg-surface-100 dark:bg-surface-800 text-surface-500 dark:text-surface-400 px-3 flex items-center text-xs font-semibold select-none border-l border-surface-300 dark:border-surface-600">
                                /{{ form.anio }}
                            </span>
                        </div>
                        <small v-if="errores.cite" data-error-campo="cite" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.cite }}</small>
                        <p class="text-[11px] text-muted-color mt-1">Número correlativo asignado a esta nota.</p>
                    </div>

                    <!-- Del (Fecha solicitud del cliente): la nota de Servicios no la cita -->
                    <div v-if="!esServiciosAdicionales">
                        <label
                            class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-tight mb-1.5">
                            En atención a solicitud de fecha (Del)
                        </label>
                        <DatePicker v-model="form.del" dateFormat="yy-mm-dd" showIcon showClear fluid
                            placeholder="Opcional: aaaa-mm-dd" @input="onDateTyping('del', $event)" />
                        <p class="text-[11px] text-muted-color mt-1">Fecha de la nota o solicitud presentada por el
                            cliente.</p>
                    </div>

                    <!-- Canales oficiales: iguales en toda nota (usuario marcado como contacto oficial), no editables aquí -->
                    <div class="md:col-span-2 p-3 rounded-lg bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700">
                        <span class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-tight mb-1.5">
                            Canales oficiales de coordinación
                        </span>
                        <div v-if="valoresDefecto.telefono || valoresDefecto.correo_electronico" class="flex flex-wrap gap-x-5 gap-y-1 text-sm text-surface-800 dark:text-surface-100">
                            <span v-if="valoresDefecto.telefono"><i class="pi pi-phone text-primary mr-1.5"></i>{{ valoresDefecto.telefono }}</span>
                            <span v-if="valoresDefecto.correo_electronico"><i class="pi pi-envelope text-primary mr-1.5"></i>{{ valoresDefecto.correo_electronico }}</span>
                        </div>
                        <p v-else class="m-0 text-sm font-semibold text-amber-700 dark:text-amber-300">
                            No hay un usuario marcado como contacto oficial (se marca en Usuarios).
                        </p>
                        <p class="text-xs text-muted-color mt-1 mb-0">Son los mismos en todas las notas: los del usuario marcado como contacto oficial (se cambia en Usuarios).</p>
                    </div>

                    <!-- Hoja de Ruta -->
                    <div>
                        <label
                            class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-tight mb-1.5">
                            Hoja de Ruta (HR)
                        </label>
                        <InputText v-model.trim="form.hoja_ruta" fluid placeholder="Ej: 2026-43414-R" />
                        <p class="text-[11px] text-muted-color mt-1">Hoja de ruta institucional (pie de página).</p>
                    </div>

                    <!-- Moscas / Iniciales -->
                    <div>
                        <label
                            class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-tight mb-1.5">
                            Moscas / Iniciales
                        </label>
                        <InputText v-model.trim="form.moscas" fluid placeholder="Iniciales de los firmantes" />
                        <p class="text-[11px] text-muted-color mt-1">Iniciales del personal que elaboró y revisó la
                            nota.</p>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN 2: DATOS DEL DESTINATARIO Y EVENTO (CALCULADOS / EDITABLES) -->
            <div
                class="border border-surface-200 dark:border-surface-700 rounded-xl overflow-hidden bg-white dark:bg-surface-900 shadow-xs">
                <button type="button" @click="seccionEventoColapsada = !seccionEventoColapsada"
                    class="w-full p-3.5 flex items-center justify-between text-left hover:bg-surface-50 dark:hover:bg-surface-800/60 transition-colors">
                    <div class="flex items-center gap-2.5">
                        <i class="pi pi-user-edit text-primary text-sm"></i>
                        <div>
                            <span
                                class="text-xs font-bold text-surface-800 dark:text-surface-200 uppercase tracking-wide">
                                Destinatario y Datos del Evento
                            </span>
                            <span
                                class="ml-2 text-[10px] bg-primary-50 dark:bg-primary-950/40 text-primary dark:text-primary-300 font-semibold px-2 py-0.5 rounded-full">
                                Autocompletado del sistema
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-muted-color">
                        <span>{{ seccionEventoColapsada ? (esServiciosAdicionales ? 'Ver detalle' : 'Ver / Editar fechas') : 'Ocultar' }}</span>
                        <i
                            :class="['pi text-xs transition-transform', seccionEventoColapsada ? 'pi-chevron-down' : 'pi-chevron-up']"></i>
                    </div>
                </button>

                <div v-show="!seccionEventoColapsada"
                    class="p-4 border-t border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-900/30 space-y-4">
                    <!-- Información Base de la Cotización (Solo lectura en tarjeta ejecutiva) -->
                    <div class="rounded-lg border border-surface-200 dark:border-surface-700 bg-white dark:bg-surface-900 p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between border-b border-surface-100 dark:border-surface-800 pb-1.5">
                            <span class="text-[11px] font-bold text-surface-500 dark:text-surface-400 uppercase tracking-wider flex items-center gap-1.5">
                                <i class="pi pi-lock text-[10px]"></i>
                                Información base de la cotización
                            </span>
                            <span class="text-[10px] text-surface-400">Solo lectura</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-2 text-xs">
                            <div>
                                <span class="block text-[10px] font-semibold text-surface-400 uppercase">Destinatario (Señor/a)</span>
                                <span class="font-semibold text-surface-800 dark:text-surface-100">{{ form.destinatario_nombre || 'Sin especificar' }}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-semibold text-surface-400 uppercase">Cargo e Institución</span>
                                <span class="font-semibold text-surface-800 dark:text-surface-100">{{ form.destinatario_cargo_institucion || 'Sin especificar' }}</span>
                            </div>
                            <div class="md:col-span-2">
                                <span class="block text-[10px] font-semibold text-surface-400 uppercase">Nombre del Evento</span>
                                <span class="font-semibold text-surface-800 dark:text-surface-100">{{ form.evento_nombre || 'Sin especificar' }}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-semibold text-surface-400 uppercase">Fechas del Evento</span>
                                <span class="font-semibold text-surface-800 dark:text-surface-100">
                                    {{ form.fecha_evento_ini || '-' }}
                                    <template v-if="form.fecha_evento_fin && form.fecha_evento_fin !== form.fecha_evento_ini">
                                        al {{ form.fecha_evento_fin }}
                                    </template>
                                </span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-semibold text-surface-400 uppercase">
                                    {{ esServiciosAdicionales ? 'Servicios / Espacio' : 'Espacios Arrendados' }}
                                </span>
                                <span class="font-semibold text-surface-800 dark:text-surface-100">{{ form.espacios_texto || 'Sin especificar' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Fechas de Montaje y Desmontaje (Únicos campos editables de esta sección) -->
                    <div v-if="!esServiciosAdicionales" class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                        <div>
                            <label
                                class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-tight mb-1">
                                Fecha de Montaje (1 día antes) <span class="text-red-500">*</span>
                            </label>
                            <DatePicker v-model="form.fecha_montaje" dateFormat="yy-mm-dd" showIcon fluid :invalid="!!errores.fecha_montaje"
                                placeholder="aaaa-mm-dd" @input="onDateTyping('fecha_montaje', $event)" />
                            <small v-if="errores.fecha_montaje" data-error-campo="fecha_montaje" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha_montaje }}</small>
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-tight mb-1">
                                Fecha de Desmontaje (1 día después) <span class="text-red-500">*</span>
                            </label>
                            <DatePicker v-model="form.fecha_desmontaje" dateFormat="yy-mm-dd" showIcon fluid :invalid="!!errores.fecha_desmontaje"
                                placeholder="aaaa-mm-dd" @input="onDateTyping('fecha_desmontaje', $event)" />
                            <small v-if="errores.fecha_desmontaje" data-error-campo="fecha_desmontaje" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha_desmontaje }}</small>
                        </div>
                    </div>
                </div>
            </div>
            </div>

            <!-- COLUMNA DERECHA: LIENZO REACTIVO EN VIVO (HOJA FERIAL UCPP) -->
            <div class="lg:col-span-7 xl:col-span-7 max-h-[76vh] overflow-y-auto p-2 sm:p-4 rounded-2xl bg-surface-100/80 dark:bg-surface-950/80 border border-surface-200 dark:border-surface-800 shadow-inner flex flex-col">
                <DocumentoHojaCanvas
                    ref="canvasModalRef"
                    :naturaleza-juridica="naturalezaCliente"
                    :datos="datosCanvasModal"
                />
            </div>
        </div>

        <template #footer>
            <div
                class="flex flex-col sm:flex-row justify-between items-center gap-3 pt-4 border-t border-surface-200 dark:border-surface-700 w-full">
                <div>
                    <span v-if="docEmitido" class="text-xs text-muted-color flex items-center gap-1.5">
                        <i class="pi pi-history text-primary"></i>
                        Última emisión registrada: <b class="text-surface-800 dark:text-surface-200">{{ docEmitido.cite
                            }}</b>
                    </span>
                </div>
                <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <Button label="Cancelar" icon="pi pi-times" text severity="secondary"
                        @click="$emit('update:visible', false)" />

                    <Button label="Descargar PDF" icon="pi pi-download" severity="secondary" outlined
                        :disabled="cargandoFormulario" :loading="descargandoPdf" @click="descargarArchivoPdf" />

                    <Button label="Vista Previa" icon="pi pi-eye" severity="info" outlined
                        :disabled="cargandoFormulario" :loading="cargandoPreview" @click="generarVistaPrevia" />

                    <Button label="Guardar y Emitir PDF" icon="pi pi-check" severity="primary"
                        :disabled="cargandoFormulario" :loading="guardando" @click="guardarDocumento" />
                </div>
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useAvisar } from '@/composables/useAvisar';
import { useErroresValidacion } from '@/composables/useErroresValidacion';
import documentoServices from '@/services/documento.services';
import plantillaDocumentoServices from '@/services/plantillaDocumento.services';
import DocumentoHojaCanvas from './DocumentoHojaCanvas.vue';
import { sanitizarPayload, normalizarCodigoCite } from '@/utils/formSanitizer';
import { plazoDiasHabiles } from '@/utils/textoPlantilla';

const props = defineProps({
    visible: {
        type: Boolean,
        default: false
    },
    cotizacion: {
        type: Object,
        default: null
    },
    docEmitido: {
        type: Object,
        default: null
    },
    tipoDocumento: {
        type: String,
        default: 'respuesta-arrendamiento' // 'respuesta-arrendamiento' | 'respuesta-servicios-adicionales'
    }
});

const emit = defineEmits(['update:visible', 'preview-pdf', 'saved']);
const toast = useToast();

const esServiciosAdicionales = computed(() => props.tipoDocumento === 'respuesta-servicios-adicionales');

const tituloModal = computed(() =>
    esServiciosAdicionales.value
        ? 'Respuesta a Solicitud de Cotización Servicios Adicionales'
        : 'Respuesta a Solicitud de Cotización por Arrendamiento'
);

const descripcionBanner = computed(() =>
    esServiciosAdicionales.value
        ? 'Este documento institucional responde formalmente a la solicitud de servicios adicionales, especificando el pago total en la cuenta de Recursos Propios y el 10% de garantía en la cuenta de Fondo Rotativo.'
        : 'Este documento institucional responde formalmente a la solicitud del cliente detallando las condiciones del arrendamiento, plazos de pago y cuentas bancarias oficiales antes de proceder a la confirmación de la reserva.'
);

const cargandoFormulario = ref(false);
const cargandoPreview = ref(false);
const descargandoPdf = ref(false);
const guardando = ref(false);
const seccionEventoColapsada = ref(true);

const naturalezaCliente = ref(null);
const requisitosFiltrados = ref(null);
const valoresDefecto = ref({});

const canvasModalRef = ref(null);
const plazoDias = ref(null);

// Errores de validación del backend (las reglas viven allí) pintados en cada campo del formulario
const { errores, reiniciar: reiniciarValidacion, manejarError } = useErroresValidacion(() => prepararPayload());
// Las fechas de montaje/desmontaje están en una sección plegable: se abre si el servidor las rechaza
watch(() => errores.value.fecha_montaje || errores.value.fecha_desmontaje, (hay) => {
    if (hay) seccionEventoColapsada.value = false;
});
const avisar = useAvisar();

const datosCanvasModal = computed(() => ({
    ...valoresDefecto.value,
    ...form,
    resaltar_variables: false,
    anio: form.fecha instanceof Date && !isNaN(form.fecha.getTime()) ? form.fecha.getFullYear() : form.anio,
    del_texto: formatFechaLargaEs(form.del, ''),
    fecha_montaje_texto: formatFechaLargaEs(form.fecha_montaje, valoresDefecto.value.fecha_montaje_texto || ''),
    fecha_desmontaje_texto: formatFechaLargaEs(form.fecha_desmontaje, valoresDefecto.value.fecha_desmontaje_texto || ''),
    plazo: plazoTexto.value,
    requisitos_filtrados: requisitosFiltrados.value,
    titulo: tituloModal.value,
}));

const plazoTexto = computed(() => plazoDiasHabiles(plazoDias.value));

const form = reactive({
    fecha: new Date(),
    cite: '',
    del: null,
    plazo: '',
    hoja_ruta: '',
    moscas: '',
    destinatario_nombre: '',
    destinatario_cargo_institucion: '',
    evento_nombre: '',
    fecha_evento_ini: '',
    fecha_evento_fin: '',
    fecha_montaje: null,
    fecha_desmontaje: null,
    espacios_texto: '',
    prefijo_cite: 'MEFP/UCPP/ UCFCM/NE N°',
    anio: new Date().getFullYear(),
});

const onDateTyping = (campo, event) => {
    const val = event?.target?.value ? String(event.target.value).trim() : '';
    if (/^\d{4}-\d{2}-\d{2}$/.test(val)) {
        const parsed = new Date(val + 'T12:00:00');
        if (!isNaN(parsed.getTime())) {
            form[campo] = parsed;
        }
    } else if (val === '' && campo === 'del') {
        form.del = null;
    }
};

const formatLocalDate = (date) => {
    if (!date) return '';
    if (typeof date === 'string') {
        return date.includes('T') ? date.split('T')[0] : date;
    }
    if (date instanceof Date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }
    return '';
};

const cargarDatosFormulario = async () => {
    if (!props.cotizacion?.id) return;
    try {
        cargandoFormulario.value = true;
        reiniciarValidacion();
        const res = await documentoServices.getFormularioPorTipo(props.cotizacion.id, props.tipoDocumento);
        const data = res.data.valores_defecto || {};

        naturalezaCliente.value = res.data.naturaleza_juridica_cliente || null;
        requisitosFiltrados.value = res.data.requisitos_filtrados || null;
        valoresDefecto.value = data;

        form.fecha = data.fecha ? new Date(data.fecha + 'T12:00:00') : new Date();
        form.cite = data.cite || '';
        form.del = data.del ? new Date(data.del + 'T12:00:00') : null;
        form.plazo = '';
        if (props.docEmitido && props.docEmitido.plazo) {
            const matchPlazo = String(props.docEmitido.plazo).match(/\((\d+)\)/) || String(props.docEmitido.plazo).match(/\b(\d+)\b/);
            plazoDias.value = matchPlazo ? parseInt(matchPlazo[1], 10) : (data.plazo_dias_evento || null);
        } else {
            // Prellenado desde BD: plazo propio de la plantilla (Servicios) o el del tipo de evento
            plazoDias.value = data.plazo_dias_evento || null;
        }
        form.hoja_ruta = data.hoja_ruta || '';
        form.moscas = data.moscas || '';

        form.destinatario_nombre = data.destinatario_nombre || '';
        form.destinatario_cargo_institucion = data.destinatario_cargo_institucion || '';
        form.evento_nombre = data.evento_nombre || '';
        form.fecha_evento_ini = data.fecha_evento_ini || '';
        form.fecha_evento_fin = data.fecha_evento_fin || '';
        form.fecha_montaje = data.fecha_montaje ? new Date(data.fecha_montaje + 'T12:00:00') : null;
        form.fecha_desmontaje = data.fecha_desmontaje ? new Date(data.fecha_desmontaje + 'T12:00:00') : null;
        form.espacios_texto = data.espacios_texto || '';
        form.prefijo_cite = data.prefijo_cite || 'MEFP/UCPP/ UCFCM/NE N°';
        form.anio = form.fecha ? form.fecha.getFullYear() : new Date().getFullYear();
    } catch (e) {
        console.error('Error al cargar formulario de respuesta', e);
        avisar({ titulo: 'Error', mensaje: 'No se pudieron cargar los datos del formulario de respuesta.', severity: 'danger', icono: 'pi pi-times-circle' });
        emit('update:visible', false);
    } finally {
        cargandoFormulario.value = false;
    }
};

const formatFechaLargaEs = (dateVal, fallback = '') => {
    if (!dateVal) return fallback;
    const meses = [
        'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
        'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'
    ];
    let d = null;
    if (dateVal instanceof Date && !isNaN(dateVal.getTime())) {
        d = dateVal;
    } else if (typeof dateVal === 'string' && dateVal.trim() !== '') {
        const clean = dateVal.trim().includes('T') ? dateVal.trim().split('T')[0] : dateVal.trim();
        const parsed = new Date(clean + 'T12:00:00');
        if (!isNaN(parsed.getTime())) d = parsed;
    }
    if (!d) return fallback;
    return `${d.getDate()} de ${meses[d.getMonth()]} de ${d.getFullYear()}`;
};

const prepararPayload = () => {
    return sanitizarPayload({
        fecha: formatLocalDate(form.fecha),
        cite: normalizarCodigoCite(form.cite),
        del: form.del ? formatLocalDate(form.del) : null,
        plazo: plazoTexto.value,
        hoja_ruta: form.hoja_ruta,
        moscas: form.moscas ? String(form.moscas).trim().toUpperCase() : '',
        destinatario_nombre: form.destinatario_nombre,
        destinatario_cargo_institucion: form.destinatario_cargo_institucion,
        evento_nombre: form.evento_nombre,
        fecha_montaje: formatLocalDate(form.fecha_montaje),
        fecha_desmontaje: formatLocalDate(form.fecha_desmontaje),
    });
};

watch(
    () => props.visible,
    (newVal) => {
        if (newVal) {
            cargarDatosFormulario();
        }
    },
    { immediate: true }
);

const capturarHtmlCanvas = () => {
    const htmlScoped = canvasModalRef.value?.capturarHtml?.();
    if (htmlScoped) return htmlScoped;
    const hojasElements = document.querySelectorAll('#lienzo-impresion-documento .hoja-carta-fisica');
    if (!hojasElements || hojasElements.length === 0) return '';
    return Array.from(hojasElements).map(el => el.outerHTML).join('\n');
};

const generarVistaPrevia = async () => {
    if (!form.cite) {
        avisar({ titulo: 'CITE requerido', mensaje: 'Por favor ingrese el número correlativo de CITE para generar la vista previa.', severity: 'warn', icono: 'pi pi-exclamation-triangle' });
        return;
    }
    try {
        cargandoPreview.value = true;
        const htmlCanvas = capturarHtmlCanvas();
        if (!htmlCanvas) {
            avisar({ titulo: 'Lienzo no disponible', mensaje: 'No se pudo capturar el documento del lienzo. Cierre y vuelva a abrir el formulario.', severity: 'danger', icono: 'pi pi-times-circle' });
            return;
        }
        const response = await plantillaDocumentoServices.htmlAPdf({ html: htmlCanvas, titulo: tituloModal.value });
        const blob = new Blob([response.data], { type: 'application/pdf' });
        const blobUrl = URL.createObjectURL(blob);

        emit('preview-pdf', {
            titulo: `Vista Previa: ${tituloModal.value}`,
            subtitulo: `CITE: ${form.prefijo_cite || 'MEFP/UCPP/ UCFCM/NE N°'} ${form.cite}/${form.anio}`,
            url: blobUrl
        });
    } catch (e) {
        console.error('Error al generar vista previa', e);
        const msg = e.response?.data?.message || 'No se pudo generar la vista previa del documento.';
        avisar({ titulo: 'Error', mensaje: msg, severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        cargandoPreview.value = false;
    }
};

const descargarArchivoPdf = async () => {
    if (!form.cite) {
        avisar({ titulo: 'CITE requerido', mensaje: 'Por favor ingrese el número correlativo de CITE antes de descargar el PDF.', severity: 'warn', icono: 'pi pi-exclamation-triangle' });
        return;
    }
    try {
        descargandoPdf.value = true;
        if (canvasModalRef.value?.descargarPdf) {
            await canvasModalRef.value.descargarPdf();
            toast.add({
                severity: 'success',
                summary: 'Descarga Completada',
                detail: 'El archivo PDF oficial se ha descargado directamente a su equipo.',
                life: 4000
            });
            return;
        }
        const htmlCanvas = capturarHtmlCanvas();
        if (!htmlCanvas) {
            avisar({ titulo: 'Lienzo no disponible', mensaje: 'No se pudo capturar el documento del lienzo. Cierre y vuelva a abrir el formulario.', severity: 'danger', icono: 'pi pi-times-circle' });
            return;
        }
        const citeNum = String(form.cite).trim().replace(/[^a-zA-Z0-9_-]/g, '_');
        const tipoSlug = props.tipoDocumento === 'respuesta-servicios-adicionales' ? 'SERVICIOS_ADICIONALES' : 'ARRENDAMIENTO';
        const nombreArchivo = `UCPP_${tipoSlug}_CITE_${citeNum}_${form.anio}`;
        const response = await plantillaDocumentoServices.htmlAPdf({ html: htmlCanvas, titulo: nombreArchivo });
        const blob = new Blob([response.data], { type: 'application/pdf' });
        const blobUrl = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = blobUrl;
        link.download = `${nombreArchivo}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(blobUrl);

        toast.add({
            severity: 'success',
            summary: 'Descarga Completada',
            detail: 'El archivo PDF oficial se ha descargado directamente a su equipo.',
            life: 4000
        });
    } catch (e) {
        console.error('Error al descargar archivo PDF', e);
        const msg = e.response?.data?.message || 'No se pudo descargar el archivo PDF.';
        avisar({ titulo: 'Error', mensaje: msg, severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        descargandoPdf.value = false;
    }
};

const guardarDocumento = async () => {
    try {
        guardando.value = true;
        // El PDF del documento es siempre el HTML del lienzo: DomPDF solo lo imprime (si falta, el backend lo rechaza)
        const payload = { ...prepararPayload(), html_canvas: capturarHtmlCanvas() };
        const res = await documentoServices.guardarPorTipo(props.cotizacion.id, props.tipoDocumento, payload);
        emit('saved', res.data);
        emit('update:visible', false);
        avisar({
            titulo: 'Documento registrado',
            mensaje: res.data?.message || 'La nota institucional fue generada y guardada con éxito.',
            detalle: 'Imprímala, hágala firmar y suba el PDF firmado para completar el expediente.'
        });
    } catch (e) {
        console.error('Error al guardar documento de respuesta', e);
        await manejarError(e, 'Error al guardar y emitir el documento.');
    } finally {
        guardando.value = false;
    }
};
</script>

