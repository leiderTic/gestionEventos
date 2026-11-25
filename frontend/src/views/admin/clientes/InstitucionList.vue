<script setup>
import { ref, onMounted, computed } from 'vue';
import clienteServices from '@/services/cliente.services';
import ModalInstitucionForm from '@/components/clientes/ModalInstitucionForm.vue';
import ModalContactoForm from '@/components/clientes/ModalContactoForm.vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

const toast = useToast();
const confirm = useConfirm();

const loading = ref(false);
const instituciones = ref([]);
const expandedRows = ref({});
const filtroTexto = ref('');

const modalInstitucionVisible = ref(false);
const institucionSeleccionada = ref(null);

const modalContactoVisible = ref(false);
const contactoSeleccionado = ref(null);
const institucionPreseleccionadaId = ref(null);

// Estado de Desvinculación de Responsable
const modalDesvincularVisible = ref(false);
const contactoParaDesvincular = ref(null);
const institucionParaDesvincular = ref(null);
const cotizacionesEnTramite = ref([]);
const loadingTramite = ref(false);
const accionCotizaciones = ref('reasignar'); // 'reasignar' | 'mantener'
const nuevoResponsableId = ref(null);
const guardandoDesvinculacion = ref(false);

const otrosContactosDisponibles = computed(() => {
    if (!institucionParaDesvincular.value?.contactos || !contactoParaDesvincular.value) return [];
    return institucionParaDesvincular.value.contactos.filter(c => c.id !== contactoParaDesvincular.value.id);
});

onMounted(() => {
    cargarDatos();
});

async function cargarDatos() {
    loading.value = true;
    try {
        const res = await clienteServices.listarInstituciones();
        instituciones.value = res.data || [];
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudieron cargar las instituciones.',
            life: 3500
        });
    } finally {
        loading.value = false;
    }
}

// Estadísticas Bento
const totalInstituciones = computed(() => instituciones.value.length);
const totalResponsables = computed(() =>
    instituciones.value.reduce((acc, i) => acc + (Number(i.contactos_count) || (i.contactos?.length || 0)), 0)
);
const totalCotizaciones = computed(() =>
    instituciones.value.reduce((acc, i) => acc + (Number(i.cotizaciones_count) || 0), 0)
);

// Filtro reactivo
const institucionesFiltradas = computed(() => {
    const q = filtroTexto.value.trim().toLowerCase();
    if (!q) return instituciones.value;
    return instituciones.value.filter(i =>
        i.nombre?.toLowerCase().includes(q) ||
        i.ci_nit?.toLowerCase().includes(q) ||
        i.correo?.toLowerCase().includes(q) ||
        i.telefono?.toLowerCase().includes(q) ||
        i.direccion?.toLowerCase().includes(q) ||
        i.naturaleza_juridica?.toLowerCase().includes(q)
    );
});

// Modal Institución
function abrirCrearInstitucion() {
    institucionSeleccionada.value = null;
    modalInstitucionVisible.value = true;
}

function abrirEditarInstitucion(inst) {
    institucionSeleccionada.value = inst;
    modalInstitucionVisible.value = true;
}

function confirmarEliminarInstitucion(inst) {
    const cantContactos = inst.contactos_count || inst.contactos?.length || 0;
    const advertencia = cantContactos > 0
        ? ` Esta entidad tiene ${cantContactos} responsable(s) asociado(s) que quedarán desvinculados.`
        : '';

    confirm.require({
        message: `¿Está seguro de eliminar la institución "${inst.nombre}"?${advertencia}`,
        header: 'Confirmar Eliminación',
        icon: 'pi pi-exclamation-triangle',
        rejectProps: { label: 'Cancelar', severity: 'secondary', outlined: true },
        acceptProps: { label: 'Eliminar Institución', severity: 'danger' },
        accept: async () => {
            try {
                await clienteServices.eliminar(inst.id);
                toast.add({
                    severity: 'success',
                    summary: 'Institución Eliminada',
                    detail: `La institución "${inst.nombre}" fue eliminada.`,
                    life: 3500
                });
                cargarDatos();
            } catch (e) {
                toast.add({
                    severity: 'error',
                    summary: 'Error al eliminar',
                    detail: e.response?.data?.message || 'No se pudo eliminar la institución.',
                    life: 4500
                });
            }
        }
    });
}

