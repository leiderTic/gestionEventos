<template>
    <div class="flex flex-col gap-5">
        <Toast />

        <!-- BENTO STATS EJECUTIVAS (Métricas Legales del Período) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <!-- 1. Total Expedientes en Legal -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">Expedientes en Legal</span>
                    <span class="text-2xl font-black text-surface-900 dark:text-surface-0 mt-0.5 block">
                        {{ metricasLegal.total }}
                    </span>
                    <span class="text-[0.72rem] text-surface-500">aprobados con garantía confirmada</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 border border-primary/20">
                    <i class="pi pi-shield text-xl"></i>
                </div>
            </div>

            <!-- 2. En Revisión / Minuta -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">En Revisión Jurídica</span>
                    <span class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-0.5 block">
                        {{ metricasLegal.enRevision }}
                    </span>
                    <span class="text-[0.72rem] text-surface-500">pendientes de minuta o dictamen</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20">
                    <i class="pi pi-file-edit text-xl"></i>
                </div>
            </div>

            <!-- 3. Contratos Formalizados -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">Contratos Firmados</span>
                    <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-0.5 block">
                        {{ metricasLegal.formalizados }}
                    </span>
                    <span class="text-[0.72rem] text-surface-500">con contrato final suscrito</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20">
                    <i class="pi pi-check-circle text-xl"></i>
                </div>
            </div>

            <!-- 4. Monto Comprometido -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">Valor en Contratos</span>
                    <span class="text-xl font-black text-surface-900 dark:text-surface-0 mt-0.5 block truncate">
                        Bs. {{ formatMonto(metricasLegal.montoTotalContratado) }}
                    </span>
                    <span class="text-[0.72rem] text-surface-500">en acuerdos formalizados</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-500/20">
                    <i class="pi pi-file-word text-xl"></i>
                </div>
            </div>
        </div>

        <!-- TABLA PRINCIPAL DE BANDEJA JURÍDICA -->
        <div class="card p-0 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-sm overflow-hidden">
            <!-- Header de la Bandeja -->
            <div class="p-4 sm:p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 border-b border-surface-200 dark:border-surface-800 bg-surface-50/50 dark:bg-surface-800/30">
                <div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold">
                            <i class="pi pi-shield text-sm"></i>
                        </div>
                        <h1 class="text-xl font-black text-surface-900 dark:text-surface-0 tracking-tight m-0">
                            Bandeja Jurídica (Asesoría Legal)
                        </h1>
                    </div>
                    <p class="text-xs text-surface-500 dark:text-surface-400 mt-1 mb-0">
                        Formalización de contratos de arrendamiento, control de personerías y emisión de informes legales.
                    </p>
                </div>

                <!-- Buscador y Filtros -->
                <div class="flex items-center gap-2.5 w-full md:w-auto">
                    <IconField iconPosition="left" class="w-full sm:w-64">
                        <InputIcon class="pi pi-search text-xs" />
                        <InputText v-model="filtroBusqueda" placeholder="Buscar expediente, empresa o NIT..." class="w-full text-xs !py-1.5" />
                    </IconField>
                    <Button icon="pi pi-refresh" text rounded severity="secondary" @click="cargarCotizaciones" :loading="cargando" v-tooltip.top="'Actualizar lista'" />
                </div>
            </div>

            <!-- DataTable Especializada Legal -->
            <DataTable
                :value="cotizacionesFiltradas"
                :loading="cargando"
                stripedRows
                paginator
                :rows="12"
                class="p-datatable-sm"
                responsiveLayout="scroll"
            >
                <template #empty>
                    <div class="p-10 text-center text-surface-400">
                        <i class="pi pi-briefcase text-4xl mb-2 text-surface-300 dark:text-surface-600 block"></i>
                        <p class="font-bold text-sm">No hay expedientes pendientes de formalización jurídica.</p>
                        <p class="text-xs">Los expedientes que completen las etapas comerciales y financieras se derivarán a esta bandeja.</p>
                    </div>
                </template>

                <!-- 1. Expediente -->
                <Column field="codigo" header="Expediente" sortable style="min-width: 140px">
                    <template #body="{ data }">
                        <div class="font-black text-xs text-surface-900 dark:text-surface-0 tracking-tight">
                            {{ data.codigo }}
                        </div>
                        <div class="text-[0.7rem] text-surface-500 mt-0.5">
                            {{ data.evento?.descripcion || 'Evento Institucional' }}
                        </div>
                    </template>
                </Column>

                <!-- 2. Entidad y Representante -->
                <Column header="Parte Arrendataria" sortable field="clientes" style="min-width: 200px">
                    <template #body="{ data }">
                        <div class="font-bold text-xs text-surface-900 dark:text-surface-100">
                            {{ getClientePrincipal(data) }}
                        </div>
                        <div class="text-[0.7rem] text-surface-500 mt-0.5 flex items-center gap-2">
                            <span>NIT: {{ getNitCliente(data) }}</span>
                            <span v-if="getContactoCliente(data)">&bull; Rep: {{ getContactoCliente(data) }}</span>
                        </div>
                    </template>
                </Column>

                <!-- 3. Cronograma del Evento -->
                <Column header="Vigencia del Contrato" style="min-width: 170px">
                    <template #body="{ data }">
                        <div class="text-xs font-semibold text-primary">
                            {{ formatFecha(data.fecha_ini) }} &rarr; {{ formatFecha(data.fecha_fin) }}
                        </div>
                        <div class="text-[0.68rem] text-surface-500 mt-0.5 truncate max-w-xs">
                            {{ data.descripcion }}
                        </div>
                    </template>
                </Column>

                <!-- 4. Espacios Contratados -->
                <Column header="Espacios Acreditados" style="min-width: 180px">
                    <template #body="{ data }">
                        <div v-if="data.tarifas && data.tarifas.length > 0" class="flex flex-wrap gap-1">
                            <Tag
                                v-for="t in getEspaciosUnicos(data.tarifas)"
                                :key="t.id"
                                :value="t.nombre"
                                class="text-[0.62rem] !py-0.5 !px-1.5 font-bold uppercase bg-surface-100 dark:bg-surface-800 text-surface-700 dark:text-surface-200 border border-surface-300 dark:border-surface-700"
                            />
                        </div>
                        <div v-else class="text-[0.7rem] text-surface-400 italic">
                            Espacios no asignados
                        </div>
                    </template>
                </Column>

                <!-- 5. Monto del Contrato -->
                <Column header="Canon Total" sortable field="monto_total" style="min-width: 120px">
                    <template #body="{ data }">
                        <div class="font-extrabold text-xs text-surface-900 dark:text-surface-0">
                            Bs. {{ formatMonto(data.monto_total) }}
                        </div>
                        <div class="text-[0.68rem] text-surface-500">
                            Garantía acreditada
                        </div>
                    </template>
                </Column>

                <!-- 6. Estado Legal -->
                <Column header="Estado Legal" style="min-width: 140px">
                    <template #body="{ data }">
                        <Tag
                            :severity="data.paso >= 7 ? 'success' : 'warn'"
                            :value="data.paso >= 7 ? 'Contrato Firmado' : 'Revisión y Minuta'"
                            class="text-xs !py-0.5 !px-2 font-bold uppercase tracking-tight"
                        />
                    </template>
                </Column>

                <!-- 7. Acciones -->
                <Column header="Gestión" class="text-right w-28">
                    <template #body="{ data }">
                        <Button
                            icon="pi pi-file-edit"
                            label="Formalizar"
                            size="small"
                            severity="primary"
                            class="!py-1 !px-2.5 text-xs font-bold"
                            @click="abrirDetalleLegal(data.id)"
                            v-tooltip.top="'Revisar expediente, emitir minuta o contrato final'"
                        />
                    </template>
                </Column>
            </DataTable>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import cotizacionServices from '@/services/cotizacion.services';

