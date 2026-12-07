<template>
    <Dialog
        :visible="visible"
        @update:visible="$emit('update:visible', $event)"
        modal
        maximizable
        :style="{ width: '96vw', maxWidth: '1500px' }"
        header="Acta de Reunión Operativa"
        :pt="{
            root: { class: 'rounded-2xl overflow-hidden shadow-2xl border border-surface-200 dark:border-surface-800' },
            header: { class: 'bg-surface-50 dark:bg-surface-900 border-b border-surface-200 dark:border-surface-800 px-6 py-4' },
            content: { class: 'p-4 sm:p-5 bg-surface-0 dark:bg-surface-900 overflow-hidden' }
        }"
    >
        <div v-if="cargando" class="flex flex-col items-center justify-center py-20 gap-3">
            <i class="pi pi-spin pi-spinner text-3xl text-primary" />
            <span class="text-sm text-surface-500">Cargando la plantilla del acta y los datos del evento...</span>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- FORMULARIO -->
            <div class="lg:col-span-5 space-y-4 max-h-[76vh] overflow-y-auto pr-1">
                <!-- 1. Datos de la reunión -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0 flex items-center gap-2">
                        <i class="pi pi-calendar text-primary" />
                        <span>Datos de la Reunión</span>
                    </h4>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div class="col-span-2">
                            <label class="block text-xs font-bold text-surface-600 dark:text-surface-400 uppercase mb-1">Fecha <span class="text-red-500">*</span></label>
                            <DatePicker v-model="form.fecha" dateFormat="dd/mm/yy" fluid showIcon :invalid="!!errores.fecha" />
                            <small v-if="errores.fecha" data-error-campo="fecha" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-600 dark:text-surface-400 uppercase mb-1">Desde <span class="text-red-500">*</span></label>
                            <DatePicker :model-value="aHora(form.hora_inicio)" timeOnly hourFormat="24" fluid :invalid="!!errores.hora_inicio" @update:model-value="(v) => (form.hora_inicio = aTexto(v))" />
                            <small v-if="errores.hora_inicio" data-error-campo="hora_inicio" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.hora_inicio }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-600 dark:text-surface-400 uppercase mb-1">Hasta</label>
                            <DatePicker :model-value="aHora(form.hora_fin)" timeOnly hourFormat="24" fluid showClear :invalid="!!errores.hora_fin" @update:model-value="(v) => (form.hora_fin = aTexto(v))" />
                            <small v-if="errores.hora_fin" data-error-campo="hora_fin" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.hora_fin }}</small>
                        </div>
                        <div class="col-span-2 sm:col-span-4">
                            <label class="block text-xs font-bold text-surface-600 dark:text-surface-400 uppercase mb-1">Lugar <span class="text-red-500">*</span></label>
                            <InputText v-model.trim="form.lugar" fluid :invalid="!!errores.lugar" />
                            <small v-if="errores.lugar" data-error-campo="lugar" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.lugar }}</small>
                        </div>
                    </div>
                </div>

                <!-- 2. Información general: viene de la cotización (solo lectura) -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0 flex items-center gap-2">
                        <i class="pi pi-info-circle text-primary" />
                        <span>{{ plantilla.titulo_info_general }}</span>
                    </h4>
                    <div class="grid grid-cols-1 gap-1 text-sm text-surface-700 dark:text-surface-300">
                        <div v-for="fila in plantilla.filas_info_general || []" :key="fila.codigo">
                            <span class="text-xs font-bold text-surface-600 dark:text-surface-400">{{ fila.etiqueta }}:</span>
                            {{ infoGeneral[fila.codigo] || '—' }}
                        </div>
                    </div>
                </div>

                <!-- 3. Cumplimiento de condiciones (actividades fijas de la plantilla) -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-2.5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0 flex items-center gap-2">
                        <i class="pi pi-clock text-primary" />
                        <span>{{ plantilla.titulo_condiciones }}</span>
                    </h4>
                    <div
                        v-for="(cond, idx) in form.condiciones"
                        :key="cond.codigo || idx"
                        class="p-2.5 rounded-lg bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-2"
                    >
                        <div class="text-sm font-semibold text-surface-800 dark:text-surface-100">{{ cond.actividad_nombre }}</div>
                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <!-- Un día o un rango (p. ej. el desarrollo de un evento de varios días) -->
                                <DatePicker
                                    :model-value="aRango(cond)"
                                    selectionMode="range"
                                    :manualInput="false"
                                    dateFormat="dd/mm/yy"
                                    fluid
                                    showClear
                                    placeholder="Fecha"
                                    :invalid="!!(errores[`condiciones.${idx}.fecha_desde`] || errores[`condiciones.${idx}.fecha_hasta`])"
                                    @update:model-value="(v) => deRango(cond, v)"
                                />
                                <small v-if="errores[`condiciones.${idx}.fecha_desde`] || errores[`condiciones.${idx}.fecha_hasta`]" :data-error-campo="`condiciones.${idx}.fecha_hasta`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`condiciones.${idx}.fecha_desde`] || errores[`condiciones.${idx}.fecha_hasta`] }}</small>
                            </div>
                            <div>
                                <DatePicker :model-value="aHora(cond.hora_inicio)" timeOnly hourFormat="24" fluid showClear placeholder="Inicio" :invalid="!!errores[`condiciones.${idx}.hora_inicio`]" @update:model-value="(v) => (cond.hora_inicio = aTexto(v))" />
                                <small v-if="errores[`condiciones.${idx}.hora_inicio`]" :data-error-campo="`condiciones.${idx}.hora_inicio`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`condiciones.${idx}.hora_inicio`] }}</small>
                            </div>
                            <div>
                                <DatePicker :model-value="aHora(cond.hora_conclusion)" timeOnly hourFormat="24" fluid showClear placeholder="Conclusión" :invalid="!!errores[`condiciones.${idx}.hora_conclusion`]" @update:model-value="(v) => (cond.hora_conclusion = aTexto(v))" />
                                <small v-if="errores[`condiciones.${idx}.hora_conclusion`]" :data-error-campo="`condiciones.${idx}.hora_conclusion`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`condiciones.${idx}.hora_conclusion`] }}</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Acuerdos y observaciones -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0 flex items-center gap-2">
                        <i class="pi pi-file-edit text-primary" />
                        <span>Acuerdos y Observaciones</span>
                    </h4>
                    <Textarea v-model.trim="form.acuerdos_observaciones" rows="4" autoResize fluid class="text-sm" placeholder="Acuerdos técnicos, logísticos o compromisos adicionales" />
                </div>

                <!-- 5. Asistentes (títulos de cada grupo desde la plantilla): el primero lo resuelve el backend, solo lectura -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-3">
                    <template v-for="grupo in GRUPOS_ASISTENTES" :key="grupo.clave">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0" :class="{ 'pt-2 border-t border-surface-200 dark:border-surface-700': grupo.clave === 'asistentes_cfcm' }">
                            {{ plantilla[grupo.titulo] }}
                        </h4>
                        <small v-if="errores[grupo.clave]" :data-error-campo="grupo.clave" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[grupo.clave] }}</small>
                        <!-- Firmantes: el precargado y los elegidos, como texto (sus datos vienen de la base) -->
                        <div
                            v-for="(asist, idx) in [firmantes[grupo.tipo]?.precargado, ...form[grupo.clave]].filter(Boolean)"
                            :key="`${grupo.clave}-${asist.id}`"
                            class="grid grid-cols-12 gap-1.5 items-center px-2.5 py-2 rounded-lg bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 text-sm text-surface-700 dark:text-surface-200"
                        >
                            <span class="col-span-4 font-semibold">{{ asist.nombre }}</span>
                            <span class="col-span-5">{{ asist.cargo_entidad || '—' }}</span>
                            <span class="col-span-2">{{ asist.telefono || '—' }}</span>
                            <Button
                                v-if="!(firmantes[grupo.tipo]?.precargado && idx === 0)"
                                icon="pi pi-times"
                                text
                                severity="danger"
                                size="small"
                                class="col-span-1 !p-1"
                                v-tooltip.left="'Quitar firmante'"
                                @click="quitarFirmante(grupo, asist.id)"
                            />
                        </div>
                        <template v-for="(asist, idx) in form[grupo.clave]" :key="`err-${grupo.clave}-${idx}`">
                            <small v-if="errores[`${grupo.clave}.${idx}.id`]" :data-error-campo="`${grupo.clave}.${idx}.id`" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ asist.nombre }}: {{ errores[`${grupo.clave}.${idx}.id`] }}</small>
                        </template>
                        <!-- Agregar: combo con búsqueda (contactos de la institución / personal activo) -->
                        <Select
                            :model-value="null"
                            :options="disponibles(grupo)"
                            optionLabel="nombre"
                            filter
                            :filterFields="['nombre', 'cargo_entidad']"
                            resetFilterOnHide
                            fluid
                            class="text-sm"
                            :placeholder="grupo.placeholder"
                            :emptyMessage="grupo.sinOpciones"
                            emptyFilterMessage="Sin coincidencias"
                            @update:model-value="(p) => p && form[grupo.clave].push({ ...p })"
                        >
                            <template #option="{ option }">
                                <div class="flex flex-col">
                                    <span class="text-sm font-semibold">{{ option.nombre }}</span>
                                    <span v-if="option.cargo_entidad || option.telefono" class="text-xs text-surface-500">{{ [option.cargo_entidad, option.telefono].filter(Boolean).join(' · ') }}</span>
                                </div>
                            </template>
                        </Select>
                    </template>
                </div>
            </div>

            <!-- VISTA PREVIA EN VIVO (la misma que se imprime) -->
            <div class="lg:col-span-7 max-h-[76vh] overflow-y-auto p-2 sm:p-4 rounded-2xl bg-surface-100/80 dark:bg-surface-950/80 border border-surface-200 dark:border-surface-800 shadow-inner flex flex-col">
                <DocumentoHojaCanvas ref="canvasRef" :datos="datosCanvas" />
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 w-full pt-3 border-t border-surface-200 dark:border-surface-700">
                <Button label="Cerrar" icon="pi pi-times" text severity="secondary" :disabled="guardando" @click="$emit('update:visible', false)" />
                <Button label="Guardar Acta" icon="pi pi-check" severity="primary" :disabled="cargando" :loading="guardando" @click="guardar" />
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

