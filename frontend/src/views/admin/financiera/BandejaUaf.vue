<template>
    <div class="flex flex-col gap-4">

        <!-- MÉTRICAS DE LA BANDEJA -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <button
                type="button"
                class="p-4 text-left bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-xl shadow-xs flex items-center justify-between gap-3 transition-colors hover:border-primary"
                @click="filtroEstado = 'en_uaf'"
            >
                <div class="min-w-0">
                    <span class="text-xs font-bold uppercase tracking-wide text-surface-600 dark:text-surface-400 block">En verificación UAF</span>
                    <span class="text-2xl font-black text-surface-900 dark:text-surface-0 block mt-0.5">{{ metricas.enUaf }}</span>
                    <span class="text-sm text-surface-500 dark:text-surface-400">expedientes en Paso 2</span>
                </div>
                <div class="w-11 h-11 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i class="pi pi-inbox text-lg"></i>
                </div>
            </button>

            <button
                type="button"
                class="p-4 text-left bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-xl shadow-xs flex items-center justify-between gap-3 transition-colors hover:border-primary"
                @click="filtroEstado = 'por_validar'"
            >
                <div class="min-w-0">
                    <span class="text-xs font-bold uppercase tracking-wide text-surface-600 dark:text-surface-400 block">Vouchers por validar</span>
                    <span class="text-2xl font-black text-amber-600 dark:text-amber-400 block mt-0.5">{{ metricas.vouchersPendientes }}</span>
                    <span class="text-sm text-surface-500 dark:text-surface-400">depósitos pendientes de revisión</span>
                </div>
                <div class="w-11 h-11 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <i class="pi pi-hourglass text-lg"></i>
                </div>
            </button>

            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-xl shadow-xs flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-xs font-bold uppercase tracking-wide text-surface-600 dark:text-surface-400 block">Vouchers validados</span>
                    <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400 block mt-0.5">{{ metricas.vouchersValidados }}</span>
                    <span class="text-sm text-surface-500 dark:text-surface-400">depósitos confirmados en cuenta</span>
                </div>
                <div class="w-11 h-11 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="pi pi-check-circle text-lg"></i>
                </div>
            </div>

            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-xl shadow-xs flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-xs font-bold uppercase tracking-wide text-surface-600 dark:text-surface-400 block">Total recaudado</span>
                    <span class="text-xl font-black text-surface-900 dark:text-surface-0 block mt-0.5 truncate">Bs {{ formatMoneda(metricas.montoRecaudado) }}</span>
                    <span class="text-sm text-surface-500 dark:text-surface-400">en depósitos validados</span>
                </div>
                <div class="w-11 h-11 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i class="pi pi-wallet text-lg"></i>
                </div>
            </div>
        </div>

        <!-- TABLA PRINCIPAL -->
        <div class="card p-0 overflow-hidden shadow-sm border border-surface-200 dark:border-surface-700 rounded-xl">
            <div class="p-5 bg-surface-0 dark:bg-surface-900 border-b border-surface-200 dark:border-surface-700 flex flex-col gap-4">
                <div class="flex flex-col md:flex-row justify-between md:items-center gap-3">
                    <div>
                        <h1 class="!text-xl font-bold text-surface-900 dark:text-surface-0 !m-0">Bandeja Financiera (UAF)</h1>
                        <p class="text-sm text-surface-500 dark:text-surface-400 mt-0.5 m-0">
                            Validación de vouchers bancarios y carga de C31 y Factura de los expedientes enviados por Comercial.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 w-full md:w-auto">
                        <IconField class="w-full md:w-80">
                            <InputIcon class="pi pi-search" />
                            <InputText v-model="filtroBusqueda" placeholder="Buscar por código, cliente, NIT o evento" class="w-full" />
                        </IconField>
                        <Button
                            icon="pi pi-refresh"
                            severity="secondary"
                            outlined
                            :loading="cargando"
                            v-tooltip.top="'Actualizar lista'"
                            @click="cargarCotizaciones"
                        />
                    </div>
                </div>

                <SelectButton
                    v-model="filtroEstado"
                    :options="opcionesFiltro"
                    optionLabel="label"
                    optionValue="value"
                    :allowEmpty="false"
                    class="flex-wrap"
                />
            </div>

            <DataTable
                :value="cotizacionesFiltradas"
                :loading="cargando"
                paginator
                :rows="10"
                :rowsPerPageOptions="[10, 20, 50]"
                dataKey="id"
                stripedRows
                scrollable
                class="text-sm"
            >
                <template #empty>
                    <div class="py-10 text-center">
                        <i class="pi pi-inbox text-3xl text-surface-300 dark:text-surface-600 block mb-2"></i>
                        <p class="font-bold text-sm text-surface-700 dark:text-surface-300 m-0">No hay expedientes en este filtro.</p>
                        <p class="text-sm text-surface-500 m-0 mt-1">Los expedientes enviados por Comercial a UAF aparecen aquí automáticamente.</p>
                    </div>
                </template>

                <Column field="codigo" header="Expediente" sortable style="min-width: 9rem">
                    <template #body="{ data }">
                        <span class="text-xs font-bold tracking-wide text-surface-900 dark:text-surface-0 block">{{ data.codigo }}</span>
                        <span class="text-xs font-semibold text-surface-500 dark:text-surface-400">{{ formatFechaCorta(data.created_at) }}</span>
                    </template>
                </Column>

                <Column header="Cliente" sortField="_cliente" sortable style="min-width: 13rem">
                    <template #body="{ data }">
                        <span class="text-sm font-semibold text-surface-900 dark:text-surface-0 block">{{ data._cliente }}</span>
                        <span class="text-xs font-semibold text-surface-500 dark:text-surface-400">NIT/CI {{ data._nit }}</span>
                    </template>
                </Column>

                <Column header="Evento" style="min-width: 15rem">
                    <template #body="{ data }">
                        <span class="text-sm font-semibold text-surface-800 dark:text-surface-200 block truncate max-w-[18rem]" :title="data._evento">
                            {{ data._evento }}
                        </span>
                        <span class="text-xs font-semibold text-surface-500 dark:text-surface-400 flex items-center gap-1">
                            <i class="pi pi-calendar text-xs"></i>
                            {{ formatFechaCorta(data.fecha_ini) }} – {{ formatFechaCorta(data.fecha_fin) }}
                        </span>
                        <span v-if="data._espacios" class="text-xs font-semibold text-surface-500 dark:text-surface-400 flex items-center gap-1 truncate max-w-[18rem]" :title="data._espacios">
                            <i class="pi pi-map-marker text-xs"></i>
                            {{ data._espacios }}
                        </span>
                    </template>
                </Column>

                <Column header="Monto y avance" field="monto_total" sortable style="min-width: 11rem">
                    <template #body="{ data }">
                        <span class="text-sm font-bold text-surface-900 dark:text-surface-0 block">Bs {{ formatMoneda(data.monto_total) }}</span>
                        <ProgressBar :value="data._porcentajePagado" :showValue="false" class="!h-1.5 my-1.5" />
                        <span class="text-xs font-semibold text-surface-500 dark:text-surface-400">
                            Validado Bs {{ formatMoneda(data.monto_total_pagado) }} ({{ data._porcentajePagado }}%)
                        </span>
                    </template>
                </Column>

                <Column header="Vouchers" style="min-width: 15rem">
                    <template #body="{ data }">
                        <div v-if="data.pagos?.length" class="flex flex-col gap-1.5">
                            <div v-for="pago in data.pagos" :key="pago.id" class="flex items-center gap-2">
                                <Tag :severity="presentacionEstadoPago(pago).severity" :value="presentacionEstadoPago(pago).label" class="shrink-0" />
                                <div class="min-w-0 leading-tight">
                                    <span class="text-sm font-semibold text-surface-800 dark:text-surface-200 block">
                                        Bs {{ formatMoneda(pago.monto_pagado) }}
                                        <span class="text-xs font-semibold text-surface-500 dark:text-surface-400">· {{ pago.tipo_pago?.nombre || 'Pago' }} · cuota {{ pago.nro_cuota }}</span>
                                    </span>
                                    <span class="text-xs font-semibold text-surface-500 dark:text-surface-400 truncate block">
                                        {{ pago.banco?.nombre || 'Banco' }} · Nº {{ pago.nro_comprobante || '-' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <span v-else class="text-sm text-surface-500 italic">Sin vouchers registrados</span>
                    </template>
                </Column>

                <Column header="Etapa" sortField="estado.orden" sortable style="min-width: 12rem">
                    <template #body="{ data }">
                        <Tag :severity="obtenerEstado(data).severity" :value="`${obtenerEstado(data).orden}. ${obtenerEstado(data).label}`" />
                    </template>
                </Column>

                <Column header="" style="width: 7rem" frozen alignFrozen="right">
                    <template #body="{ data }">
                        <Button
                            v-if="data._requiereAccion"
                            label="Validar"
                            icon="pi pi-check-square"
                            size="small"
                            v-tooltip.left="'Validar vouchers y cargar C31 y Factura'"
                            @click="abrirExpediente(data.id)"
                        />
                        <Button
                            v-else
                            label="Ver"
                            icon="pi pi-eye"
                            size="small"
                            severity="secondary"
                            outlined
                            @click="abrirExpediente(data.id)"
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
import {
    obtenerEstado,
    enEstado,
    alcanzoEstado,
    ESTADO,
    REVISIONES_UAF,
    ESTADO_PAGO,
    pagoEn,
    presentacionEstadoPago,
    obtenerNombreClientePrincipal,
    obtenerNombresEspacios,
    formatMoneda,
    formatFechaCorta
} from '@/utils/cotizacionProcesos';

const router = useRouter();
const toast = useToast();

const cargando = ref(false);
const cotizaciones = ref([]);
const filtroBusqueda = ref('');
const filtroEstado = ref('en_uaf');

const nitCliente = (c) => {
    const principal = c.clientes?.find((cl) => cl.tipo_cliente_id === 1) || c.clientes?.[0];
    return principal?.ci_nit || '-';
};

// Campos derivados una sola vez por carga para búsqueda, orden y presentación
const filas = computed(() =>
    cotizaciones.value.map((c) => {
        const total = Number(c.monto_total || 0);
        const pagado = Number(c.monto_total_pagado || 0);
        const pendientes = (c.pagos || []).filter((p) => pagoEn(p, ESTADO_PAGO.PENDIENTE)).length;
        return {
            ...c,
            _cliente: obtenerNombreClientePrincipal(c),
            _nit: nitCliente(c),
            _evento: c.nombre_evento || c.descripcion || 'Sin nombre de evento',
            _espacios: obtenerNombresEspacios(c).join(', '),
            _porcentajePagado: total > 0 ? Math.min(100, Math.round((pagado / total) * 100)) : 0,
            _pendientes: pendientes,
            // En alguna revisión de UAF (Verificación UAF o Liquidación)
            _requiereAccion: Object.keys(REVISIONES_UAF).some((etapa) => enEstado(c, etapa))
        };
    })
);

const metricas = computed(() => {
    let vouchersPendientes = 0;
    let vouchersValidados = 0;
    let montoRecaudado = 0;
    filas.value.forEach((c) => {
        (c.pagos || []).forEach((p) => {
            if (pagoEn(p, ESTADO_PAGO.PENDIENTE)) vouchersPendientes++;
            if (pagoEn(p, ESTADO_PAGO.VERIFICADO)) {
                vouchersValidados++;
                montoRecaudado += Number(p.monto_pagado || 0);
            }
        });
    });
    return {
        enUaf: filas.value.filter((c) => c._requiereAccion).length,
        vouchersPendientes,
        vouchersValidados,
        montoRecaudado
    };
});

const FILTROS = {
    en_uaf: (c) => c._requiereAccion,
    por_validar: (c) => c._pendientes > 0,
    devueltos: (c) => !c._requiereAccion && alcanzoEstado(c, REVISIONES_UAF[ESTADO.VERIFICACION_UAF].devuelveA),
    todos: () => true
};

const opcionesFiltro = computed(() => [
    { value: 'en_uaf', label: `En UAF (${filas.value.filter(FILTROS.en_uaf).length})` },
    { value: 'por_validar', label: `Con vouchers por validar (${filas.value.filter(FILTROS.por_validar).length})` },
    { value: 'devueltos', label: `Devueltos a Comercial (${filas.value.filter(FILTROS.devueltos).length})` },
    { value: 'todos', label: `Todos (${filas.value.length})` }
]);

// Primero lo que requiere acción de UAF y con más vouchers pendientes
const cotizacionesFiltradas = computed(() => {
    const q = filtroBusqueda.value.trim().toLowerCase();
    return filas.value
        .filter(FILTROS[filtroEstado.value])
        .filter((c) => !q || [c.codigo, c._cliente, c._nit, c._evento].some((v) => (v || '').toLowerCase().includes(q)))
        .sort((a, b) => Number(b._requiereAccion) - Number(a._requiereAccion) || b._pendientes - a._pendientes);
});

const cargarCotizaciones = async () => {
    cargando.value = true;
    try {
        const res = await cotizacionServices.listar({ scope: 'uaf' });
        cotizaciones.value = res.data || [];
    } catch (e) {
        console.error('Error al cargar bandeja UAF:', e);
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los expedientes de la bandeja UAF.', life: 4000 });
    } finally {
        cargando.value = false;
    }
};

const abrirExpediente = (id) => {
    router.push(`/admin/cotizacion/${id}`);
};

onMounted(cargarCotizaciones);
</script>
