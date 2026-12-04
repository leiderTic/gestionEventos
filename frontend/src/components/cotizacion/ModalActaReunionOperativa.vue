<template>
    <Dialog
        :visible="visible"
        @update:visible="$emit('update:visible', $event)"
        modal
        maximizable
        :style="{ width: '96vw', maxWidth: '1500px' }"
        header="Acta de Reunión Operativa (Plantilla Oficial)"
        :pt="{
            root: { class: 'rounded-2xl overflow-hidden shadow-2xl border border-surface-200 dark:border-surface-800' },
            header: { class: 'bg-surface-50 dark:bg-surface-900 border-b border-surface-200 dark:border-surface-800 px-6 py-4' },
            content: { class: 'p-4 sm:p-5 bg-surface-0 dark:bg-surface-900 overflow-hidden' }
        }"
    >
        <div v-if="cargando" class="flex flex-col items-center justify-center py-20 gap-3">
            <i class="pi pi-spin pi-spinner text-3xl text-primary" />
            <span class="text-sm text-surface-500">Cargando catálogo de agenda y datos del evento...</span>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- COLUMNA IZQUIERDA: FORMULARIO ESTRUCTURADO -->
            <div class="lg:col-span-5 space-y-4 max-h-[76vh] overflow-y-auto pr-1">
                <Message v-if="bloqueado" severity="info" :closable="false" class="text-xs">
                    Esta acta ya cuenta con su PDF firmado y está bloqueada para edición.
                </Message>

                <!-- 1. Datos de la Sesión -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0 flex items-center gap-2">
                        <i class="pi pi-calendar text-primary" />
                        <span>Datos de la Reunión</span>
                    </h4>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div class="col-span-2">
                            <label class="block text-[10px] font-bold text-surface-500 uppercase mb-1">Fecha <span class="text-red-500">*</span></label>
                            <DatePicker v-model="form.fecha" dateFormat="dd/mm/yy" fluid showIcon :disabled="bloqueado" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-surface-500 uppercase mb-1">Desde <span class="text-red-500">*</span></label>
                            <InputMask v-model="form.hora_inicio" mask="99:99" placeholder="10:00" fluid :disabled="bloqueado" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-surface-500 uppercase mb-1">Hasta</label>
                            <InputMask v-model="form.hora_fin" mask="99:99" placeholder="11:30" fluid :disabled="bloqueado" />
                        </div>
                        <div class="col-span-2 sm:col-span-4">
                            <label class="block text-[10px] font-bold text-surface-500 uppercase mb-1">Lugar <span class="text-red-500">*</span></label>
                            <InputText v-model.trim="form.lugar" fluid :disabled="bloqueado" />
                        </div>
                    </div>
                </div>

                <!-- 2. Información General (Prellenada) -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0 flex items-center gap-2">
                        <i class="pi pi-info-circle text-sky-600" />
                        <span>I. Información General (Automático)</span>
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-xs text-surface-600 dark:text-surface-300">
                        <div><b>Evento:</b> {{ infoGeneral.nombre_evento }}</div>
                        <div><b>Tipo:</b> {{ infoGeneral.tipo_evento }}</div>
                        <div><b>Fecha:</b> {{ infoGeneral.fecha_evento }}</div>
                        <div><b>Lugar:</b> {{ infoGeneral.lugar_evento }}</div>
                        <div class="sm:col-span-2"><b>Organizador:</b> {{ infoGeneral.organizador }}</div>
                        <div class="sm:col-span-2"><b>Contacto:</b> {{ infoGeneral.contacto_evento }}</div>
                    </div>
                </div>

                <!-- 3. Puntos de Agenda con Detalle Editable (Puntos 2, 9 u otros) -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-2.5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0 flex items-center gap-2">
                        <i class="pi pi-list text-indigo-600" />
                        <span>II. Temas / Puntos Específicos</span>
                    </h4>
                    <div class="space-y-2">
                        <div
                            v-for="(item, idx) in form.agenda_detalles"
                            :key="idx"
                            class="p-2.5 rounded-lg bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-1.5"
                        >
                            <div class="text-[11px] font-semibold text-surface-700 dark:text-surface-200 leading-snug">
                                <span class="text-primary font-bold">{{ idx + 1 }}.</span> {{ item.detalle_texto }}
                            </div>
                            <InputText
                                v-model.trim="item.detalle_adicional"
                                fluid
                                class="text-xs"
                                :disabled="bloqueado"
                                :placeholder="idx === 8 ? 'Describir puntos eléctricos requeridos...' : 'Nota o acuerdo específico para este punto (opcional)'"
                            />
                        </div>
                    </div>
                </div>

                <!-- 4. Cumplimiento de Condiciones (Tabla dinámica) -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0 flex items-center gap-2">
                            <i class="pi pi-clock text-emerald-600" />
                            <span>III. Cumplimiento de Condiciones</span>
                        </h4>
                        <Button
                            v-if="!bloqueado"
                            label="Agregar fila"
                            icon="pi pi-plus"
                            size="small"
                            text
                            class="!text-xs !py-1"
                            @click="agregarCondicion"
                        />
                    </div>
                    <div
                        v-for="(cond, idx) in form.condiciones"
                        :key="idx"
                        class="p-2.5 rounded-lg bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-2"
                    >
                        <div class="flex items-center gap-2">
                            <InputText v-model.trim="cond.actividad_nombre" fluid class="text-xs font-semibold" :disabled="bloqueado" placeholder="Actividad" />
                            <Button
                                v-if="!bloqueado && form.condiciones.length > 1"
                                icon="pi pi-trash"
                                text
                                severity="danger"
                                size="small"
                                @click="form.condiciones.splice(idx, 1)"
                            />
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <InputText v-model.trim="cond.fecha" fluid class="text-xs" :disabled="bloqueado" placeholder="Fecha (ej. 25/11/26)" />
                            <InputText v-model.trim="cond.hora_inicio" fluid class="text-xs" :disabled="bloqueado" placeholder="Inicio (ej. 08:00)" />
                            <InputText v-model.trim="cond.hora_conclusion" fluid class="text-xs" :disabled="bloqueado" placeholder="Fin (ej. 18:00)" />
                        </div>
                    </div>
                </div>

                <!-- 5. Acuerdos y Observaciones Generales -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0 flex items-center gap-2">
                        <i class="pi pi-file-edit text-amber-600" />
                        <span>Acuerdos y Observaciones Adicionales</span>
                    </h4>
                    <Textarea
                        v-model.trim="form.acuerdos_observaciones"
                        rows="4"
                        autoResize
                        fluid
                        class="text-xs"
                        :disabled="bloqueado"
                        placeholder="Redacte aquí los acuerdos técnicos, logísticos, restricciones o compromisos adicionales..."
                    />
                </div>

                <!-- 6. Asistentes / Firmantes Dinámicos -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0">
                            Asistentes — Organizador
                        </h4>
                        <Button v-if="!bloqueado" label="Agregar" icon="pi pi-plus" size="small" text class="!text-xs !py-1" @click="agregarAsistente('organizador')" />
                    </div>
                    <div v-for="(asist, idx) in form.asistentes_organizador" :key="'org-'+idx" class="grid grid-cols-12 gap-1.5 items-center">
                        <InputText v-model.trim="asist.nombre" class="col-span-4 text-xs" placeholder="Nombre" :disabled="bloqueado" />
                        <InputText v-model.trim="asist.cargo_entidad" class="col-span-4 text-xs" placeholder="Cargo - Entidad" :disabled="bloqueado" />
                        <InputText v-model.trim="asist.telefono" class="col-span-3 text-xs" placeholder="Teléfono" :disabled="bloqueado" />
                        <Button v-if="!bloqueado && form.asistentes_organizador.length > 1" icon="pi pi-times" text severity="danger" size="small" class="col-span-1" @click="form.asistentes_organizador.splice(idx, 1)" />
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-surface-200 dark:border-surface-700">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-200 m-0">
                            Asistentes — Personal CFCM
                        </h4>
                        <Button v-if="!bloqueado" label="Agregar" icon="pi pi-plus" size="small" text class="!text-xs !py-1" @click="agregarAsistente('cfcm')" />
                    </div>
                    <div v-for="(asist, idx) in form.asistentes_cfcm" :key="'cfcm-'+idx" class="grid grid-cols-12 gap-1.5 items-center">
                        <InputText v-model.trim="asist.nombre" class="col-span-4 text-xs" placeholder="Nombre" :disabled="bloqueado" />
                        <InputText v-model.trim="asist.cargo_entidad" class="col-span-4 text-xs" placeholder="Cargo - Entidad" :disabled="bloqueado" />
                        <InputText v-model.trim="asist.telefono" class="col-span-3 text-xs" placeholder="Teléfono" :disabled="bloqueado" />
                        <Button v-if="!bloqueado && form.asistentes_cfcm.length > 1" icon="pi pi-times" text severity="danger" size="small" class="col-span-1" @click="form.asistentes_cfcm.splice(idx, 1)" />
                    </div>
                </div>
            </div>

            <!-- COLUMNA DERECHA: PREVISUALIZACIÓN EN VIVO MULTI-HOJA -->
            <div class="lg:col-span-7 max-h-[76vh] overflow-y-auto p-2 sm:p-4 rounded-2xl bg-surface-100/80 dark:bg-surface-950/80 border border-surface-200 dark:border-surface-800 shadow-inner flex flex-col">
                <DocumentoHojaCanvas
                    ref="canvasRef"
                    :loading="false"
                    tipo-documento="acta-reunion-operativa"
                    :datos="datosCanvas"
                />
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 w-full pt-3 border-t border-surface-200 dark:border-surface-700">
                <Button label="Cerrar" icon="pi pi-times" text severity="secondary" :disabled="guardando" @click="$emit('update:visible', false)" />
                <Button label="Descargar PDF" icon="pi pi-download" severity="secondary" outlined :disabled="cargando" :loading="descargando" @click="descargarPdf" />
                <Button v-if="!bloqueado" label="Guardar Acta" icon="pi pi-check" severity="primary" :disabled="cargando" :loading="guardando" @click="guardar" />
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import reunionServices from '@/services/reunion.services';
import plantillaDocumentoServices from '@/services/plantillaDocumento.services';
import DocumentoHojaCanvas from './DocumentoHojaCanvas.vue';

