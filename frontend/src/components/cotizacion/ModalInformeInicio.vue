<template>
    <Dialog
        :visible="visible"
        @update:visible="$emit('update:visible', $event)"
        modal
        header="Informe de Inicio"
        :style="{ width: '92vw', maxWidth: '1460px' }"
        :breakpoints="{ '1280px': '96vw', '768px': '98vw' }"
        :closable="!guardando"
        :dismissableMask="false"
    >
        <div v-if="cargando" class="py-12 flex flex-col items-center justify-center gap-3">
            <i class="pi pi-spin pi-spinner text-3xl text-primary"></i>
            <span class="text-sm text-muted-color">Cargando los datos del expediente...</span>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- COLUMNA IZQUIERDA: FORMULARIO -->
            <div class="lg:col-span-5 max-h-[75vh] overflow-y-auto pr-1 space-y-4">
                <!-- Datos que salen del expediente (solo lectura) -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-900/50 border border-surface-200 dark:border-surface-700 space-y-2">
                    <div class="flex items-center justify-between border-b border-surface-200 dark:border-surface-700 pb-1.5">
                        <span class="text-xs font-bold text-surface-600 dark:text-surface-300 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="pi pi-lock text-xs"></i> Datos del expediente
                        </span>
                        <span class="text-xs text-surface-500">Solo lectura</span>
                    </div>
                    <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-xs">
                        <div v-for="dato in datosLectura" :key="dato.etiqueta" :class="dato.ancho ? 'col-span-2' : ''">
                            <span class="block text-xs font-semibold text-surface-500 uppercase">{{ dato.etiqueta }}</span>
                            <span class="font-semibold text-surface-800 dark:text-surface-100">{{ dato.valor || '—' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Datos del informe -->
                <div class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-3">
                    <div class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider border-b border-surface-200 dark:border-surface-700 pb-1.5">Datos del informe</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Fecha <span class="text-red-500">*</span></label>
                            <DatePicker v-model="form.fecha" dateFormat="yy-mm-dd" showIcon fluid :disabled="bloqueado" :invalid="!!errores.fecha" />
                            <small v-if="errores.fecha" data-error-campo="fecha" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">CITE <span class="text-red-500">*</span></label>
                            <div :class="['flex items-stretch rounded-lg overflow-hidden border', errores.cite ? 'border-red-500 dark:border-red-400' : 'border-surface-300 dark:border-surface-600']">
                                <span class="bg-surface-100 dark:bg-surface-800 px-2 flex items-center text-xs font-semibold text-surface-600 dark:text-surface-300 border-r border-surface-300 dark:border-surface-600">{{ plantilla.prefijo_cite }}</span>
                                <InputText v-model.trim="form.cite" class="!border-none !ring-0 flex-1 text-sm font-bold" placeholder="N°" :disabled="bloqueado" />
                            </div>
                            <small v-if="errores.cite" data-error-campo="cite" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.cite }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Hoja de ruta</label>
                            <InputText v-model.trim="form.hoja_ruta" fluid placeholder="2026-00000-R" :disabled="bloqueado" :invalid="!!errores.hoja_ruta" />
                            <small v-if="errores.hoja_ruta" data-error-campo="hoja_ruta" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.hoja_ruta }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Moscas</label>
                            <InputText v-model.trim="form.moscas" fluid class="uppercase" :disabled="bloqueado" :invalid="!!errores.moscas" />
                            <small v-if="errores.moscas" data-error-campo="moscas" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.moscas }}</small>
                        </div>
                    </div>
                </div>

                <!-- Depósitos validados que se citan en las conclusiones (solo lectura) -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-900/50 border border-surface-200 dark:border-surface-700 space-y-2">
                    <div class="flex items-center justify-between border-b border-surface-200 dark:border-surface-700 pb-1.5">
                        <span class="text-xs font-bold text-surface-600 dark:text-surface-300 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="pi pi-lock text-xs"></i> Depósitos validados ({{ depositos.length }})
                        </span>
                        <span class="text-xs text-surface-500">Solo lectura</span>
                    </div>
                    <div v-for="(dep, idx) in depositos" :key="idx" class="text-xs border-b last:border-b-0 border-surface-200 dark:border-surface-700 pb-1.5">
                        <div class="font-semibold text-surface-800 dark:text-surface-100">{{ idx + 1 }}. {{ dep.concepto }}</div>
                        <div class="text-surface-600 dark:text-surface-300">{{ dep.cuenta }} · {{ dep.fecha }} · Comp. {{ dep.comprobante }} · Bs {{ dep.monto }}</div>
                    </div>
                    <span v-if="!depositos.length" class="block text-xs font-semibold text-red-600 dark:text-red-400">El expediente no tiene depósitos validados.</span>
                </div>

                <p class="text-xs text-muted-color m-0">
                    <i class="pi pi-info-circle mr-1"></i> El informe se descarga en Word: los párrafos de Desarrollo y los textos de Limpieza, Seguridad y Asistencia médica pueden corregirse en Word antes de firmar.
                </p>
            </div>

            <!-- COLUMNA DERECHA: VISTA PREVIA (la misma fuente del Word) -->
            <div class="lg:col-span-7 max-h-[75vh] overflow-y-auto p-2 sm:p-4 rounded-2xl bg-surface-100/80 dark:bg-surface-950/80 border border-surface-200 dark:border-surface-800 shadow-inner flex flex-col">
                <DocumentoHojaCanvas ref="canvasRef" :datos="datosCanvas" />
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 w-full pt-3 border-t border-surface-200 dark:border-surface-700">
                <Button label="Cancelar" icon="pi pi-times" text severity="secondary" :disabled="guardando" @click="$emit('update:visible', false)" />
                <Button v-if="!bloqueado" label="Guardar informe" icon="pi pi-check" severity="primary" :disabled="cargando" :loading="guardando" @click="guardar" />
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { useErroresValidacion } from '@/composables/useErroresValidacion';
import documentoServices from '@/services/documento.services';
import DocumentoHojaCanvas from './DocumentoHojaCanvas.vue';