// Modal Contacto para Institución
function abrirCrearResponsable(instId = null) {
    contactoSeleccionado.value = null;
    institucionPreseleccionadaId.value = instId;
    modalContactoVisible.value = true;
}

function abrirEditarResponsable(c, instId) {
    contactoSeleccionado.value = c;
    institucionPreseleccionadaId.value = instId || c.cliente_id;
    modalContactoVisible.value = true;
}

async function iniciarDesvinculacion(c, inst) {
    contactoParaDesvincular.value = c;
    institucionParaDesvincular.value = inst;
    loadingTramite.value = true;
    cotizacionesEnTramite.value = [];
    nuevoResponsableId.value = null;

    try {
        const res = await clienteServices.obtenerCotizacionesTramite(c.id);
        const data = res.data || { total: 0, cotizaciones: [] };
        cotizacionesEnTramite.value = data.cotizaciones || [];

        const otros = (inst.contactos || []).filter(item => item.id !== c.id);
        if (otros.length > 0) {
            nuevoResponsableId.value = otros[0].id;
            accionCotizaciones.value = 'reasignar';
        } else {
            accionCotizaciones.value = 'mantener';
        }

        if (cotizacionesEnTramite.value.length === 0) {
            confirm.require({
                message: `¿Está seguro de desvincular al responsable "${c.nombre}" de la institución "${inst.nombre}"? La persona seguirá registrada en el sistema pero ya no figurará como contacto de esta empresa.`,
                header: 'Confirmar Desvinculación',
                icon: 'pi pi-user-minus',
                rejectProps: { label: 'Cancelar', severity: 'secondary', outlined: true },
                acceptProps: { label: 'Desvincular', severity: 'warn' },
                accept: () => ejecutarDesvinculacion(c.id, null)
            });
        } else {
            modalDesvincularVisible.value = true;
        }
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error al verificar cotizaciones',
            detail: e.response?.data?.message || 'No se pudo consultar el estado de las cotizaciones.',
            life: 3500
        });
    } finally {
        loadingTramite.value = false;
    }
}

async function ejecutarDesvinculacion(clienteId, reasignarAId = null) {
    guardandoDesvinculacion.value = true;
    try {
        const payload = reasignarAId ? { reasignar_a_cliente_id: reasignarAId } : {};
        const res = await clienteServices.desvincular(clienteId, payload);
        toast.add({
            severity: 'success',
            summary: 'Contacto Desvinculado',
            detail: res.data?.message || 'El contacto ha sido desvinculado exitosamente.',
            life: 4000
        });
        modalDesvincularVisible.value = false;
        await cargarDatos();
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error al desvincular',
            detail: e.response?.data?.message || 'No se pudo desvincular el contacto.',
            life: 4500
        });
    } finally {
        guardandoDesvinculacion.value = false;
    }
}

function toggleExpansion(inst) {
    if (expandedRows.value[inst.id]) {
        delete expandedRows.value[inst.id];
    } else {
        expandedRows.value = { ...expandedRows.value, [inst.id]: true };
    }
}
</script>

