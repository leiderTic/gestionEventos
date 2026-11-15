<script setup>
import { ref, onMounted, computed } from 'vue';
import servicioServices from '@/services/servicio.services';
import ModalServicioForm from '@/components/servicios/ModalServicioForm.vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

const toast = useToast();
const confirm = useConfirm();

const servicios = ref([]);
const loading = ref(false);
const filtroTexto = ref('');
const filtroTipo = ref('todos'); // 'todos' | 'dia' | 'evento'

const modalVisible = ref(false);
const servicioSeleccionado = ref(null);

const opcionesFiltroTipo = [
    { label: 'Todos los tipos', value: 'todos' },
    { label: 'Tarifa por Día', value: 'dia' },
    { label: 'Tarifa por Evento', value: 'evento' }
];

const formatMoney = (val) => {
    const num = Number(val) || 0;
    return num.toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

onMounted(() => {
    cargarServicios();
});

async function cargarServicios() {
    loading.value = true;
    try {
        const res = await servicioServices.listar();
        servicios.value = res.data || [];
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudieron cargar los servicios adicionales.',
            life: 4000
        });
    } finally {
        loading.value = false;
    }
}

const serviciosFiltrados = computed(() => {
    return servicios.value.filter((s) => {
        const q = filtroTexto.value.trim().toLowerCase();
        const matchTexto =
            !q ||
            s.nombre?.toLowerCase().includes(q) ||
            s.codigo?.toLowerCase().includes(q) ||
            s.unidad?.toLowerCase().includes(q) ||
            s.nota?.toLowerCase().includes(q);

        let matchTipo = true;
        if (filtroTipo.value === 'dia') {
            matchTipo = !s.porEv;
        } else if (filtroTipo.value === 'evento') {
            matchTipo = Boolean(s.porEv);
        }

        return matchTexto && matchTipo;
    });
});

const totalServicios = computed(() => servicios.value.length);
const totalStock = computed(() => servicios.value.reduce((acc, s) => acc + (Number(s.stock) || 0), 0));
const totalPorDia = computed(() => servicios.value.filter((s) => !s.porEv).length);
const totalPorEvento = computed(() => servicios.value.filter((s) => s.porEv).length);

function abrirCrear() {
    servicioSeleccionado.value = null;
    modalVisible.value = true;
}

function abrirEditar(servicio) {
    servicioSeleccionado.value = servicio;
    modalVisible.value = true;
}

function confirmarEliminar(servicio) {
    confirm.require({
        message: `¿Está seguro de eliminar el servicio "${servicio.nombre}" del catálogo activo?`,
        header: 'Confirmar Eliminación',
        icon: 'pi pi-exclamation-triangle',
        rejectProps: {
            label: 'Cancelar',
            severity: 'secondary',
            outlined: true
        },
        acceptProps: {
            label: 'Eliminar Servicio',
            severity: 'danger'
        },
        accept: async () => {
            try {
                await servicioServices.eliminar(servicio.id);
                toast.add({
                    severity: 'success',
                    summary: 'Servicio Eliminado',
                    detail: `El servicio "${servicio.nombre}" fue eliminado del catálogo.`,
                    life: 3500
                });
                cargarServicios();
            } catch (e) {
                toast.add({
                    severity: 'error',
                    summary: 'Error al eliminar',
                    detail: e.response?.data?.message || 'No se pudo eliminar el servicio.',
                    life: 4500
                });
            }
        }
    });
}
</script>