const props = defineProps({
    visible: { type: Boolean, default: false },
    cotizacion: { type: Object, default: null }
});

const emit = defineEmits(['update:visible', 'saved']);

const cargando = ref(false);
const guardando = ref(false);
const bloqueado = ref(false);
const canvasRef = ref(null);
const plantilla = ref({});
const sistema = ref({});

const form = reactive({
    fecha: new Date(),
    cite: '',
    hoja_ruta: '',
    moscas: ''
});

const { errores, reiniciar: reiniciarValidacion, manejarError } = useErroresValidacion(() => payload());
const avisar = useAvisar();

const depositos = computed(() => (Array.isArray(sistema.value.depositos) ? sistema.value.depositos : []));

const datosLectura = computed(() => [
    { etiqueta: 'Evento', valor: sistema.value.evento_nombre, ancho: true },
    { etiqueta: 'Fecha(s) del evento', valor: sistema.value.fechas_evento_texto },
    { etiqueta: 'Espacio(s)', valor: sistema.value.espacios_texto },
    { etiqueta: 'Arrendatario', valor: sistema.value.arrendatario_nombre, ancho: true },
    { etiqueta: 'CI / NIT', valor: sistema.value.arrendatario_ci },
    { etiqueta: 'Contacto', valor: [sistema.value.contacto_nombre, sistema.value.contacto_celular].filter(Boolean).join(' · ') },
    { etiqueta: 'Cotización', valor: sistema.value.codigo_cotizacion },
    { etiqueta: 'Nota de respuesta', valor: sistema.value.cite_respuesta },
    { etiqueta: 'Monto cotizado', valor: sistema.value.monto_total && `Bs ${sistema.value.monto_total}` },
    { etiqueta: 'Pagado', valor: sistema.value.monto_pagado && `Bs ${sistema.value.monto_pagado} (${sistema.value.porcentaje_pagado}%)` },
    { etiqueta: 'Garantía', valor: sistema.value.monto_garantia && `Bs ${sistema.value.monto_garantia}` },
    { etiqueta: 'Reunión operativa', valor: sistema.value.fecha_acta_texto },
    { etiqueta: 'Entrega', valor: sistema.value.entrega_texto },
    { etiqueta: 'Montaje', valor: sistema.value.montaje_texto },
    { etiqueta: 'Desmontaje', valor: sistema.value.desmontaje_texto },
    { etiqueta: 'Devolución', valor: sistema.value.devolucion_texto }
]);

const cargarFormulario = async () => {
    if (!props.cotizacion?.id) return;
    try {
        cargando.value = true;
        reiniciarValidacion();
        const { data } = await documentoServices.getFormularioInformeInicio(props.cotizacion.id);
        plantilla.value = data.plantilla || {};
        sistema.value = data.datos_sistema || {};
        bloqueado.value = !!data.bloqueado;
        const v = data.valores_defecto || {};
        form.fecha = v.fecha ? new Date(v.fecha + 'T12:00:00') : new Date();
        form.cite = v.cite ?? '';
        form.hoja_ruta = v.hoja_ruta ?? '';
        form.moscas = v.moscas ?? '';
    } catch (e) {
        avisar({ titulo: 'Error', mensaje: 'No se pudo cargar el formulario del Informe de Inicio.', severity: 'danger', icono: 'pi pi-times-circle' });
        emit('update:visible', false);
    } finally {
        cargando.value = false;
    }
};

watch(() => props.visible, (val) => val && cargarFormulario(), { immediate: true });

const formatoYMD = (d) => (d instanceof Date && !isNaN(d) ? `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}` : '');

const datosCanvas = computed(() => ({
    ...plantilla.value,
    ...sistema.value,
    ...form,
    tipo_estructura: 'informe_inicio',
    resaltar_variables: false,
    anio: form.fecha instanceof Date && !isNaN(form.fecha) ? form.fecha.getFullYear() : new Date().getFullYear(),
    cite: form.cite || '____',
    titulo: `Informe_Inicio_${props.cotizacion?.codigo || props.cotizacion?.id || 'CFCHM'}`
}));

// Lo que se envía al guardar (mismas claves que valida el backend)
const payload = () => ({ ...form, fecha: formatoYMD(form.fecha) });

const guardar = async () => {
    try {
        guardando.value = true;
        const res = await documentoServices.guardarInformeInicio(props.cotizacion.id, {
            ...payload(),
            // Contenido del canvas sin paginar: la fuente del Word
            html_canvas: canvasRef.value?.capturarHtmlWord() || ''
        });
        emit('saved', res.data);
        emit('update:visible', false);
        avisar({
            titulo: 'Documento registrado',
            mensaje: res.data?.message || 'El Informe de Inicio fue guardado con éxito.',
            detalle: 'Descárguelo en Word, hágalo firmar y suba el PDF firmado.'
        });
    } catch (e) {
        await manejarError(e, 'No se pudo guardar el Informe de Inicio.');
    } finally {
        guardando.value = false;
    }
};
</script>