<template>
    <div class="card p-0 overflow-hidden shadow-sm border border-surface-200 dark:border-surface-700 rounded-xl">
        <ConfirmDialog />

        <!-- Encabezado y Toolbar -->
        <div class="p-5 bg-white dark:bg-surface-900 border-b border-surface-200 dark:border-surface-700 flex flex-col gap-4">
            <div class="flex flex-col md:flex-row justify-between md:items-center gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-blue-500/10 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400 flex items-center justify-center text-xl border border-blue-500/20">
                        <i class="pi pi-building"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-surface-900 dark:text-surface-0 m-0">Instituciones y Empresas</h1>
                        <p class="text-xs text-surface-500 mt-0.5 m-0">
                            Directorio oficial de entidades públicas, personas jurídicas y empresas con sus responsables autorizados.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <Button label="Recargar" icon="pi pi-refresh" severity="secondary" outlined size="small" :loading="loading" @click="cargarDatos" />
                    <Button label="Asignar Responsable" icon="pi pi-user-plus" severity="secondary" outlined size="small" @click="abrirCrearResponsable(null)" />
                    <Button label="Nueva Institución" icon="pi pi-plus" size="small" @click="abrirCrearInstitucion" />
                </div>
            </div>

            <!-- Bento Stats de Instituciones -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                <div class="p-3.5 rounded-xl bg-blue-50/50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/60 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-blue-700 dark:text-blue-300 uppercase tracking-wider block">Instituciones Registradas</span>
                        <span class="text-lg font-black text-blue-900 dark:text-blue-100">{{ totalInstituciones }} entidades</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-building"></i>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-purple-50/50 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-900/60 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-purple-700 dark:text-purple-300 uppercase tracking-wider block">Responsables Asignados</span>
                        <span class="text-lg font-black text-purple-900 dark:text-purple-100">{{ totalResponsables }} contactos</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-users"></i>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-amber-50/50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/60 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-amber-700 dark:text-amber-300 uppercase tracking-wider block">Cotizaciones Solicitadas</span>
                        <span class="text-lg font-black text-amber-900 dark:text-amber-100">{{ totalCotizaciones }} cotizaciones</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-file"></i>
                    </div>
                </div>
            </div>

            <!-- Buscador reactivo -->
            <div class="flex items-center justify-between gap-3 pt-1">
                <div class="w-full sm:max-w-md">
                    <IconField class="w-full">
                        <InputIcon class="pi pi-search" />
                        <InputText
                            v-model="filtroTexto"
                            placeholder="Buscar institución por nombre, NIT, teléfono o dirección..."
                            class="w-full text-sm"
                        />
                    </IconField>
                </div>
                <div class="text-xs text-surface-500 hidden sm:block">
                    Haga clic en la flecha <i class="pi pi-chevron-right text-[10px]"></i> para ver los responsables de cada institución.
                </div>
            </div>
        </div>

        <!-- Tabla de Instituciones con Expansión -->
        <DataTable
            v-model:expandedRows="expandedRows"
            :value="institucionesFiltradas"
            dataKey="id"
            :loading="loading"
            paginator
            :rows="10"
            :rowsPerPageOptions="[10, 25, 50]"
            stripedRows
            responsiveLayout="scroll"
            class="p-datatable-sm"
            emptyMessage="No se encontraron instituciones registradas."
        >
            <!-- Columna Expansión -->
            <Column expander style="width: 3.5rem" />

            <!-- Institución / NIT -->
            <Column field="nombre" header="INSTITUCIÓN / RAZÓN SOCIAL" sortable>
                <template #body="{ data }">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-sm shrink-0 border border-blue-200 dark:border-blue-900">
                            <i class="pi pi-building"></i>
                        </div>
                        <div>
                            <span class="font-bold text-surface-900 dark:text-surface-0 block leading-tight">{{ data.nombre }}</span>
                            <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                <span class="text-xs text-surface-500 font-mono flex items-center gap-1">
                                    <i class="pi pi-id-card text-[10px]"></i>
                                    NIT: {{ data.ci_nit || 'Sin NIT' }}
                                </span>
                                <span v-if="data.naturaleza_juridica" class="text-[10px] px-1.5 py-0.5 rounded-md bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800 font-medium">
                                    {{ data.naturaleza_juridica }}
                                </span>
                            </div>
                        </div>
                    </div>
                </template>
            </Column>

            <!-- Teléfonos -->
            <Column header="TELÉFONOS">
                <template #body="{ data }">
                    <div class="text-xs space-y-0.5">
                        <div v-if="data.telefono_fijo" class="flex items-center gap-1 text-surface-700 dark:text-surface-300">
                            <i class="pi pi-phone text-surface-400 text-[10px]"></i>
                            <span>Fijo: {{ data.telefono_fijo }}</span>
                        </div>
                        <div v-if="data.telefono" class="flex items-center gap-1 text-surface-700 dark:text-surface-300">
                            <i class="pi pi-mobile text-surface-400 text-[10px]"></i>
                            <span>+{{ data.telefono_codigo || '591' }} {{ data.telefono }}</span>
                        </div>
                        <span v-if="!data.telefono_fijo && !data.telefono" class="text-surface-400 italic">No registrado</span>
                    </div>
                </template>
            </Column>

            <!-- Correo y Dirección -->
            <Column header="CONTACTO Y UBICACIÓN">
                <template #body="{ data }">
                    <div class="text-xs space-y-0.5 max-w-xs">
                        <div v-if="data.correo" class="flex items-center gap-1 text-surface-700 dark:text-surface-300 truncate">
                            <i class="pi pi-envelope text-surface-400 text-[10px]"></i>
                            <a :href="`mailto:${data.correo}`" class="hover:underline text-primary truncate">{{ data.correo }}</a>
                        </div>
                        <div v-if="data.direccion" class="flex items-center gap-1 text-surface-500 truncate" :title="data.direccion">
                            <i class="pi pi-map-marker text-surface-400 text-[10px]"></i>
                            <span class="truncate">{{ data.direccion }}</span>
                        </div>
                        <span v-if="!data.correo && !data.direccion" class="text-surface-400 italic">Sin datos</span>
                    </div>
                </template>
            </Column>

            <!-- Responsables Vinculados -->
            <Column header="RESPONSABLES" sortable sortField="contactos_count">
                <template #body="{ data }">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold cursor-pointer border transition-colors"
                        :class="
                            (data.contactos_count || data.contactos?.length || 0) > 0
                                ? 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800 hover:bg-purple-100'
                                : 'bg-surface-100 text-surface-500 border-surface-200 dark:bg-surface-800 dark:text-surface-400 dark:border-surface-700 hover:bg-surface-200'
                        "
                        @click="toggleExpansion(data)"
                        :title="'Ver responsables de ' + data.nombre"
                    >
                        <i class="pi pi-users text-[10px]"></i>
                        <span>{{ data.contactos_count || data.contactos?.length || 0 }} contactos</span>
                    </button>
                </template>
            </Column>

            <!-- Cotizaciones -->
            <Column header="COTIZACIONES" sortable sortField="cotizaciones_count">
                <template #body="{ data }">
                    <span
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-bold"
                        :class="
                            Number(data.cotizaciones_count) > 0
                                ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-300 dark:border-amber-800'
                                : 'bg-surface-100 text-surface-500 dark:bg-surface-800 dark:text-surface-400'
                        "
                    >
                        <i class="pi pi-file text-[10px]"></i>
                        {{ data.cotizaciones_count || 0 }}
                    </span>
                </template>
            </Column>

            <!-- Acciones -->
            <Column header="ACCIONES" alignFrozen="right" frozen style="width: 8.5rem">
                <template #body="{ data }">
                    <div class="flex items-center gap-1">
                        <Button
                            icon="pi pi-user-plus"
                            severity="help"
                            text
                            rounded
                            size="small"
                            v-tooltip.top="'Asignar Responsable'"
                            @click="abrirCrearResponsable(data.id)"
                        />
                        <Button
                            icon="pi pi-pencil"
                            severity="secondary"
                            text
                            rounded
                            size="small"
                            v-tooltip.top="'Editar Institución'"
                            @click="abrirEditarInstitucion(data)"
                        />
                        <Button
                            icon="pi pi-trash"
                            severity="danger"
                            text
                            rounded
                            size="small"
                            v-tooltip.top="'Eliminar Institución'"
                            @click="confirmarEliminarInstitucion(data)"
                        />
                    </div>
                </template>
            </Column>

            <!-- Expansión de Contactos / Responsables -->
            <template #expansion="{ data: inst }">
                <div class="p-4 bg-surface-50/80 dark:bg-surface-950/60 border-y border-surface-200 dark:border-surface-800">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-id-card text-purple-600 dark:text-purple-400"></i>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-300 m-0">
                                Responsables y Contactos de: <span class="text-surface-900 dark:text-surface-0 font-extrabold">{{ inst.nombre }}</span>
                            </h4>
                        </div>
                        <Button
                            label="Agregar Responsable"
                            icon="pi pi-plus"
                            size="small"
                            severity="help"
                            outlined
                            class="text-xs py-1 px-2.5"
                            @click="abrirCrearResponsable(inst.id)"
                        />
                    </div>

                    <div v-if="!inst.contactos || inst.contactos.length === 0" class="text-center py-4 bg-white dark:bg-surface-900 rounded-lg border border-surface-200 dark:border-surface-800">
                        <p class="text-xs text-surface-500 m-0">No se han registrado personas de contacto para esta entidad.</p>
                        <Button label="Registrar Primer Contacto" icon="pi pi-user-plus" size="small" text class="text-xs mt-1" @click="abrirCrearResponsable(inst.id)" />
                    </div>

                    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        <div
                            v-for="c in inst.contactos"
                            :key="c.id"
                            class="p-3 bg-white dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-800 shadow-2xs flex flex-col justify-between gap-2"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-8 h-8 rounded-lg bg-purple-100 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ c.nombre?.charAt(0)?.toUpperCase() || 'C' }}
                                    </div>
                                    <div class="min-w-0">
                                        <span class="font-bold text-xs text-surface-900 dark:text-surface-0 block truncate">{{ c.nombre }}</span>
                                        <span class="text-[11px] text-surface-500 block">CI: {{ c.ci_nit || 'Sin CI' }}</span>
                                    </div>
                                </div>
                                <div class="flex items-center shrink-0">
                                    <Button
                                        icon="pi pi-pencil"
                                        text
                                        rounded
                                        size="small"
                                        severity="secondary"
                                        class="!w-6 !h-6"
                                        title="Editar datos del contacto"
                                        @click="abrirEditarResponsable(c, inst.id)"
                                    />
                                    <Button
                                        icon="pi pi-user-minus"
                                        text
                                        rounded
                                        size="small"
                                        severity="warn"
                                        class="!w-6 !h-6"
                                        title="Desvincular de esta institución"
                                        :loading="loadingTramite && contactoParaDesvincular?.id === c.id"
                                        @click="iniciarDesvinculacion(c, inst)"
                                    />
                                </div>
                            </div>

                            <div class="space-y-0.5 text-[11px] border-t border-surface-100 dark:border-surface-800 pt-1.5 text-surface-600 dark:text-surface-300">
                                <div v-if="c.telefono" class="flex items-center gap-1.5">
                                    <i class="pi pi-phone text-surface-400 text-[10px]"></i>
                                    <span>+{{ c.telefono_codigo || '591' }} {{ c.telefono }}</span>
                                </div>
                                <div v-if="c.correo" class="flex items-center gap-1.5 truncate">
                                    <i class="pi pi-envelope text-surface-400 text-[10px]"></i>
                                    <span class="truncate">{{ c.correo }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </DataTable>

        <!-- Modales -->
        <ModalInstitucionForm
            v-model:visible="modalInstitucionVisible"
            :institucion="institucionSeleccionada"
            @guardado="cargarDatos"
        />

        <ModalContactoForm
            v-model:visible="modalContactoVisible"
            :contacto="contactoSeleccionado"
            :instituciones="instituciones"
            :institucionPreseleccionadaId="institucionPreseleccionadaId"
            modo="responsable"
            @guardado="cargarDatos"
        />

        <!-- Diálogo para resolver cotizaciones en trámite al desvincular -->
        <Dialog
            v-model:visible="modalDesvincularVisible"
            modal
            header="Desvincular Responsable de la Institución"
            :style="{ width: '560px' }"
            :closable="!guardandoDesvinculacion"
        >
            <div class="space-y-4 pt-1">
                <!-- Banner de advertencia -->
                <div class="p-3.5 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-xl flex items-start gap-3">
                    <i class="pi pi-exclamation-triangle text-amber-600 dark:text-amber-400 text-lg mt-0.5 shrink-0"></i>
                    <div class="text-xs text-amber-900 dark:text-amber-200 space-y-1">
                        <p class="font-bold m-0">
                            {{ contactoParaDesvincular?.nombre }} tiene {{ cotizacionesEnTramite.length }} cotización(es) en trámite
                        </p>
                        <p class="m-0 text-amber-800 dark:text-amber-300">
                            Al desvincular a este responsable de <strong>{{ institucionParaDesvincular?.nombre }}</strong>, debe definir qué ocurrirá con las cotizaciones activas que gestionaba.
                        </p>
                    </div>
                </div>

                <!-- Lista de cotizaciones en trámite -->
                <div class="border border-surface-200 dark:border-surface-800 rounded-xl p-3 bg-surface-50/50 dark:bg-surface-900/50 max-h-40 overflow-y-auto space-y-2">
                    <span class="text-[11px] font-bold text-surface-500 uppercase tracking-wider block">Cotizaciones en trámite involucradas:</span>
                    <div
                        v-for="cot in cotizacionesEnTramite"
                        :key="cot.id"
                        class="flex items-center justify-between p-2 bg-white dark:bg-surface-900 rounded-lg border border-surface-200 dark:border-surface-800 text-xs"
                    >
                        <div>
                            <span class="font-bold text-surface-900 dark:text-surface-0">{{ cot.correlativo || cot.codigo || ('COT-#' + cot.id) }}</span>
                            <span class="text-surface-500 block text-[11px]">{{ cot.evento_nombre }}</span>
                        </div>
                        <Tag :value="'Paso ' + cot.paso" severity="info" class="text-[10px]" />
                    </div>
                </div>

                <!-- Opciones de resolución -->
                <div class="space-y-2.5">
                    <span class="text-xs font-bold text-surface-700 dark:text-surface-300 block">¿Cómo desea resolver las cotizaciones en trámite?</span>

                    <!-- Opción Reasignar -->
                    <div
                        v-if="otrosContactosDisponibles.length > 0"
                        class="p-3 border rounded-xl cursor-pointer transition-colors"
                        :class="accionCotizaciones === 'reasignar' ? 'border-primary-500 bg-primary-50/20 dark:bg-primary-950/20' : 'border-surface-200 dark:border-surface-800'"
                        @click="accionCotizaciones = 'reasignar'"
                    >
                        <div class="flex items-start gap-2.5">
                            <RadioButton v-model="accionCotizaciones" inputId="op_reasignar" value="reasignar" />
                            <div class="space-y-1.5 flex-1">
                                <label for="op_reasignar" class="text-xs font-bold text-surface-900 dark:text-surface-0 block cursor-pointer">
                                    Reasignar las cotizaciones a otro responsable de {{ institucionParaDesvincular?.nombre }}
                                </label>
                                <p class="text-[11px] text-surface-500 m-0">
                                    El nuevo contacto seleccionado tomará la titularidad de las cotizaciones y quedará registrado en el historial de cambios.
                                </p>
                                <div v-if="accionCotizaciones === 'reasignar'" class="pt-2">
                                    <Select
                                        v-model="nuevoResponsableId"
                                        :options="otrosContactosDisponibles"
                                        optionLabel="nombre"
                                        optionValue="id"
                                        placeholder="Seleccionar nuevo responsable..."
                                        class="w-full text-xs"
                                    >
                                        <template #option="{ option }">
                                            <div class="flex items-center gap-2 text-xs">
                                                <i class="pi pi-user text-surface-400"></i>
                                                <span class="font-bold">{{ option.nombre }}</span>
                                                <span class="text-surface-400">(CI: {{ option.ci_nit || 'S/N' }})</span>
                                            </div>
                                        </template>
                                    </Select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Opción Mantener Histórico -->
                    <div
                        class="p-3 border rounded-xl cursor-pointer transition-colors"
                        :class="accionCotizaciones === 'mantener' ? 'border-primary-500 bg-primary-50/20 dark:bg-primary-950/20' : 'border-surface-200 dark:border-surface-800'"
                        @click="accionCotizaciones = 'mantener'"
                    >
                        <div class="flex items-start gap-2.5">
                            <RadioButton v-model="accionCotizaciones" inputId="op_mantener" value="mantener" />
                            <div>
                                <label for="op_mantener" class="text-xs font-bold text-surface-900 dark:text-surface-0 block cursor-pointer">
                                    Mantener a {{ contactoParaDesvincular?.nombre }} en el expediente histórico
                                </label>
                                <p class="text-[11px] text-surface-500 m-0">
                                    La persona se desvinculará de la institución para trámites futuros, pero conservará su registro como solicitante en los trámites ya iniciados.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <template #footer>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <Button
                        label="Cancelar"
                        severity="secondary"
                        outlined
                        size="small"
                        :disabled="guardandoDesvinculacion"
                        @click="modalDesvincularVisible = false"
                    />
                    <Button
                        label="Confirmar Desvinculación"
                        icon="pi pi-user-minus"
                        severity="warn"
                        size="small"
                        :loading="guardandoDesvinculacion"
                        :disabled="accionCotizaciones === 'reasignar' && !nuevoResponsableId"
                        @click="ejecutarDesvinculacion(contactoParaDesvincular.id, accionCotizaciones === 'reasignar' ? nuevoResponsableId : null)"
                    />
                </div>
            </template>
        </Dialog>
    </div>
</template>