// Acta de Reunión Operativa: consume su plantilla (temas, actividades y textos fijos) y la registra como
// documento de la cotización. La información general y las precargas llegan del backend.
const props = defineProps({
    visible: { type: Boolean, default: false },
    cotizacion: { type: Object, default: null },
});

const emit = defineEmits(['update:visible', 'saved']);

// Grupos de firma: clave del payload, tipo del precargado (ActaAsistente) y clave de su título en la plantilla
const GRUPOS_ASISTENTES = [
    {
        clave: 'asistentes_organizador',
        tipo: 'ORGANIZADOR',
        titulo: 'titulo_firmas_organizador',
        placeholder: 'Agregar contacto de la institución...',
        sinOpciones: 'La institución no tiene otros contactos registrados'
    },
    { clave: 'asistentes_cfcm', tipo: 'CFCM', titulo: 'titulo_firmas_cfcm', placeholder: 'Agregar personal del Campo Ferial...', sinOpciones: 'No hay más personal activo' },
];

const cargando = ref(false);
const guardando = ref(false);
const canvasRef = ref(null);
const plantilla = ref({});
const infoGeneral = ref({});
// Por grupo: firmante precargado (contacto del cliente / autor del acta) y personas que se pueden agregar
const firmantes = ref({});

const form = reactive({
    fecha: null,
    hora_inicio: '',
    hora_fin: '',
    lugar: '',
    acuerdos_observaciones: '',
    condiciones: [],
    asistentes_organizador: [],
    asistentes_cfcm: [],
});