const router = useRouter();
const toast = useToast();

const cargando = ref(false);
const cotizaciones = ref([]);
const filtroBusqueda = ref('');

onMounted(async () => {
    await cargarCotizaciones();
});

const cargarCotizaciones = async () => {
    cargando.value = true;
    try {
        const res = await cotizacionServices.listar({ scope: 'legal' });
        cotizaciones.value = res.data || [];
    } catch (e) {
        console.error('Error al cargar bandeja legal:', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudieron cargar los expedientes de la bandeja jurídica.',
            life: 4000
        });
    } finally {
        cargando.value = false;
    }
};

// Métricas de la Bandeja Legal
const metricasLegal = computed(() => {
    const total = cotizaciones.value.length;
    let enRevision = 0;
    let formalizados = 0;
    let montoTotalContratado = 0;

    cotizaciones.value.forEach(c => {
        if (c.paso >= 7) {
            formalizados++;
        } else {
            enRevision++;
        }
        montoTotalContratado += parseFloat(c.monto_total || 0);
    });

    return {
        total,
        enRevision,
        formalizados,
        montoTotalContratado
    };
});

// Filtro de búsqueda
const cotizacionesFiltradas = computed(() => {
    if (!filtroBusqueda.value.trim()) return cotizaciones.value;
    const q = filtroBusqueda.value.toLowerCase();
    return cotizaciones.value.filter(c => {
        const codigo = (c.codigo || '').toLowerCase();
        const descripcion = (c.descripcion || '').toLowerCase();
        const cliente = getClientePrincipal(c).toLowerCase();
        const nit = getNitCliente(c).toLowerCase();
        return codigo.includes(q) || descripcion.includes(q) || cliente.includes(q) || nit.includes(q);
    });
});

const getClientePrincipal = (item) => {
    if (!item.clientes || !item.clientes.length) return 'Cliente no registrado';
    const principal = item.clientes.find(c => c.tipo_cliente_id === 1) || item.clientes[0];
    return principal.nombre || 'Sin nombre';
};

const getNitCliente = (item) => {
    if (!item.clientes || !item.clientes.length) return '-';
    const principal = item.clientes.find(c => c.tipo_cliente_id === 1) || item.clientes[0];
    return principal.ci_nit || '-';
};

const getContactoCliente = (item) => {
    if (!item.clientes || !item.clientes.length) return '';
    const contacto = item.clientes.find(c => c.tipo_cliente_id === 2);
    return contacto?.nombre || '';
};

const getEspaciosUnicos = (tarifas) => {
    const espacios = [];
    const ids = new Set();
    tarifas.forEach(t => {
        if (t.espacio && !ids.has(t.espacio.id)) {
            ids.add(t.espacio.id);
            espacios.push(t.espacio);
        }
    });
    return espacios;
};

const formatMonto = (m) => {
    const val = parseFloat(m);
    if (isNaN(val)) return '0.00';
    return val.toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

const formatFecha = (f) => {
    if (!f) return '-';
    return new Date(f).toLocaleDateString('es-BO', { day: '2-digit', month: '2-digit', year: 'numeric' });
};

const abrirDetalleLegal = (id) => {
    router.push(`/admin/cotizacion/${id}`);
};
</script>