<template>
    <div class="card p-0 overflow-hidden shadow-sm border border-surface-200 dark:border-surface-700 rounded-xl">
        <ConfirmDialog />

        <!-- Encabezado y Toolbar -->
        <div class="p-5 bg-white dark:bg-surface-900 border-b border-surface-200 dark:border-surface-700 flex flex-col gap-4">
            <div class="flex flex-col md:flex-row justify-between md:items-center gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-primary/10 text-primary dark:bg-primary/20 dark:text-primary-300 flex items-center justify-center text-xl border border-primary/20">
                        <i class="pi pi-box"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-surface-900 dark:text-surface-0 m-0">Servicios Adicionales</h1>
                        <p class="text-xs text-surface-500 mt-0.5 m-0">
                            Catálogo oficial de equipamiento, mobiliario, audio, video y servicios complementarios para eventos.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Button label="Recargar" icon="pi pi-refresh" severity="secondary" outlined size="small" :loading="loading" @click="cargarServicios" />
                    <Button label="Nuevo Servicio" icon="pi pi-plus" size="small" @click="abrirCrear" />
                </div>
            </div>

            <!-- Bento Stats -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-surface-500 dark:text-surface-400 uppercase tracking-wider block">Total Servicios</span>
                        <span class="text-lg font-black text-surface-900 dark:text-surface-0">{{ totalServicios }}</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-surface-200/70 dark:bg-surface-700 text-surface-700 dark:text-surface-200 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-list"></i>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/60 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300 uppercase tracking-wider block">Stock Total Físico</span>
                        <span class="text-lg font-black text-emerald-900 dark:text-emerald-100">{{ totalStock.toLocaleString('es-BO') }} unid.</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-box"></i>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-blue-50/50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/60 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-blue-700 dark:text-blue-300 uppercase tracking-wider block">Tarifa por Día</span>
                        <span class="text-lg font-black text-blue-900 dark:text-blue-100">{{ totalPorDia }}</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-calendar"></i>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-purple-50/50 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-900/60 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-purple-700 dark:text-purple-300 uppercase tracking-wider block">Tarifa por Evento</span>
                        <span class="text-lg font-black text-purple-900 dark:text-purple-100">{{ totalPorEvento }}</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-bolt"></i>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 pt-1">
                <div class="md:col-span-8">
                    <IconField>
                        <InputIcon class="pi pi-search" />
                        <InputText v-model="filtroTexto" placeholder="Buscar por nombre, código o unidad..." class="w-full text-sm" />
                    </IconField>
                </div>
                <div class="md:col-span-4">
                    <Select v-model="filtroTipo" :options="opcionesFiltroTipo" optionLabel="label" optionValue="value" fluid class="text-sm" />
                </div>
            </div>
        </div>

        <!-- Tabla de Datos -->
        <DataTable
            :value="serviciosFiltrados"
            :loading="loading"
            paginator
            :rows="12"
            :rowsPerPageOptions="[12, 25, 50]"
            responsiveLayout="scroll"
            stripedRows
            class="p-datatable-sm"
        >
            <template #empty>
                <div class="py-12 text-center text-surface-500 space-y-2">
                    <i class="pi pi-box text-4xl text-surface-400"></i>
                    <p class="text-sm font-medium m-0">No se encontraron servicios que coincidan con la búsqueda.</p>
                </div>
            </template>

            <!-- Código -->
            <Column field="codigo" header="CÓDIGO" style="width: 7rem">
                <template #body="{ data }">
                    <span v-if="data.codigo" class="text-xs font-bold px-2 py-0.5 rounded bg-surface-100 dark:bg-surface-800 text-surface-700 dark:text-surface-300 border border-surface-200 dark:border-surface-700">
                        {{ data.codigo }}
                    </span>
                    <span v-else class="text-xs text-surface-400 italic">S/C</span>
                </template>
            </Column>

            <!-- Nombre y Nota -->
            <Column field="nombre" header="SERVICIO / DESCRIPCIÓN">
                <template #body="{ data }">
                    <div>
                        <span class="text-sm font-bold text-surface-900 dark:text-surface-0 block">
                            {{ data.nombre }}
                        </span>
                        <span v-if="data.nota" class="text-xs text-surface-500 dark:text-surface-400 mt-0.5 flex items-center gap-1">
                            <i class="pi pi-info-circle text-[10px] text-primary"></i>
                            {{ data.nota }}
                        </span>
                    </div>
                </template>
            </Column>

            <!-- Unidad -->
            <Column field="unidad" header="UNIDAD" style="width: 8rem">
                <template #body="{ data }">
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-surface-100 dark:bg-surface-800 text-surface-700 dark:text-surface-300">
                        {{ data.unidad || 'Unidad' }}
                    </span>
                </template>
            </Column>

            <!-- Modalidad -->
            <Column field="porEv" header="MODALIDAD" style="width: 10rem">
                <template #body="{ data }">
                    <span :class="[
                        'text-xs font-bold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1',
                        data.porEv
                            ? 'bg-purple-100 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300 border border-purple-200 dark:border-purple-800'
                            : 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800'
                    ]">
                        <i :class="data.porEv ? 'pi pi-bolt text-xs' : 'pi pi-calendar text-xs'"></i>
                        {{ data.porEv ? 'Por Evento' : 'Por Día' }}
                    </span>
                </template>
            </Column>

            <!-- Stock / Inventario Inicial -->
            <Column field="stock" header="STOCK TOTAL" style="width: 10rem" headerClass="text-center" bodyClass="text-center">
                <template #body="{ data }">
                    <span v-if="data.stock && Number(data.stock) > 0" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                        <i class="pi pi-box text-[11px]"></i>
                        {{ Number(data.stock).toLocaleString('es-BO') }} {{ data.unidad || 'unid.' }}
                    </span>
                    <span v-else class="text-xs text-surface-400 italic">
                        Ilimitado / S/S
                    </span>
                </template>
            </Column>

            <!-- Precio Unitario -->
            <Column field="precio" header="PRECIO UNITARIO" style="width: 11rem" headerClass="text-right" bodyClass="text-right">
                <template #body="{ data }">
                    <span class="text-sm font-bold text-surface-900 dark:text-surface-0">
                        Bs {{ formatMoney(data.precio) }}
                    </span>
                    <span class="text-[11px] text-surface-500 block">
                        / {{ data.unidad || 'unidad' }}
                    </span>
                </template>
            </Column>

            <!-- Cotizaciones asociadas -->
            <Column field="cotizaciones_count" header="USO" style="width: 8rem" headerClass="text-center" bodyClass="text-center">
                <template #body="{ data }">
                    <span class="text-xs font-medium text-surface-600 dark:text-surface-400">
                        {{ data.cotizaciones_count ?? 0 }} cotiz.
                    </span>
                </template>
            </Column>

            <!-- Acciones -->
            <Column header="ACCIONES" style="width: 7rem" headerClass="text-center" bodyClass="text-center">
                <template #body="{ data }">
                    <div class="flex items-center justify-center gap-1">
                        <Button
                            icon="pi pi-pencil"
                            text
                            rounded
                            size="small"
                            severity="primary"
                            v-tooltip.top="'Editar Servicio'"
                            @click="abrirEditar(data)"
                        />
                        <Button
                            icon="pi pi-trash"
                            text
                            rounded
                            size="small"
                            severity="danger"
                            v-tooltip.top="'Eliminar Servicio'"
                            @click="confirmarEliminar(data)"
                        />
                    </div>
                </template>
            </Column>
        </DataTable>

        <!-- Modal Formulario -->
        <ModalServicioForm
            v-model:visible="modalVisible"
            :servicio="servicioSeleccionado"
            @saved="cargarServicios"
        />
    </div>
</template>