const props = defineProps({
    visible: { type: Boolean, default: false },
    reunion: { type: Object, default: null },
});

const emit = defineEmits(['update:visible', 'saved']);
const toast = useToast();

const cargando = ref(false);
const guardando = ref(false);
const descargando = ref(false);
const bloqueado = ref(false);
const canvasRef = ref(null);

const plantilla = ref({});
const infoGeneral = reactive({
    nombre_evento: '',
    tipo_evento: '',
    fecha_evento: '',
    lugar_evento: '',
    organizador: '',
    contacto_evento: '',
});

const form = reactive({
    fecha: new Date(),
    hora_inicio: '10:00',
    hora_fin: '',
    lugar: 'CFCM',
    acuerdos_observaciones: '',
    agenda_detalles: [],
    condiciones: [],
    asistentes_organizador: [],
    asistentes_cfcm: [],
});

const cargarDatos = async () => {
    if (!props.reunion?.id) return;
    try {
        cargando.value = true;
        const res = await reunionServices.obtenerActaDatos(props.reunion.id);
        const data = res.data;

        plantilla.value = data.plantilla || {};
        Object.assign(infoGeneral, data.info_general || {});

        const fechaStr = data.reunion?.fecha ? String(data.reunion.fecha).split('T')[0] : '';
        form.fecha = fechaStr ? new Date(fechaStr + 'T12:00:00') : new Date();
        form.hora_inicio = data.acta?.hora_inicio || data.reunion?.hora || '10:00';
        form.hora_fin = data.acta?.hora_fin || '';
        form.lugar = data.acta?.lugar || 'CFCM';
        form.acuerdos_observaciones = data.acta?.acuerdos_observaciones || '';
        bloqueado.value = Boolean(data.acta?.bloqueado);

        form.agenda_detalles = (data.agenda_detalles || []).map(d => ({ ...d }));
        form.condiciones = (data.condiciones || []).map(c => ({ ...c }));
        form.asistentes_organizador = (data.asistentes_organizador || []).length
            ? data.asistentes_organizador.map(a => ({ ...a }))
            : [{ nombre: '', cargo_entidad: '', telefono: '' }];
        form.asistentes_cfcm = (data.asistentes_cfcm || []).length
            ? data.asistentes_cfcm.map(a => ({ ...a }))
            : [{ nombre: '', cargo_entidad: '', telefono: '' }];
    } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los datos del acta.', life: 4000 });
    } finally {
        cargando.value = false;
    }
};

