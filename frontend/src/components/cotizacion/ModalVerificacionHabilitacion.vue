<template>
    <Dialog
        :visible="visible"
        @update:visible="$emit('update:visible', $event)"
        modal
        header="Formulario de Verificación de Habilitación / Inhabilitación del Arrendatario"
        :style="{ width: '92vw', maxWidth: '1460px' }"
        :breakpoints="{ '1280px': '96vw', '768px': '98vw' }"
        :closable="!guardando"
        :dismissableMask="false"
        class="p-fluid"
    >
        <div v-if="cargando" class="py-20 flex flex-col items-center justify-center gap-3 text-muted-color">
            <i class="pi pi-spin pi-spinner text-3xl text-primary"></i>
            <span class="text-sm font-medium">Cargando datos de la cotización y plantilla oficial...</span>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- COLUMNA IZQUIERDA: FORMULARIO DE VERIFICACIÓN (5 Cols) -->
            <div class="lg:col-span-5 max-h-[76vh] overflow-y-auto pr-1 space-y-4 text-xs">
                <!-- Aviso de bloqueo si ya está firmado -->
                <div v-if="estaBloqueado" class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 flex items-start gap-2.5">
                    <i class="pi pi-lock text-base mt-0.5 shrink-0"></i>
                    <div>
                        <p class="font-bold m-0">Documento Firmado y Bloqueado</p>
                        <p class="m-0 mt-0.5 opacity-90">Esta verificación ya cuenta con respaldo firmado adjunto y no puede modificarse.</p>
                    </div>
                </div>

                <!-- 1. DATOS DE IDENTIFICACIÓN DE LA SOLICITUD -->
                <div class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-surface-200 dark:border-surface-700">
                        <span class="font-bold text-surface-700 dark:text-surface-200 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="pi pi-id-card text-primary"></i> 1. Datos de Identificación
                        </span>
                        <Tag :value="datosCotizacion.codigo || 'Cotización'" severity="info" class="text-[11px]" />
                    </div>

                    <!-- Información preliminar no editable recuperada de la cotización y cliente -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200/80 dark:border-surface-700">
                        <div class="sm:col-span-2">
                            <span class="block text-[10px] font-bold uppercase text-muted-color">Denominación del Evento</span>
                            <span class="font-bold text-surface-900 dark:text-surface-0">{{ datosCotizacion.denominacion_evento || '—' }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase text-muted-color">Fecha(s) Solicitada(s)</span>
                            <span class="font-semibold text-surface-800 dark:text-surface-100">{{ datosCotizacion.fechas_solicitadas || '—' }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase text-muted-color">Tipo de Evento</span>
                            <span class="font-semibold text-surface-800 dark:text-surface-100">{{ datosCotizacion.tipo_evento || '—' }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="block text-[10px] font-bold uppercase text-muted-color">Ambiente(s) Solicitado(s)</span>
                            <span class="font-semibold text-surface-800 dark:text-surface-100">{{ datosCotizacion.ambientes_solicitados || '—' }}</span>
                        </div>
                        <div class="sm:col-span-2 pt-2 border-t border-surface-200 dark:border-surface-700">
                            <span class="block text-[10px] font-bold uppercase text-muted-color">Representante / Responsable</span>
                            <span class="font-semibold text-surface-900 dark:text-surface-0">{{ form.representante || '—' }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase text-muted-color">NIT / C.I.</span>
                            <span class="font-semibold text-surface-800 dark:text-surface-100">{{ form.nit_ci || '—' }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase text-muted-color">Teléfono / Contacto</span>
                            <span class="font-semibold text-surface-800 dark:text-surface-100">{{ form.telefono_contacto || '—' }}</span>
                        </div>
                    </div>

                    <!-- Único campo editable de identificación: Fecha de Solicitud -->
                    <div>
                        <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                            Fecha de Solicitud <span class="text-red-500">*</span>
                        </label>
                        <DatePicker
                            v-model="form.fecha_solicitud_date"
                            dateFormat="dd/mm/yy"
                            showIcon
                            fluid
                            :disabled="estaBloqueado"
                            inputClass="text-xs"
                        />
                    </div>
                </div>

                <!-- 2. CRITERIOS DE VERIFICACIÓN -->
                <div class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-2xs space-y-3">
                    <div class="pb-2 border-b border-surface-200 dark:border-surface-700 font-bold text-surface-700 dark:text-surface-200 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="pi pi-list-check text-primary"></i> Criterios de Verificación <span class="text-red-500">*</span>
                    </div>

                    <div class="space-y-2.5">
                        <div
                            v-for="(item, idx) in form.criterios_respuestas"
                            :key="idx"
                            class="p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 flex flex-col gap-2"
                        >
                            <div class="flex items-start gap-2">
                                <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-primary/10 text-primary font-bold text-[11px] shrink-0">
                                    {{ item.numero }}
                                </span>
                                <span class="text-surface-800 dark:text-surface-100 leading-snug">{{ item.criterio }}</span>
                            </div>
                            <div class="flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    :disabled="estaBloqueado"
                                    @click="item.respuesta = 'si'"
                                    :class="[
                                        'px-3 py-1 rounded-lg text-xs font-bold border transition-all cursor-pointer',
                                        item.respuesta === 'si'
                                            ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs'
                                            : 'bg-surface-0 dark:bg-surface-900 text-surface-600 dark:text-surface-300 border-surface-300 dark:border-surface-600 hover:border-emerald-400'
                                    ]"
                                >
                                    <i class="pi pi-check mr-1 text-[10px]"></i> Sí
                                </button>
                                <button
                                    type="button"
                                    :disabled="estaBloqueado"
                                    @click="item.respuesta = 'no'"
                                    :class="[
                                        'px-3 py-1 rounded-lg text-xs font-bold border transition-all cursor-pointer',
                                        item.respuesta === 'no'
                                            ? 'bg-rose-600 text-white border-rose-600 shadow-xs'
                                            : 'bg-surface-0 dark:bg-surface-900 text-surface-600 dark:text-surface-300 border-surface-300 dark:border-surface-600 hover:border-rose-400'
                                    ]"
                                >
                                    <i class="pi pi-times mr-1 text-[10px]"></i> No
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. RESULTADO DE LA VERIFICACIÓN -->
                <div class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-2xs space-y-2.5">
                    <div class="pb-2 border-b border-surface-200 dark:border-surface-700 font-bold text-surface-700 dark:text-surface-200 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="pi pi-shield text-primary"></i> 2. Resultado de la Verificación <span class="text-red-500">*</span>
                    </div>

                    <div class="space-y-2">
                        <button
                            v-for="op in opcionesResultado"
                            :key="op.codigo"
                            type="button"
                            :disabled="estaBloqueado"
                            @click="form.resultado = op.codigo"
                            :class="[
                                'w-full text-left p-2.5 rounded-xl border transition-all flex items-start gap-2.5 cursor-pointer',
                                form.resultado === op.codigo
                                    ? claseActivaResultado(op.codigo)
                                    : 'bg-surface-0 dark:bg-surface-900 border-surface-200 dark:border-surface-700 text-surface-700 dark:text-surface-300 hover:border-primary/50'
                            ]"
                        >
                            <i :class="iconoResultado(op.codigo)" class="text-sm mt-0.5 shrink-0"></i>
                            <div>
                                <div class="font-bold text-xs">{{ op.codigo }}</div>
                                <div class="text-[11px] opacity-90 leading-snug">{{ op.texto }}</div>
                            </div>
                        </button>
                    </div>

                    <div v-if="form.resultado === 'INHABILITADO' || form.resultado === 'OBSERVADO'" class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-[11px] flex items-start gap-2">
                        <i class="pi pi-exclamation-triangle mt-0.5 shrink-0"></i>
                        <span>Con resultado <b>{{ form.resultado }}</b>, el avance al Paso 2 (Confirmación de Reserva) quedará bloqueado hasta regularizar la habilitación.</span>
                    </div>
                </div>

                <!-- 4. JUSTIFICACIÓN / OBSERVACIONES -->
                <div class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-2xs space-y-2">
                    <label class="block font-bold text-surface-700 dark:text-surface-200 uppercase tracking-wider">
                        3. Justificación / Observaciones del Resultado
                        <span v-if="requiereJustificacion" class="text-red-500">*</span>
                    </label>
                    <Textarea
                        v-model="form.justificacion"
                        rows="4"
                        fluid
                        autoResize
                        :disabled="estaBloqueado"
                        class="text-xs"
                        :placeholder="requiereJustificacion ? 'Obligatorio: detalle los motivos de la inhabilitación u observación...' : 'Opcional: consigne aclaraciones o antecedentes relevantes...'"
                    />
                </div>
            </div>

            <!-- COLUMNA DERECHA: LIENZO OFICIAL EN VIVO (7 Cols) -->
            <div class="lg:col-span-7 max-h-[76vh] overflow-y-auto p-2 sm:p-4 rounded-2xl bg-surface-100/80 dark:bg-surface-950/80 border border-surface-200 dark:border-surface-800 shadow-inner flex flex-col">
                <DocumentoHojaCanvas
                    ref="canvasVerifRef"
                    :datos="datosCanvasVerificacion"
                    tipo-documento="verificacion-habilitacion"
                />
            </div>
        </div>

        <template #footer>
            <div class="flex flex-col sm:flex-row justify-between items-center gap-3 pt-3 border-t border-surface-200 dark:border-surface-700 w-full">
                <div class="text-xs text-muted-color">
                    <span v-if="verificacionGuardada" class="flex items-center gap-1.5">
                        <i class="pi pi-history text-primary"></i>
                        Último estado guardado:
                        <Tag :value="verificacionGuardada.resultado" :severity="severityResultado(verificacionGuardada.resultado)" class="text-[11px]" />
                    </span>
                </div>
                <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <Button label="Cerrar" icon="pi pi-times" text severity="secondary" @click="$emit('update:visible', false)" />
                    <Button label="Descargar PDF" icon="pi pi-file-pdf" severity="secondary" outlined :disabled="cargando" @click="descargarPdfDesdeCanvas" />
                    <Button
                        v-if="!estaBloqueado"
                        label="Guardar Verificación"
                        icon="pi pi-check"
                        severity="primary"
                        :disabled="cargando"
                        :loading="guardando"
                        @click="guardarVerificacion"
                    />
                </div>
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import documentoServices from '@/services/documento.services';
import DocumentoHojaCanvas from './DocumentoHojaCanvas.vue';
import { sanitizarPayload } from '@/utils/formSanitizer';

const props = defineProps({
    visible: { type: Boolean, default: false },
    cotizacion: { type: Object, default: null }
});

const emit = defineEmits(['update:visible', 'saved']);
const toast = useToast();

const cargando = ref(false);
const guardando = ref(false);
const canvasVerifRef = ref(null);
const plantillaEstatico = ref({});
const datosCotizacion = ref({});
const verificacionGuardada = ref(null);
const documentoGuardado = ref(null);

const form = reactive({
    fecha_solicitud_date: new Date(),
    representante: '',
    nit_ci: '',
    telefono_contacto: '',
    criterios_respuestas: [],
    resultado: null,
    justificacion: ''
});

const estaBloqueado = computed(() => {
    return Boolean(verificacionGuardada.value?.bloqueado || documentoGuardado.value?.bloqueado || documentoGuardado.value?.pdf_firmado_path);
});

const requiereJustificacion = computed(() => {
    return form.resultado === 'INHABILITADO' || form.resultado === 'OBSERVADO';
});

const opcionesResultado = computed(() => {
    if (Array.isArray(plantillaEstatico.value?.opciones_resultado) && plantillaEstatico.value.opciones_resultado.length > 0) {
        return plantillaEstatico.value.opciones_resultado;
    }
    return [
        { codigo: 'HABILITADO', texto: 'HABILITADO PARA CONTINUAR CON EL PROCESO DE COTIZACIÓN / ARRENDAMIENTO' },
        { codigo: 'INHABILITADO', texto: 'INHABILITADO PARA CONTINUAR CON EL PROCESO' },
        { codigo: 'OBSERVADO', texto: 'OBSERVADO – REQUIERE ACLARACIÓN, SUBSANACIÓN O VERIFICACIÓN COMPLEMENTARIA' }
    ];
});

function formatearFechaDMY(d) {
    if (!d) return '';
    const date = d instanceof Date ? d : new Date(String(d) + 'T12:00:00');
    if (isNaN(date.getTime())) return '';
    const dd = String(date.getDate()).padStart(2, '0');
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const yyyy = date.getFullYear();
    return `${dd}/${mm}/${yyyy}`;
}

function formatearFechaISO(d) {
    if (!d) return '';
    const date = d instanceof Date ? d : new Date(String(d) + 'T12:00:00');
    if (isNaN(date.getTime())) return '';
    const yyyy = date.getFullYear();
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const dd = String(date.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
}

const datosCanvasVerificacion = computed(() => ({
    ...plantillaEstatico.value,
    tipo_estructura: 'formulario_verificacion',
    titulo: `Verificacion_Habilitacion_${datosCotizacion.value.codigo || props.cotizacion?.id || 'CFCHM'}`,
    logo_url: plantillaEstatico.value?.logo_url || '/image/plantilla/logo-ucpp-oficial.png',
    fondo_agua_url: plantillaEstatico.value?.fondo_agua_url || '/image/plantilla/fondo-agua.png',
    fondo_agua_opacidad: plantillaEstatico.value?.fondo_agua_opacidad ?? 25,
    mostrar_fondo_agua: plantillaEstatico.value?.mostrar_fondo_agua !== false,
    fecha_solicitud_texto: formatearFechaDMY(form.fecha_solicitud_date),
    denominacion_evento: datosCotizacion.value.denominacion_evento || '',
    fechas_solicitadas: datosCotizacion.value.fechas_solicitadas || '',
    ambientes_solicitados: datosCotizacion.value.ambientes_solicitados || '',
    tipo_evento: datosCotizacion.value.tipo_evento || '',
    representante: form.representante,
    nit_ci: form.nit_ci,
    telefono_contacto: form.telefono_contacto,
    criterios_respuestas: form.criterios_respuestas,
    resultado: form.resultado,
    justificacion: form.justificacion
}));

function claseActivaResultado(codigo) {
    if (codigo === 'HABILITADO') return 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-500 text-emerald-800 dark:text-emerald-200 ring-1 ring-emerald-500';
    if (codigo === 'INHABILITADO') return 'bg-rose-50 dark:bg-rose-950/40 border-rose-500 text-rose-800 dark:text-rose-200 ring-1 ring-rose-500';
    return 'bg-amber-50 dark:bg-amber-950/40 border-amber-500 text-amber-800 dark:text-amber-200 ring-1 ring-amber-500';
}

function iconoResultado(codigo) {
    if (codigo === 'HABILITADO') return 'pi pi-check-circle text-emerald-600';
    if (codigo === 'INHABILITADO') return 'pi pi-ban text-rose-600';
    return 'pi pi-exclamation-circle text-amber-600';
}

function severityResultado(codigo) {
    if (codigo === 'HABILITADO') return 'success';
    if (codigo === 'INHABILITADO') return 'danger';
    return 'warn';
}

async function cargarFormulario() {
    if (!props.cotizacion?.id) return;
    try {
        cargando.value = true;
        const { data } = await documentoServices.getFormularioVerificacion(props.cotizacion.id);
        plantillaEstatico.value = data.plantilla?.contenido_estatico || {};
        datosCotizacion.value = data.datos_cotizacion || {};
        verificacionGuardada.value = data.verificacion || null;
        documentoGuardado.value = data.documento || null;

        const vf = data.valores_formulario || {};
        form.fecha_solicitud_date = vf.fecha_solicitud ? new Date(vf.fecha_solicitud + 'T12:00:00') : new Date();
        form.representante = vf.representante || '';
        form.nit_ci = vf.nit_ci || '';
        form.telefono_contacto = vf.telefono_contacto || '';
        form.criterios_respuestas = Array.isArray(vf.criterios_respuestas)
            ? vf.criterios_respuestas.map(c => ({ ...c }))
            : [];
        form.resultado = vf.resultado || null;
        form.justificacion = vf.justificacion || '';
    } catch (e) {
        console.error('Error al cargar formulario de verificación', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: e.response?.data?.message || 'No se pudo cargar el formulario de verificación.',
            life: 5000
        });
    } finally {
        cargando.value = false;
    }
}

async function guardarVerificacion() {
    if (!form.fecha_solicitud_date) {
        toast.add({
            severity: 'warn',
            summary: 'Fecha Requerida',
            detail: 'Seleccione la Fecha de Solicitud.',
            life: 4000
        });
        return;
    }

    const faltanCriterios = form.criterios_respuestas.some(c => c.respuesta !== 'si' && c.respuesta !== 'no');
    if (faltanCriterios) {
        toast.add({
            severity: 'warn',
            summary: 'Criterios Pendientes',
            detail: 'Debe marcar Sí o No en todos los criterios de verificación.',
            life: 4000
        });
        return;
    }

    if (!form.resultado) {
        toast.add({
            severity: 'warn',
            summary: 'Resultado Requerido',
            detail: 'Seleccione el resultado de la verificación (HABILITADO, INHABILITADO u OBSERVADO).',
            life: 4000
        });
        return;
    }

    if (requiereJustificacion.value && !form.justificacion?.trim()) {
        toast.add({
            severity: 'warn',
            summary: 'Justificación Obligatoria',
            detail: `Debe consignar la justificación cuando el resultado es ${form.resultado}.`,
            life: 4500
        });
        return;
    }

    try {
        guardando.value = true;
        const hojasDom = document.querySelectorAll('#lienzo-impresion-documento .hoja-carta-fisica');
        const htmlCanvas = hojasDom && hojasDom.length > 0
            ? Array.from(hojasDom).map(el => el.outerHTML).join('\n')
            : null;

        const payload = sanitizarPayload({
            fecha_solicitud: formatearFechaISO(form.fecha_solicitud_date),
            criterios_respuestas: form.criterios_respuestas,
            resultado: form.resultado,
            justificacion: form.justificacion,
            html_canvas: htmlCanvas
        });

        const { data } = await documentoServices.guardarVerificacion(props.cotizacion.id, payload);
        verificacionGuardada.value = data.verificacion || null;
        documentoGuardado.value = data.documento || null;

        toast.add({
            severity: 'success',
            summary: 'Verificación Registrada',
            detail: data.message || 'El formulario fue guardado correctamente en la base de datos.',
            life: 4000
        });
        emit('saved', data);
    } catch (e) {
        console.error('Error al guardar verificación', e);
        toast.add({
            severity: 'error',
            summary: 'Error al Guardar',
            detail: e.response?.data?.message || 'No se pudo registrar la verificación.',
            life: 5000
        });
    } finally {
        guardando.value = false;
    }
}

async function descargarPdfDesdeCanvas() {
    if (canvasVerifRef.value?.descargarPdf) {
        await canvasVerifRef.value.descargarPdf();
    }
}

watch(
    () => props.visible,
    (open) => {
        if (open) cargarFormulario();
    }
);
</script>
