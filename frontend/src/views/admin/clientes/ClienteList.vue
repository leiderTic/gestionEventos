<script setup>
import { ref, onMounted, computed } from 'vue';
import clienteServices from '@/services/cliente.services';
import ModalContactoForm from '@/components/clientes/ModalContactoForm.vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

const toast = useToast();
const confirm = useConfirm();

const loading = ref(false);
const personas = ref([]);
const instituciones = ref([]);

const filtroTexto = ref('');
const filtroTipo = ref('todos'); // 'todos' | 'particulares' | 'institucionales'
const filtroInstitucionId = ref(null);

const modalContactoVisible = ref(false);
const contactoSeleccionado = ref(null);
const esParticularInicial = ref(true);

onMounted(() => {
    cargarDatos();
});

async function cargarDatos() {
    loading.value = true;
    try {
        const [resPersonas, resInst] = await Promise.all([
            clienteServices.listarContactos(),
            clienteServices.listarInstituciones()
        ]);
        personas.value = resPersonas.data || [];
        instituciones.value = resInst.data || [];
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudieron cargar los clientes.',
            life: 3500
        });
    } finally {
        loading.value = false;
    }
}

// Clasificación
const clientesParticulares = computed(() => personas.value.filter(p => !p.cliente_id));
const clientesInstitucionales = computed(() => personas.value.filter(p => Boolean(p.cliente_id)));

// Bento Stats
const totalClientes = computed(() => personas.value.length);
const totalParticulares = computed(() => clientesParticulares.value.length);
const totalInstitucionales = computed(() => clientesInstitucionales.value.length);
const totalCotizaciones = computed(() =>
    personas.value.reduce((acc, p) => acc + (Number(p.cotizaciones_count) || 0), 0)
);

// Filtro reactivo
const clientesFiltrados = computed(() => {
    const q = filtroTexto.value.trim().toLowerCase();

    return personas.value.filter(c => {
        // Filtro de tipo
        if (filtroTipo.value === 'particulares' && c.cliente_id) return false;
        if (filtroTipo.value === 'institucionales' && !c.cliente_id) return false;

        // Filtro por institución específica
        if (filtroInstitucionId.value && c.cliente_id !== filtroInstitucionId.value) return false;

        // Filtro de texto
        if (!q) return true;
        return (
            c.nombre?.toLowerCase().includes(q) ||
            c.ci_nit?.toLowerCase().includes(q) ||
            c.correo?.toLowerCase().includes(q) ||
            c.telefono?.toLowerCase().includes(q) ||
            c.direccion?.toLowerCase().includes(q) ||
            c.naturaleza_juridica?.toLowerCase().includes(q) ||
            c.institucion?.nombre?.toLowerCase().includes(q)
        );
    });
});

// Modal Crear / Editar
function abrirCrearCliente() {
    contactoSeleccionado.value = null;
    modalContactoVisible.value = true;
}

function abrirEditarCliente(c) {
    contactoSeleccionado.value = c;
    modalContactoVisible.value = true;
}