watch(() => props.visible, (val) => {
    if (val) cargarDatos();
});

const agregarCondicion = () => {
    form.condiciones.push({
        actividad_tipo_id: null,
        actividad_nombre: '',
        fecha: '',
        hora_inicio: '',
        hora_conclusion: '',
    });
};

const agregarAsistente = (grupo) => {
    const target = grupo === 'organizador' ? form.asistentes_organizador : form.asistentes_cfcm;
    target.push({ nombre: '', cargo_entidad: '', telefono: '' });
};

const completarFilasMinimas = (lista, min = 4) => {
    const arr = Array.isArray(lista) ? [...lista] : [];
    while (arr.length < min) {
        arr.push({ nombre: '', cargo_entidad: '', telefono: '' });
    }
    return arr;
};

const datosCanvas = computed(() => {
    const f = form.fecha instanceof Date && !isNaN(form.fecha.getTime()) ? form.fecha : new Date();
    return {
        ...plantilla.value,
        tipo_estructura: 'acta_reunion_operativa',
        doble_logo: true,
        logo_url: plantilla.value.logo_url || '/image/plantilla/logo-ucpp-oficial.png',
        logo_secundario_url: plantilla.value.logo_secundario_url || '/image/plantilla/logo-cfchm-oficial.jpg',
        mostrar_fondo_agua: false,
        mostrar_pie_pagina: false,
        fecha_dia: String(f.getDate()).padStart(2, '0'),
        fecha_mes: String(f.getMonth() + 1).padStart(2, '0'),
        fecha_anio: String(f.getFullYear()),
        hora_inicio: form.hora_inicio,
        hora_fin: form.hora_fin,
        lugar: form.lugar || 'CFCM',
        info_general: { ...infoGeneral },
        agenda_detalles: form.agenda_detalles,
        condiciones: form.condiciones,
        acuerdos_observaciones: form.acuerdos_observaciones,
        asistentes_organizador_render: completarFilasMinimas(form.asistentes_organizador, 4),
        asistentes_cfcm_render: completarFilasMinimas(form.asistentes_cfcm, 4),
        titulo: `Acta_Reunion_Operativa_${props.reunion?.id || 'CFCM'}`,
    };
});