// Personas del combo que aún no firman en el grupo
const disponibles = (grupo) => {
    const elegidos = new Set(form[grupo.clave].map((a) => a.id));
    return (firmantes.value[grupo.tipo]?.opciones || []).filter((o) => !elegidos.has(o.id));
};
const quitarFirmante = (grupo, id) => {
    form[grupo.clave] = form[grupo.clave].filter((a) => a.id !== id);
};

// Fecha de cada condición: 'YYYY-MM-DD' desde/hasta (lo que valida el backend); el selector de rango trabaja con Date
const aFecha = (ymd) => (ymd ? new Date(`${ymd}T12:00:00`) : null);
const aRango = (cond) => (cond.fecha_desde ? [aFecha(cond.fecha_desde), aFecha(cond.fecha_hasta)] : null);
const deRango = (cond, valor) => {
    const [desde, hasta] = Array.isArray(valor) ? valor : [];
    cond.fecha_desde = fechaYMD(desde) || null;
    cond.fecha_hasta = hasta && fechaYMD(hasta) !== cond.fecha_desde ? fechaYMD(hasta) : null;
};
const fechaTexto = (ymd) => (ymd ? ymd.split('-').reverse().join('/') : '');

// Horas: el formulario guarda 'HH:MM' (lo que valida el backend); el selector trabaja con Date
const aHora = (texto) => {
    if (!texto) return null;
    const [h, m] = texto.split(':').map(Number);
    const d = new Date();
    d.setHours(h, m, 0, 0);
    return d;
};
const aTexto = (d) => (d instanceof Date && !isNaN(d) ? `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}` : '');
const fechaYMD = (d) => (d instanceof Date && !isNaN(d) ? `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}` : '');

