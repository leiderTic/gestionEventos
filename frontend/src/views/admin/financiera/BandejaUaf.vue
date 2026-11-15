<template>
    <div class="flex flex-col gap-5">
        <Toast />

        <!-- BENTO STATS EJECUTIVAS (Métricas Financieras del Período) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <!-- 1. Total Expedientes en UAF -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">Expedientes Financieros</span>
                    <span class="text-2xl font-black text-surface-900 dark:text-surface-0 mt-0.5 block">
                        {{ metricasUaf.total }}
                    </span>
                    <span class="text-[0.72rem] text-surface-500">con pagos o garantía registrada</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 border border-primary/20">
                    <i class="pi pi-receipt text-xl"></i>
                </div>
            </div>

            <!-- 2. Vouchers por Validar -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">Vouchers por Validar</span>
                    <span class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-0.5 block">
                        {{ metricasUaf.vouchersPendientes }}
                    </span>
                    <span class="text-[0.72rem] text-surface-500">depósitos pendientes de verificación</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20">
                    <i class="pi pi-hourglass text-xl"></i>
                </div>
            </div>

            <!-- 3. Pagos Validados -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">Vouchers Validados</span>
                    <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-0.5 block">
                        {{ metricasUaf.vouchersValidados }}
                    </span>
                    <span class="text-[0.72rem] text-surface-500">depósitos confirmados en cuenta</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20">
                    <i class="pi pi-check-circle text-xl"></i>
                </div>
            </div>

            <!-- 4. Total Recaudado -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">Total Recaudado</span>
                    <span class="text-xl font-black text-surface-900 dark:text-surface-0 mt-0.5 block truncate">
                        Bs. {{ formatMonto(metricasUaf.montoTotalRecaudado) }}
                    </span>
                    <span class="text-[0.72rem] text-surface-500">en depósitos registrados</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-500/20">
                    <i class="pi pi-money-bill text-xl"></i>
                </div>
            </div>
        </div>

        <!-- TABLA PRINCIPAL DE BANDEJA FINANCIERA UAF -->
        <div class="card p-0 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-sm overflow-hidden">
            <!-- Header de la Bandeja -->
            <div class="p-4 sm:p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 border-b border-surface-200 dark:border-surface-800 bg-surface-50/50 dark:bg-surface-800/30">
                <div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold">
                            <i class="pi pi-receipt text-sm"></i>
                        </div>
                        <h1 class="text-xl font-black text-surface-900 dark:text-surface-0 tracking-tight m-0">
                            Bandeja Financiera (UAF)
                        </h1>
                    </div>
                    <p class="text-xs text-surface-500 dark:text-surface-400 mt-1 mb-0">
                        Auditoría de comprobantes bancarios, validación de vouchers de garantía y facturación C-21.
                    </p>
                </div>

                <!-- Buscador y Filtros -->
                <div class="flex items-center gap-2.5 w-full md:w-auto">
                    <IconField iconPosition="left" class="w-full sm:w-64">
                        <InputIcon class="pi pi-search text-xs" />
                        <InputText v-model="filtroBusqueda" placeholder="Buscar expediente, cliente o NIT..." class="w-full text-xs !py-1.5" />
                    </IconField>
                    <Button icon="pi pi-refresh" text rounded severity="secondary" @click="cargarCotizaciones" :loading="cargando" v-tooltip.top="'Actualizar lista'" />
                </div>
            </div>

            <!-- DataTable Especializada UAF -->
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
                        <i class="pi pi-inbox text-4xl mb-2 text-surface-300 dark:text-surface-600 block"></i>
                        <p class="font-bold text-sm">No hay expedientes financieros pendientes de verificación.</p>
                        <p class="text-xs">Los expedientes con pagos de garantía o alquiler aparecerán automáticamente en esta bandeja.</p>
                    </div>
                </template>

                <!-- 1. Código y Fecha -->
                <Column field="codigo" header="Expediente" sortable style="min-width: 140px">
                    <template #body="{ data }">
                        <div class="font-black text-xs text-surface-900 dark:text-surface-0 tracking-tight">
                            {{ data.codigo }}
                        </div>
                        <div class="text-[0.7rem] text-surface-500 mt-0.5">
                            {{ formatFecha(data.created_at) }}
                        </div>
                    </template>
                </Column>

                <!-- 2. Solicitante y NIT -->
                <Column header="Cliente / Solicitante" sortable field="clientes" style="min-width: 200px">
                    <template #body="{ data }">
                        <div class="font-bold text-xs text-surface-900 dark:text-surface-100">
                            {{ getClientePrincipal(data) }}
                        </div>
                        <div class="text-[0.7rem] text-surface-500 mt-0.5 flex items-center gap-1.5">
                            <span class="font-mono font-medium">NIT/CI: {{ getNitCliente(data) }}</span>
                        </div>
                    </template>
                </Column>

                <!-- 3. Evento y Fechas -->
                <Column header="Evento y Recinto" style="min-width: 180px">
                    <template #body="{ data }">
                        <div class="text-xs font-semibold text-surface-800 dark:text-surface-200 truncate max-w-xs">
                            {{ data.descripcion }}
                        </div>
                        <div class="text-[0.68rem] text-surface-500 mt-0.5">
                            {{ formatFechaCorta(data.fecha_ini) }} &rarr; {{ formatFechaCorta(data.fecha_fin) }}
                        </div>
                    </template>
                </Column>

                <!-- 4. Importes Financieros -->
                <Column header="Monto Total" sortable field="monto_total" style="min-width: 130px">
                    <template #body="{ data }">
                        <div class="font-extrabold text-xs text-surface-900 dark:text-surface-0">
                            Bs. {{ formatMonto(data.monto_total) }}
                        </div>
                        <div class="text-[0.68rem] text-surface-500">
                            Pagado: Bs. {{ formatMonto(data.monto_total_pagado || 0) }}
                        </div>
                    </template>
                </Column>

                <!-- 5. Vouchers y Pagos Registrados -->
                <Column header="Comprobantes / Vouchers" style="min-width: 190px">
                    <template #body="{ data }">
                        <div v-if="data.pagos && data.pagos.length > 0" class="flex flex-col gap-1">
                            <div v-for="pago in data.pagos" :key="pago.id" class="flex items-center gap-1.5 flex-wrap">
                                <Tag
                                    :severity="pago.estado === 'verificado' ? 'success' : (pago.estado === 'rechazado' ? 'danger' : 'warn')"
                                    :value="pago.estado === 'verificado' ? 'Validado' : (pago.estado === 'rechazado' ? 'Rechazado' : 'Por Validar')"
                                    class="text-[0.62rem] !py-0.5 !px-1.5 font-bold uppercase"
                                />
                                <span class="font-mono text-[0.7rem] font-bold text-surface-700 dark:text-surface-300">
                                    Bs. {{ formatMonto(pago.monto_pagado) }}
                                </span>
                                <span v-if="pago.nro_comprobante" class="text-[0.65rem] text-surface-400">
                                    #{{ pago.nro_comprobante }}
                                </span>
                            </div>
                        </div>
                        <div v-else class="text-[0.7rem] text-surface-400 italic">
                            Sin comprobantes subidos
                        </div>
                    </template>
                </Column>

                <!-- 6. Estado del Expediente -->
                <Column header="Etapa del Flujo" style="min-width: 140px">
                    <template #body="{ data }">
                        <Tag
                            :severity="getEtapaSeverity(data.paso)"
                            :value="getEtapaNombre(data.paso)"
                            class="text-xs !py-0.5 !px-2 font-bold uppercase tracking-tight"
                        />
                    </template>
                </Column>

                <!-- 7. Acciones UAF -->
                <Column header="Auditoría" class="text-right w-28">
                    <template #body="{ data }">
                        <Button
                            icon="pi pi-external-link"
                            label="Revisar"
                            size="small"
                            severity="primary"
                            class="!py-1 !px-2.5 text-xs font-bold"
                            @click="abrirDetalleUaf(data.id)"
                            v-tooltip.top="'Gestionar pagos, validar vouchers y emitir C-21'"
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
        const res = await cotizacionServices.listar({ scope: 'uaf' });
        cotizaciones.value = res.data || [];
    } catch (e) {
        console.error('Error al cargar bandeja UAF:', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudieron cargar los expedientes de la bandeja UAF.',
            life: 4000
        });
    } finally {
        cargando.value = false;
    }
};

