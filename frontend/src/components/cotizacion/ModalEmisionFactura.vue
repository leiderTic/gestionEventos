<template>
    <Dialog
        :visible="visible"
        @update:visible="$emit('update:visible', $event)"
        modal
        header="Nota Interna · Remisión de Depósito y Solicitud de Emisión de Factura"
        :style="{ width: '92vw', maxWidth: '1460px' }"
        :breakpoints="{ '1280px': '96vw', '768px': '98vw' }"
        :closable="!guardando"
        :dismissableMask="false"
    >
        <div v-if="cargando" class="py-12 flex flex-col items-center justify-center gap-3">
            <i class="pi pi-spin pi-spinner text-3xl text-primary"></i>
            <span class="text-sm text-muted-color">Cargando depósitos y datos de facturación...</span>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- COLUMNA IZQUIERDA: FORMULARIO -->
            <div class="lg:col-span-5 xl:col-span-5 max-h-[75vh] overflow-y-auto pr-1 space-y-4">
                <!-- Información Base (Solo Lectura) -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-900/50 border border-surface-200 dark:border-surface-700 space-y-2">
                    <div class="flex items-center justify-between border-b border-surface-200 dark:border-surface-700 pb-1.5">
                        <span class="text-[11px] font-bold text-surface-600 dark:text-surface-300 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="pi pi-lock text-[10px]"></i> Información base de la cotización
                        </span>
                        <span class="text-[10px] text-surface-400">Solo lectura</span>
                    </div>
                    <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-xs">
                        <div class="col-span-2">
                            <span class="block text-[10px] font-semibold text-surface-400 uppercase">Evento</span>
                            <span class="font-bold text-surface-800 dark:text-surface-100">{{ baseInfo.evento_nombre }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-semibold text-surface-400 uppercase">Espacios</span>
                            <span class="font-semibold text-surface-800 dark:text-surface-100">{{ baseInfo.espacios_texto }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-semibold text-surface-400 uppercase">Fecha(s)</span>
                            <span class="font-semibold text-surface-800 dark:text-surface-100">{{ baseInfo.fechas_evento_texto }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-semibold text-surface-400 uppercase">Monto Cotizado</span>
                            <span class="font-bold text-emerald-700 dark:text-emerald-400">Bs {{ baseInfo.monto_cotizado_texto }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-semibold text-surface-400 uppercase">DE (Solicitante)</span>
                            <span class="font-semibold text-surface-800 dark:text-surface-100">{{ baseInfo.remitente_nombre }}</span>
                        </div>
                    </div>
                </div>

                <!-- Datos de la Nota Interna -->
                <div class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-3">
                    <div class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider border-b border-surface-200 dark:border-surface-700 pb-1.5">
                        Datos de la Nota Interna
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Fecha de Nota <span class="text-red-500">*</span>
                            </label>
                            <DatePicker v-model="form.fecha" dateFormat="yy-mm-dd" showIcon fluid :invalid="!!errores.fecha" @input="onDateTyping($event)" />
                            <small v-if="errores.fecha" data-error-campo="fecha" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                CITE / Número NI <span class="text-red-500">*</span>
                            </label>
                            <div :class="['flex items-stretch rounded-lg overflow-hidden border', errores.cite ? 'border-red-500 dark:border-red-400' : 'border-surface-300 dark:border-surface-600']">
                                <span class="bg-surface-100 dark:bg-surface-800 px-2 flex items-center text-[10px] font-semibold text-surface-600 dark:text-surface-300 border-r border-surface-300 dark:border-surface-600">
                                    {{ plantilla.prefijo_cite }}
                                </span>
                                <InputText v-model.trim="form.cite" class="!border-none !ring-0 flex-1 text-sm font-bold" placeholder="N° de CITE" />
                            </div>
                            <small v-if="errores.cite" data-error-campo="cite" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.cite }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Hoja de Ruta (H.R.)</label>
                            <InputText v-model.trim="form.hoja_ruta" fluid placeholder="Hoja de ruta de la nota" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Moscas / Iniciales</label>
                            <InputText v-model.trim="form.moscas" fluid class="uppercase" placeholder="Iniciales de los firmantes" />
                        </div>
                    </div>
                </div>

                <!-- Depósitos Registrados -->
                <div class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-2.5">
                    <div class="flex items-center justify-between border-b border-surface-200 dark:border-surface-700 pb-1.5">
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                            Depósitos Bancarios ({{ form.depositos_detalle.length }})
                        </span>
                        <span class="text-[11px] text-emerald-600 font-semibold">Cargado de bouchers</span>
                    </div>
                    <div v-for="(dep, idx) in form.depositos_detalle" :key="idx" class="p-2.5 rounded-lg bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-2 text-xs">
                        <div class="flex items-center justify-between font-bold text-surface-700 dark:text-surface-200">
                            <span>Depósito #{{ idx + 1 }} ({{ dep.tipo_pago || 'PAGO' }})</span>
                            <span class="text-emerald-600">Bs {{ dep.monto }} · Comp. {{ dep.comprobante }}</span>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-surface-500 uppercase mb-1">Concepto del Depósito</label>
                            <InputText v-model.trim="dep.concepto" fluid class="text-xs" />
                        </div>
                    </div>
                </div>

                <!-- Detalle de Facturación y Entrega -->
                <div class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-3">
                    <div class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider border-b border-surface-200 dark:border-surface-700 pb-1.5">
                        Detalle de Emisión de Factura
                    </div>
                    <div v-for="(fac, fIdx) in form.facturas_detalle" :key="fIdx" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-surface-600 dark:text-surface-400 uppercase mb-1">Razón Social / Nombre a Facturar <span class="text-red-500">*</span></label>
                            <InputText v-model.trim="fac.nombre" fluid :invalid="!!errores[`facturas_detalle.${fIdx}.nombre`]" />
                            <small v-if="errores[`facturas_detalle.${fIdx}.nombre`]" :data-error-campo="`facturas_detalle.${fIdx}.nombre`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`facturas_detalle.${fIdx}.nombre`] }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-600 dark:text-surface-400 uppercase mb-1">NIT <span class="text-red-500">*</span></label>
                            <InputText v-model.trim="fac.nit" fluid :invalid="!!errores[`facturas_detalle.${fIdx}.nit`]" />
                            <small v-if="errores[`facturas_detalle.${fIdx}.nit`]" :data-error-campo="`facturas_detalle.${fIdx}.nit`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`facturas_detalle.${fIdx}.nit`] }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-600 dark:text-surface-400 uppercase mb-1">Monto a Facturar (Bs) <span class="text-red-500">*</span></label>
                            <InputText v-model.trim="fac.monto" fluid :invalid="!!errores[`facturas_detalle.${fIdx}.monto`]" />
                            <small v-if="errores[`facturas_detalle.${fIdx}.monto`]" :data-error-campo="`facturas_detalle.${fIdx}.monto`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`facturas_detalle.${fIdx}.monto`] }}</small>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-surface-600 dark:text-surface-400 uppercase mb-1">Concepto de Factura <span class="text-red-500">*</span></label>
                            <InputText v-model.trim="fac.concepto" fluid :invalid="!!errores[`facturas_detalle.${fIdx}.concepto`]" />
                            <small v-if="errores[`facturas_detalle.${fIdx}.concepto`]" :data-error-campo="`facturas_detalle.${fIdx}.concepto`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`facturas_detalle.${fIdx}.concepto`] }}</small>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t border-surface-200 dark:border-surface-700">
                        <div>
                            <label class="block text-xs font-bold text-surface-600 dark:text-surface-400 uppercase mb-1">Remitir factura a <span class="text-red-500">*</span></label>
                            <InputText v-model.trim="form.contacto_entrega_nombre" fluid :invalid="!!errores.contacto_entrega_nombre" />
                            <small v-if="errores.contacto_entrega_nombre" data-error-campo="contacto_entrega_nombre" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.contacto_entrega_nombre }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-600 dark:text-surface-400 uppercase mb-1">Celular de contacto</label>
                            <InputText v-model.trim="form.contacto_entrega_telefono" fluid placeholder="Ej: 70000000" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLUMNA DERECHA: PREVISUALIZACIÓN EN VIVO -->
            <div class="lg:col-span-7 xl:col-span-7 max-h-[75vh] overflow-y-auto p-2 sm:p-4 rounded-2xl bg-surface-100/80 dark:bg-surface-950/80 border border-surface-200 dark:border-surface-800 shadow-inner flex flex-col">
                <DocumentoHojaCanvas
                    :datos="datosCanvas"
                />
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 w-full pt-3 border-t border-surface-200 dark:border-surface-700">
                <Button label="Cancelar" icon="pi pi-times" text severity="secondary" :disabled="guardando" @click="$emit('update:visible', false)" />
                <Button label="Descargar PDF" icon="pi pi-download" severity="secondary" outlined :disabled="cargando || !form.cite" :loading="descargando" @click="descargarPdf" />
                <Button label="Guardar y Emitir PDF" icon="pi pi-check" severity="primary" :disabled="cargando" :loading="guardando" @click="guardar" />
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { useErroresValidacion } from '@/composables/useErroresValidacion';
import documentoServices from '@/services/documento.services';
import plantillaDocumentoServices from '@/services/plantillaDocumento.services';
import DocumentoHojaCanvas from './DocumentoHojaCanvas.vue';

const props = defineProps({
    visible: { type: Boolean, default: false },
    cotizacion: { type: Object, default: null },
});

const emit = defineEmits(['update:visible', 'saved']);

const cargando = ref(false);
const guardando = ref(false);
const descargando = ref(false);

const plantilla = ref({});
const baseInfo = reactive({
    evento_nombre: '',
    espacios_texto: '',
    fechas_evento_texto: '',
    monto_cotizado_texto: '',
    remitente_nombre: '',
});

const form = reactive({
    fecha: new Date(),
    cite: '',
    hoja_ruta: '',
    moscas: '',
    depositos_detalle: [],
    facturas_detalle: [],
    contacto_entrega_nombre: '',
    contacto_entrega_telefono: '',
});

// Errores de validación del backend (las reglas viven allí) pintados en cada campo del formulario
const { errores, reiniciar: reiniciarValidacion, manejarError } = useErroresValidacion(() => payloadNota());
const avisar = useAvisar();

const cargarFormulario = async () => {
    if (!props.cotizacion?.id) return;
    try {
        cargando.value = true;
        reiniciarValidacion();
        const res = await documentoServices.getFormularioEmisionFactura(props.cotizacion.id);
        plantilla.value = res.data.plantilla || {};
        const v = res.data.valores_defecto || {};
        baseInfo.evento_nombre = v.evento_nombre || '';
        baseInfo.espacios_texto = v.espacios_texto || '';
        baseInfo.fechas_evento_texto = v.fechas_evento_texto || '';
        baseInfo.monto_cotizado_texto = v.monto_cotizado_texto || '';
        baseInfo.remitente_nombre = v.remitente_nombre || '';

        form.fecha = v.fecha ? new Date(v.fecha + 'T12:00:00') : new Date();
        form.cite = v.cite || '';
        form.hoja_ruta = v.hoja_ruta || '';
        form.moscas = v.moscas || '';
        form.depositos_detalle = JSON.parse(JSON.stringify(v.depositos_detalle || []));
        form.facturas_detalle = JSON.parse(JSON.stringify(v.facturas_detalle || []));
        form.contacto_entrega_nombre = v.contacto_entrega_nombre || '';
        form.contacto_entrega_telefono = v.contacto_entrega_telefono || '';
    } catch (e) {
        avisar({ titulo: 'Error', mensaje: 'No se pudo cargar el formulario de Emisión de Factura.', severity: 'danger', icono: 'pi pi-times-circle' });
        emit('update:visible', false);
    } finally {
        cargando.value = false;
    }
};

watch(() => props.visible, (val) => {
    if (val) cargarFormulario();
}, { immediate: true });

const onDateTyping = (event) => {
    const val = event?.target?.value ? String(event.target.value).trim() : '';
    if (/^\d{4}-\d{2}-\d{2}$/.test(val)) {
        const p = new Date(val + 'T12:00:00');
        if (!isNaN(p.getTime())) form.fecha = p;
    }
};

const datosCanvas = computed(() => ({
    ...plantilla.value,
    tipo_estructura: 'emision_factura',
    resaltar_variables: false,
    fecha: form.fecha,
    anio: form.fecha instanceof Date && !isNaN(form.fecha.getTime()) ? form.fecha.getFullYear() : new Date().getFullYear(),
    cite: form.cite || '____',
    hoja_ruta: form.hoja_ruta,
    moscas: form.moscas,
    remitente_nombre: baseInfo.remitente_nombre,
    evento_nombre: baseInfo.evento_nombre,
    espacios_texto: baseInfo.espacios_texto,
    fechas_evento_texto: baseInfo.fechas_evento_texto,
    monto_cotizado_texto: baseInfo.monto_cotizado_texto,
    depositos_detalle: form.depositos_detalle,
    facturas_detalle: form.facturas_detalle,
    contacto_entrega_nombre: form.contacto_entrega_nombre,
    contacto_entrega_telefono: form.contacto_entrega_telefono || '---',
    titulo: `Emision_Factura_${props.cotizacion?.codigo || props.cotizacion?.id || 'CFCHM'}`,
}));

const capturarHtmlCanvas = () => {
    const hojas = document.querySelectorAll('#lienzo-impresion-documento .hoja-carta-fisica');
    if (!hojas || hojas.length === 0) return '';
    return Array.from(hojas).map(el => el.outerHTML).join('\n');
};

const formatDateYMD = (d) => {
    if (!d) return '';
    if (typeof d === 'string') return d.split('T')[0];
    if (d instanceof Date) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }
    return '';
};

const descargarPdf = async () => {
    const html = capturarHtmlCanvas();
    if (!html) return;
    try {
        descargando.value = true;
        const titulo = `Emision_Factura_${props.cotizacion?.codigo || 'CFCHM'}`;
        const res = await plantillaDocumentoServices.htmlAPdf({ html, titulo });
        const blob = new Blob([res.data], { type: 'application/pdf' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${titulo.replace(/[^a-zA-Z0-9_-]/g, '_')}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => window.URL.revokeObjectURL(url), 1000);
    } catch (e) {
        avisar({ titulo: 'Error', mensaje: 'No se pudo descargar el PDF.', severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        descargando.value = false;
    }
};

// Lo que se envía al guardar (mismas claves que valida el backend)
const payloadNota = () => ({
    fecha: formatDateYMD(form.fecha),
    cite: form.cite,
    hoja_ruta: form.hoja_ruta,
    moscas: form.moscas,
    depositos_detalle: form.depositos_detalle,
    facturas_detalle: form.facturas_detalle,
    contacto_entrega_nombre: form.contacto_entrega_nombre,
    contacto_entrega_telefono: form.contacto_entrega_telefono,
});

const guardar = async () => {
    try {
        guardando.value = true;
        const res = await documentoServices.guardarEmisionFactura(props.cotizacion.id, {
            ...payloadNota(),
            html_canvas: capturarHtmlCanvas(),
        });
        emit('saved', res.data);
        emit('update:visible', false);
        avisar({
            titulo: 'Documento registrado',
            mensaje: res.data?.message || 'La Nota Interna de Emisión de Factura fue guardada con éxito.',
            detalle: 'Imprímala, hágala firmar y suba el PDF firmado para completar el expediente.'
        });
    } catch (e) {
        await manejarError(e, 'No se pudo guardar el documento.');
    } finally {
        guardando.value = false;
    }
};
</script>