// Lo que se envía al guardar (mismas claves que valida el backend)
const payloadActa = () => ({
    fecha: fechaYMD(form.fecha),
    hora_inicio: form.hora_inicio,
    hora_fin: form.hora_fin,
    lugar: form.lugar,
    acuerdos_observaciones: form.acuerdos_observaciones,
    condiciones: form.condiciones,
    // Solo el id de cada persona elegida: nombre, cargo y teléfono los toma el backend
    asistentes_organizador: form.asistentes_organizador.map(({ id }) => ({ id })),
    asistentes_cfcm: form.asistentes_cfcm.map(({ id }) => ({ id })),
});

const { errores, reiniciar: reiniciarValidacion, manejarError } = useErroresValidacion(payloadActa);
const avisar = useAvisar();

const cargarDatos = async () => {
    if (!props.cotizacion?.id) return;
    try {
        cargando.value = true;
        reiniciarValidacion();
        const { data } = await documentoServices.getFormularioActa(props.cotizacion.id);
        firmantes.value = data.firmantes || {};
        plantilla.value = data.plantilla || {};
        infoGeneral.value = data.info_general || {};

        const v = data.valores_defecto || {};
        form.fecha = v.fecha ? new Date(`${v.fecha}T12:00:00`) : null;
        form.hora_inicio = v.hora_inicio || '';
        form.hora_fin = v.hora_fin || '';
        form.lugar = v.lugar || '';
        form.acuerdos_observaciones = v.acuerdos_observaciones || '';
        form.condiciones = (v.condiciones || []).map((c) => ({ ...c }));
        // Solo los firmantes agregados (el precargado lo vuelve a resolver el backend)
        GRUPOS_ASISTENTES.forEach(({ clave }) => {
            form[clave] = (v[clave] || []).map((a) => ({ ...a }));
        });
    } catch (e) {
        avisar({ titulo: 'Error', mensaje: e.response?.data?.message || 'No se pudieron cargar los datos del acta.', severity: 'danger', icono: 'pi pi-times-circle' });
        emit('update:visible', false);
    } finally {
        cargando.value = false;
    }
};

watch(() => props.visible, (val) => {
    if (val) cargarDatos();
});

const datosCanvas = computed(() => {
    const f = form.fecha instanceof Date && !isNaN(form.fecha) ? form.fecha : null;
    return {
        // Textos, márgenes, logos y estructura fija vienen de la plantilla
        ...plantilla.value,
        tipo_estructura: 'acta_reunion_operativa',
        fecha_dia: f ? String(f.getDate()).padStart(2, '0') : '',
        fecha_mes: f ? String(f.getMonth() + 1).padStart(2, '0') : '',
        fecha_anio: f ? String(f.getFullYear()) : '',
        hora_inicio: form.hora_inicio,
        hora_fin: form.hora_fin,
        lugar: form.lugar,
        info_general: infoGeneral.value,
        condiciones: form.condiciones.map((c) => ({
            ...c,
            fecha: c.fecha_hasta ? `${fechaTexto(c.fecha_desde)} al ${fechaTexto(c.fecha_hasta)}` : fechaTexto(c.fecha_desde)
        })),
        acuerdos_observaciones: form.acuerdos_observaciones,
        // Una fila por asistente: el precargado primero y luego los agregados
        ...Object.fromEntries(GRUPOS_ASISTENTES.map(({ clave, tipo }) => [clave, [firmantes.value[tipo]?.precargado, ...form[clave]].filter(Boolean)])),
        titulo: `Acta_Reunion_Operativa_${props.cotizacion?.codigo || props.cotizacion?.id || ''}`,
    };
});

const guardar = async () => {
    try {
        guardando.value = true;
        const res = await documentoServices.guardarActa(props.cotizacion.id, {
            ...payloadActa(),
            html_canvas: canvasRef.value?.capturarHtml?.() || '',
        });
        emit('saved', res.data);
        emit('update:visible', false);
        avisar({
            titulo: 'Acta registrada',
            mensaje: res.data?.message || 'El Acta de Reunión Operativa fue guardada.',
            detalle: 'Imprímala, hágala firmar y suba el PDF firmado desde su tarjeta.',
        });
    } catch (e) {
        await manejarError(e, 'No se pudo guardar el acta.');
    } finally {
        guardando.value = false;
    }
};
</script>