// Métricas de la Bandeja Financiera
const metricasUaf = computed(() => {
    const total = cotizaciones.value.length;
    let vouchersPendientes = 0;
    let vouchersValidados = 0;
    let montoTotalRecaudado = 0;

    cotizaciones.value.forEach(c => {
        if (c.pagos && Array.isArray(c.pagos)) {
            c.pagos.forEach(p => {
                if (p.estado === 'pendiente') vouchersPendientes++;
                if (p.estado === 'verificado') {
                    vouchersValidados++;
                    montoTotalRecaudado += parseFloat(p.monto_pagado || 0);
                }
            });
        }
    });

    return {
        total,
        vouchersPendientes,
        vouchersValidados,
        montoTotalRecaudado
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

const formatMonto = (m) => {
    const val = parseFloat(m);
    if (isNaN(val)) return '0.00';
    return val.toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

const formatFecha = (f) => {
    if (!f) return '-';
    return new Date(f).toLocaleDateString('es-BO', { day: '2-digit', month: '2-digit', year: 'numeric' });
};

const formatFechaCorta = (f) => {
    if (!f) return '-';
    const parts = f.split('T')[0].split('-');
    if (parts.length === 3) return `${parts[2]}/${parts[1]}`;
    return f;
};

const getEtapaNombre = (paso) => {
    const etapas = {
        1: 'Solicitud',
        2: 'Garantía / Voucher',
        3: 'Admisión UAF',
        4: 'Reserva 50%',
        5: 'Facturación C21',
        6: 'Revisión Legal',
        7: 'Contrato Final'
    };
    return etapas[paso] || `Paso ${paso}`;
};

const getEtapaSeverity = (paso) => {
    if (paso >= 5) return 'success';
    if (paso >= 3) return 'info';
    return 'warn';
};

const abrirDetalleUaf = (id) => {
    router.push(`/admin/cotizacion/${id}`);
};
</script>