const formatDateYMD = (d) => {
    if (!d) return '';
    if (typeof d === 'string') return d.split('T')[0];
    if (d instanceof Date && !isNaN(d.getTime())) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }
    return '';
};

const descargarPdf = async () => {
    const html = canvasRef.value?.capturarHtml?.();
    if (!html) return;
    try {
        descargando.value = true;
        const titulo = `Acta_Reunion_Operativa_${props.reunion?.id || 'CFCM'}`;
        const res = await plantillaDocumentoServices.htmlAPdf({ html, titulo });
        const blob = new Blob([res.data], { type: 'application/pdf' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${titulo}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => window.URL.revokeObjectURL(url), 1000);
    } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo descargar el PDF del acta.', life: 4000 });
    } finally {
        descargando.value = false;
    }
};

const guardar = async () => {
    if (!form.hora_inicio || !form.lugar) {
        toast.add({ severity: 'warn', summary: 'Campos requeridos', detail: 'Complete la hora de inicio y el lugar de la reunión.', life: 4000 });
        return;
    }
    try {
        guardando.value = true;
        const res = await reunionServices.guardarActaEstructurada(props.reunion.id, {
            fecha: formatDateYMD(form.fecha),
            hora_inicio: form.hora_inicio,
            hora_fin: form.hora_fin,
            lugar: form.lugar,
            acuerdos_observaciones: form.acuerdos_observaciones,
            agenda_detalles: form.agenda_detalles,
            condiciones: form.condiciones,
            asistentes_organizador: form.asistentes_organizador,
            asistentes_cfcm: form.asistentes_cfcm,
        });
        toast.add({ severity: 'success', summary: 'Acta Guardada', detail: res.data?.message || 'Acta de Reunión Operativa guardada.', life: 4000 });
        emit('saved', res.data);
    } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: e.response?.data?.message || 'No se pudo guardar el acta.', life: 5000 });
    } finally {
        guardando.value = false;
    }
};
</script>