function confirmarEliminarCliente(c) {
    const tipo = c.cliente_id ? 'al contacto' : 'al cliente particular';
    confirm.require({
        message: `¿Está seguro de eliminar ${tipo} "${c.nombre}"?`,
        header: 'Confirmar Eliminación',
        icon: 'pi pi-exclamation-triangle',
        rejectProps: { label: 'Cancelar', severity: 'secondary', outlined: true },
        acceptProps: { label: 'Eliminar', severity: 'danger' },
        accept: async () => {
            try {
                await clienteServices.eliminar(c.id);
                toast.add({
                    severity: 'success',
                    summary: 'Cliente Eliminado',
                    detail: `"${c.nombre}" fue eliminado del directorio.`,
                    life: 3500
                });
                cargarDatos();
            } catch (e) {
                toast.add({
                    severity: 'error',
                    summary: 'Error al eliminar',
                    detail: e.response?.data?.message || 'No se pudo eliminar el cliente.',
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
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400 flex items-center justify-center text-xl border border-emerald-500/20">
                        <i class="pi pi-users"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-surface-900 dark:text-surface-0 m-0">Directorio de Clientes</h1>
                        <p class="text-xs text-surface-500 mt-0.5 m-0">
                            Gestión de personas naturales, clientes particulares y contactos oficiales autorizados para cotizaciones.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <Button label="Recargar" icon="pi pi-refresh" severity="secondary" outlined size="small" :loading="loading" @click="cargarDatos" />
                    <Button label="Nuevo Cliente" icon="pi pi-user-plus" size="small" severity="success" @click="abrirCrearCliente(true)" />
                </div>
            </div>

            <!-- Bento Stats de Clientes -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
                <div class="p-3.5 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/60 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300 uppercase tracking-wider block">Total Clientes (Personas)</span>
                        <span class="text-lg font-black text-emerald-900 dark:text-emerald-100">{{ totalClientes }} personas</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-users"></i>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-teal-50/50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-900/60 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-teal-700 dark:text-teal-300 uppercase tracking-wider block">Clientes Particulares</span>
                        <span class="text-lg font-black text-teal-900 dark:text-teal-100">{{ totalParticulares }} personas</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-teal-100 dark:bg-teal-900/50 text-teal-700 dark:text-teal-300 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-user"></i>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-purple-50/50 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-900/60 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-purple-700 dark:text-purple-300 uppercase tracking-wider block">De Institución / Empresa</span>
                        <span class="text-lg font-black text-purple-900 dark:text-purple-100">{{ totalInstitucionales }} contactos</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-building"></i>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-amber-50/50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/60 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-amber-700 dark:text-amber-300 uppercase tracking-wider block">Cotizaciones Asociadas</span>
                        <span class="text-lg font-black text-amber-900 dark:text-amber-100">{{ totalCotizaciones }} cotizaciones</span>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 flex items-center justify-center text-sm font-bold">
                        <i class="pi pi-file"></i>
                    </div>
                </div>
            </div>

            <!-- Filtros y Buscador -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-2">
                <!-- Toggle Segmentado de Filtro de Clientes -->
                <div class="inline-flex rounded-lg p-1 bg-surface-100 dark:bg-surface-800 border border-surface-200 dark:border-surface-700 self-start">
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-md text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
                        :class="filtroTipo === 'todos' ? 'bg-white dark:bg-surface-900 text-surface-900 dark:text-surface-0 shadow-xs font-extrabold' : 'text-surface-600 dark:text-surface-400 hover:text-surface-900'"
                        @click="filtroTipo = 'todos'"
                    >
                        <i class="pi pi-users text-xs"></i>
                        Todos ({{ totalClientes }})
                    </button>
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-md text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
                        :class="filtroTipo === 'particulares' ? 'bg-white dark:bg-surface-900 text-teal-600 dark:text-teal-400 shadow-xs font-extrabold' : 'text-surface-600 dark:text-surface-400 hover:text-surface-900'"
                        @click="filtroTipo = 'particulares'"
                    >
                        <i class="pi pi-user text-xs"></i>
                        Particulares ({{ totalParticulares }})
                    </button>
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-md text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
                        :class="filtroTipo === 'institucionales' ? 'bg-white dark:bg-surface-900 text-purple-600 dark:text-purple-400 shadow-xs font-extrabold' : 'text-surface-600 dark:text-surface-400 hover:text-surface-900'"
                        @click="filtroTipo = 'institucionales'"
                    >
                        <i class="pi pi-building text-xs"></i>
                        De Institución ({{ totalInstitucionales }})
                    </button>
                </div>

                <!-- Buscador y filtro por entidad -->
                <div class="flex items-center gap-2 flex-1 sm:max-w-lg">
                    <IconField class="w-full">
                        <InputIcon class="pi pi-search" />
                        <InputText
                            v-model="filtroTexto"
                            placeholder="Buscar por nombre, CI, teléfono, empresa..."
                            class="w-full text-sm"
                        />
                    </IconField>
                    <Select
                        v-if="filtroTipo === 'institucionales' || filtroTipo === 'todos'"
                        v-model="filtroInstitucionId"
                        :options="instituciones"
                        optionLabel="nombre"
                        optionValue="id"
                        placeholder="Filtrar entidad"
                        showClear
                        class="w-48 text-sm"
                    />
                </div>
            </div>
        </div>

        <!-- Tabla de Clientes -->
        <DataTable
            :value="clientesFiltrados"
            dataKey="id"
            :loading="loading"
            paginator
            :rows="12"
            :rowsPerPageOptions="[12, 24, 48]"
            stripedRows
            responsiveLayout="scroll"
            class="p-datatable-sm"
            emptyMessage="No se encontraron clientes registrados con los criterios seleccionados."
        >
            <!-- Cliente / CI -->
            <Column field="nombre" header="CLIENTE (PERSONA NATURAL)" sortable>
                <template #body="{ data }">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-xs shrink-0 border"
                            :class="
                                !data.cliente_id
                                    ? 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/50 dark:text-teal-300 dark:border-teal-900'
                                    : 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-900'
                            "
                        >
                            {{ data.nombre?.charAt(0)?.toUpperCase() || 'C' }}
                        </div>
                        <div>
                            <span class="font-bold text-surface-900 dark:text-surface-0 block leading-tight">{{ data.nombre }}</span>
                            <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                <span class="text-xs text-surface-500 font-mono flex items-center gap-1">
                                    <i class="pi pi-id-card text-[10px]"></i>
                                    CI: {{ data.ci_nit || 'Sin CI' }}
                                </span>
                                <span v-if="data.naturaleza_juridica" class="text-[10px] px-1.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-medium">
                                    {{ data.naturaleza_juridica }}
                                </span>
                            </div>
                        </div>
                    </div>
                </template>
            </Column>

            <!-- Tipo / Institución -->
            <Column header="TIPO / VINCULACIÓN" sortable sortField="cliente_id">
                <template #body="{ data }">
                    <span
                        v-if="!data.cliente_id"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-teal-50 text-teal-700 border border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800"
                    >
                        <i class="pi pi-user text-[10px]"></i>
                        Particular / Directo
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800 truncate max-w-xs"
                        :title="data.institucion?.nombre || 'Institución'"
                    >
                        <i class="pi pi-building text-[10px] shrink-0"></i>
                        <span class="truncate">{{ data.institucion?.nombre || 'Institución vinculada' }}</span>
                    </span>
                </template>
            </Column>

            <!-- Teléfono Móvil -->
            <Column header="TELÉFONO MÓVIL">
                <template #body="{ data }">
                    <div v-if="data.telefono" class="flex items-center gap-1.5 text-xs text-surface-700 dark:text-surface-300 font-mono">
                        <i class="pi pi-phone text-emerald-600 dark:text-emerald-400 text-xs"></i>
                        <span>+{{ data.telefono_codigo || '591' }} {{ data.telefono }}</span>
                    </div>
                    <span v-else class="text-xs text-surface-400 italic">No registrado</span>
                </template>
            </Column>

            <!-- Teléfono Fijo -->
            <Column header="TELÉFONO FIJO">
                <template #body="{ data }">
                    <div v-if="data.telefono_fijo" class="flex items-center gap-1.5 text-xs text-surface-700 dark:text-surface-300 font-mono">
                        <i class="pi pi-phone text-surface-400 text-xs"></i>
                        <span>{{ data.telefono_fijo }}</span>
                    </div>
                    <span v-else class="text-xs text-surface-400 italic">-</span>
                </template>
            </Column>

            <!-- Correo y Ubicación -->
            <Column header="CORREO Y UBICACIÓN">
                <template #body="{ data }">
                    <div class="text-xs space-y-0.5 max-w-xs">
                        <div v-if="data.correo" class="flex items-center gap-1.5 text-surface-700 dark:text-surface-300 truncate">
                            <i class="pi pi-envelope text-surface-400 text-xs"></i>
                            <a :href="`mailto:${data.correo}`" class="hover:underline text-primary truncate">{{ data.correo }}</a>
                        </div>
                        <div v-if="data.direccion" class="flex items-center gap-1.5 text-surface-500 truncate" :title="data.direccion">
                            <i class="pi pi-map-marker text-surface-400 text-xs"></i>
                            <span class="truncate">{{ data.direccion }}</span>
                        </div>
                        <span v-if="!data.correo && !data.direccion" class="text-xs text-surface-400 italic">No registrado</span>
                    </div>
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
            <Column header="ACCIONES" alignFrozen="right" frozen style="width: 7rem">
                <template #body="{ data }">
                    <div class="flex items-center gap-1">
                        <Button
                            icon="pi pi-pencil"
                            severity="secondary"
                            text
                            rounded
                            size="small"
                            v-tooltip.top="'Editar Cliente'"
                            @click="abrirEditarCliente(data)"
                        />
                        <Button
                            icon="pi pi-trash"
                            severity="danger"
                            text
                            rounded
                            size="small"
                            v-tooltip.top="'Eliminar Cliente'"
                            @click="confirmarEliminarCliente(data)"
                        />
                    </div>
                </template>
            </Column>
        </DataTable>

        <!-- Modal Cliente -->
        <ModalContactoForm
            v-model:visible="modalContactoVisible"
            :contacto="contactoSeleccionado"
            :instituciones="instituciones"
            modo="cliente"
            @guardado="cargarDatos"
        />
    </div>
</template>
