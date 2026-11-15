<script setup>
import { ref, onMounted, computed, watch } from 'vue';
import bitacoraServices from '@/services/bitacora.services';
import usuarioServices from '@/services/usuario.services';
import ModalDetalleBitacora from '@/components/bitacora/ModalDetalleBitacora.vue';
import { useToast } from 'primevue/usetoast';

const toast = useToast();

// Pestaña activa: 'eventos' | 'sesiones'
const pestanaActiva = ref('eventos');

// Estado de Carga y Datos
const loading = ref(false);
const bitacoras = ref([]);
const totalRegistros = ref(0);
const paginaActual = ref(1);
const filasPorPagina = ref(15);

// Sesiones
const sesiones = ref([]);
const totalSesiones = ref(0);
const loadingSesiones = ref(false);

// Usuarios para filtro
const listaUsuarios = ref([]);

// Filtros reactivos para Eventos
const filtros = ref({
    tabla: null,
    accion: null,
    user_id: null,
    fecha_desde: null,
    fecha_hasta: null
});

// Modal Inspector
const modalDetalleVisible = ref(false);
const registroSeleccionado = ref(null);

// Opciones de Tablas
const opcionesTablas = [
    { label: 'Todas las tablas', value: null },
    { label: 'Cotizaciones', value: 'cotizaciones' },
    { label: 'Responsables de Cotización', value: 'cotizacion_cliente' },
    { label: 'Clientes e Instituciones', value: 'clientes' },
    { label: 'Gestión de Pagos', value: 'pagos' },
    { label: 'Reservas de Espacios', value: 'reservas' }
];

// Opciones de Acciones
const opcionesAcciones = [
    { label: 'Todas las acciones', value: null },
    { label: 'Creación (INSERT)', value: 'INSERT' },
    { label: 'Modificación (UPDATE)', value: 'UPDATE' },
    { label: 'Eliminación (DELETE)', value: 'DELETE' }
];

onMounted(async () => {
    await cargarUsuariosFiltro();
    await cargarEventos();
});

// Cargar usuarios para el selector de filtro
async function cargarUsuariosFiltro() {
    try {
        const res = await usuarioServices.listar();
        const users = res.data?.data || res.data || [];
        listaUsuarios.value = [
            { id: null, name: 'Todos los operadores' },
            ...users.map(u => ({ id: u.id, name: `${u.name} (@${u.username})` }))
        ];
    } catch {
        listaUsuarios.value = [{ id: null, name: 'Todos los operadores' }];
    }
}

// Cargar Eventos de Bitácora
async function cargarEventos(page = 1) {
    loading.value = true;
    try {
        const params = {
            page,
            per_page: filasPorPagina.value
        };

        if (filtros.value.tabla) params.tabla = filtros.value.tabla;
        if (filtros.value.accion) params.accion = filtros.value.accion;
        if (filtros.value.user_id) params.user_id = filtros.value.user_id;

        if (filtros.value.fecha_desde) {
            params.fecha_desde = formatearFechaParam(filtros.value.fecha_desde);
        }
        if (filtros.value.fecha_hasta) {
            params.fecha_hasta = formatearFechaParam(filtros.value.fecha_hasta);
        }

        const res = await bitacoraServices.listar(params);
        const data = res.data || {};
        bitacoras.value = data.data || [];
        totalRegistros.value = data.total || 0;
        paginaActual.value = data.current_page || page;
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: e.response?.data?.message || 'No se pudieron cargar los registros de auditoría.',
            life: 3500
        });
    } finally {
        loading.value = false;
    }
}

// Cargar Sesiones de Usuario
async function cargarSesiones(page = 1) {
    loadingSesiones.value = true;
    try {
        const params = {
            page,
            per_page: filasPorPagina.value
        };
        const res = await bitacoraServices.listarSesiones(params);
        const data = res.data || {};
        sesiones.value = data.data || [];
        totalSesiones.value = data.total || 0;
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: e.response?.data?.message || 'No se pudieron cargar las sesiones de usuario.',
            life: 3500
        });
    } finally {
        loadingSesiones.value = false;
    }
}

// Watcher de Pestaña
watch(pestanaActiva, (nueva) => {
    if (nueva === 'eventos') {
        cargarEventos(1);
    } else {
        cargarSesiones(1);
    }
});

const onPageChange = (event) => {
    const nuevaPagina = (event.page || 0) + 1;
    filasPorPagina.value = event.rows || 15;
    if (pestanaActiva.value === 'eventos') {
        cargarEventos(nuevaPagina);
    } else {
        cargarSesiones(nuevaPagina);
    }
};

const limpiarFiltros = () => {
    filtros.value = {
        tabla: null,
        accion: null,
        user_id: null,
        fecha_desde: null,
        fecha_hasta: null
    };
    cargarEventos(1);
};

const abrirInspeccion = (registro) => {
    registroSeleccionado.value = registro;
    modalDetalleVisible.value = true;
};

// Formato de fechas para el backend (YYYY-MM-DD)
function formatearFechaParam(f) {
    if (!f) return null;
    if (typeof f === 'string') return f.split('T')[0];
    const anio = f.getFullYear();
    const mes = String(f.getMonth() + 1).padStart(2, '0');
    const dia = String(f.getDate()).padStart(2, '0');
    return `${anio}-${mes}-${dia}`;
}

// Formatear fecha legible para la tabla
function formatFechaVisual(fechaStr) {
    if (!fechaStr) return '-';
    const d = new Date(fechaStr);
    if (isNaN(d.getTime())) return fechaStr;
    return d.toLocaleString('es-BO', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
}

function formatTabla(tabla) {
    const mapa = {
        cotizaciones: 'Cotizaciones',
        cotizacion_cliente: 'Responsables de Cotización',
        clientes: 'Directorio de Clientes',
        pagos: 'Gestión de Pagos',
        reservas: 'Reservas de Espacios'
    };
    return mapa[tabla] || tabla || 'Registro';
}

function getAccionSeverity(accion) {
    switch (accion) {
        case 'INSERT':
            return 'success';
        case 'UPDATE':
            return 'info';
        case 'DELETE':
            return 'danger';
        default:
            return 'secondary';
    }
}
</script>

<template>
    <div class="card p-0 overflow-hidden shadow-sm border border-surface-200 dark:border-surface-700 rounded-xl bg-white dark:bg-surface-900">
        <!-- Encabezado Institucional Oficial -->
        <div class="p-4 sm:p-5 border-b border-surface-200 dark:border-surface-700 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-primary-500/10 text-primary-600 dark:bg-primary-500/20 dark:text-primary-400 flex items-center justify-center text-xl border border-primary-500/20 shrink-0">
                        <i class="pi pi-shield"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-surface-900 dark:text-surface-0 m-0">Bitácora y Auditoría del Sistema</h1>
                        <p class="text-xs text-surface-500 mt-0.5 m-0">
                            Registro forense inmutable de operaciones sobre cotizaciones, clientes, pagos y reservas.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <Button
                        label="Recargar"
                        icon="pi pi-refresh"
                        severity="secondary"
                        outlined
                        size="small"
                        :loading="loading || loadingSesiones"
                        @click="pestanaActiva === 'eventos' ? cargarEventos(paginaActual) : cargarSesiones(1)"
                    />
                    <Button
                        v-if="pestanaActiva === 'eventos'"
                        label="Limpiar Filtros"
                        icon="pi pi-filter-slash"
                        severity="secondary"
                        text
                        size="small"
                        @click="limpiarFiltros"
                    />
                </div>
            </div>

            <!-- Selector de Pestañas: Eventos vs Sesiones -->
            <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-800">
                <Button
                    label="Eventos de Auditoría (Triggers)"
                    icon="pi pi-database"
                    size="small"
                    :outlined="pestanaActiva !== 'eventos'"
                    :severity="pestanaActiva === 'eventos' ? 'primary' : 'secondary'"
                    @click="pestanaActiva = 'eventos'"
                />
                <Button
                    label="Sesiones de Usuario"
                    icon="pi pi-users"
                    size="small"
                    :outlined="pestanaActiva !== 'sesiones'"
                    :severity="pestanaActiva === 'sesiones' ? 'primary' : 'secondary'"
                    @click="pestanaActiva = 'sesiones'"
                />
            </div>

            <!-- Barra de Filtros (Solo activa para Eventos) -->
            <div v-if="pestanaActiva === 'eventos'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 pt-2">
                <div>
                    <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1">Módulo / Tabla</label>
                    <Select
                        v-model="filtros.tabla"
                        :options="opcionesTablas"
                        optionLabel="label"
                        optionValue="value"
                        placeholder="Todas las tablas"
                        class="w-full text-xs"
                        @change="cargarEventos(1)"
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1">Acción</label>
                    <Select
                        v-model="filtros.accion"
                        :options="opcionesAcciones"
                        optionLabel="label"
                        optionValue="value"
                        placeholder="Todas las acciones"
                        class="w-full text-xs"
                        @change="cargarEventos(1)"
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1">Operador</label>
                    <Select
                        v-model="filtros.user_id"
                        :options="listaUsuarios"
                        optionLabel="name"
                        optionValue="id"
                        placeholder="Todos los operadores"
                        class="w-full text-xs"
                        @change="cargarEventos(1)"
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1">Desde Fecha</label>
                    <DatePicker
                        v-model="filtros.fecha_desde"
                        dateFormat="dd/mm/yy"
                        showIcon
                        placeholder="dd/mm/aaaa"
                        class="w-full text-xs"
                        @update:model-value="cargarEventos(1)"
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1">Hasta Fecha</label>
                    <DatePicker
                        v-model="filtros.fecha_hasta"
                        dateFormat="dd/mm/yy"
                        showIcon
                        placeholder="dd/mm/aaaa"
                        class="w-full text-xs"
                        @update:model-value="cargarEventos(1)"
                    />
                </div>
            </div>
        </div>

        <!-- 1. TABLA DE EVENTOS DE AUDITORÍA -->
        <div v-if="pestanaActiva === 'eventos'">
            <DataTable
                :value="bitacoras"
                lazy
                paginator
                :first="(paginaActual - 1) * filasPorPagina"
                :rows="filasPorPagina"
                :totalRecords="totalRegistros"
                :rowsPerPageOptions="[15, 30, 50]"
                :loading="loading"
                stripedRows
                responsiveLayout="scroll"
                class="border-0"
                @page="onPageChange"
            >
                <template #empty>
                    <div class="text-center py-8 text-surface-500 text-xs">
                        No se encontraron registros de auditoría que coincidan con los filtros aplicados.
                    </div>
                </template>

                <!-- Fecha y Hora -->
                <Column header="Fecha y Hora" style="min-width: 170px">
                    <template #body="{ data }">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-clock text-surface-400 text-xs"></i>
                            <span class="text-xs font-bold text-surface-900 dark:text-surface-0">
                                {{ formatFechaVisual(data.created_at) }}
                            </span>
                        </div>
                    </template>
                </Column>

                <!-- Módulo / Tabla -->
                <Column header="Módulo / Recurso" style="min-width: 180px">
                    <template #body="{ data }">
                        <div>
                            <span class="text-xs font-bold text-surface-900 dark:text-surface-0 block">
                                {{ formatTabla(data.tabla) }}
                            </span>
                            <span class="text-xs text-surface-500 block">
                                Tabla: {{ data.tabla }} (ID #{{ data.registro_id }})
                            </span>
                        </div>
                    </template>
                </Column>

                <!-- Acción (INSERT / UPDATE / DELETE) -->
                <Column header="Operación" style="min-width: 120px">
                    <template #body="{ data }">
                        <Tag
                            :value="data.accion"
                            :severity="getAccionSeverity(data.accion)"
                            class="text-xs font-bold"
                        />
                    </template>
                </Column>

                <!-- Operador del Sistema -->
                <Column header="Operador Responsable" style="min-width: 220px">
                    <template #body="{ data }">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-primary-50 dark:bg-primary-950 text-primary-700 dark:text-primary-300 flex items-center justify-center font-bold text-xs shrink-0">
                                {{ data.user?.name?.charAt(0) || 'S' }}
                            </div>
                            <div class="min-w-0">
                                <span class="text-xs font-bold text-surface-900 dark:text-surface-0 block truncate">
                                    {{ data.user?.name || 'Sistema / Interno' }}
                                </span>
                                <span class="text-xs text-surface-500 block truncate">
                                    {{ data.user ? '@' + data.user.username : 'ID: ' + (data.user_id || 'N/A') }}
                                </span>
                            </div>
                        </div>
                    </template>
                </Column>

                <!-- Origen (IP y Sesión) -->
                <Column header="Conexión" style="min-width: 150px">
                    <template #body="{ data }">
                        <div class="space-y-0.5 text-xs">
                            <span class="font-bold text-surface-700 dark:text-surface-300 block">
                                IP: {{ data.ip_address || '127.0.0.1' }}
                            </span>
                            <span class="text-surface-500 block">
                                {{ data.sesion_id ? 'Sesión #' + data.sesion_id : 'Sin sesión web' }}
                            </span>
                        </div>
                    </template>
                </Column>

                <!-- Acciones / Inspector -->
                <Column header="Inspección" style="width: 110px" alignFrozen="right">
                    <template #body="{ data }">
                        <Button
                            icon="pi pi-search"
                            label="Revisar"
                            size="small"
                            severity="secondary"
                            outlined
                            class="text-xs py-1 px-2.5"
                            title="Inspeccionar diferencias de datos"
                            @click="abrirInspeccion(data)"
                        />
                    </template>
                </Column>
            </DataTable>
        </div>

        <!-- 2. TABLA DE SESIONES DE USUARIO -->
        <div v-else>
            <DataTable
                :value="sesiones"
                lazy
                paginator
                :first="(paginaActual - 1) * filasPorPagina"
                :rows="filasPorPagina"
                :totalRecords="totalSesiones"
                :rowsPerPageOptions="[15, 30, 50]"
                :loading="loadingSesiones"
                stripedRows
                responsiveLayout="scroll"
                class="border-0"
                @page="onPageChange"
            >
                <template #empty>
                    <div class="text-center py-8 text-surface-500 text-xs">
                        No hay sesiones registradas en el historial.
                    </div>
                </template>

                <!-- Usuario -->
                <Column header="Usuario / Operador" style="min-width: 220px">
                    <template #body="{ data }">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-surface-100 dark:bg-surface-800 text-surface-700 dark:text-surface-300 flex items-center justify-center font-bold text-xs shrink-0">
                                {{ data.user?.name?.charAt(0) || 'U' }}
                            </div>
                            <div class="min-w-0">
                                <span class="text-xs font-bold text-surface-900 dark:text-surface-0 block truncate">
                                    {{ data.user?.name || 'Usuario #' + data.user_id }}
                                </span>
                                <span class="text-xs text-surface-500 block truncate">
                                    {{ data.user?.email || ('@' + data.user?.username) }}
                                </span>
                            </div>
                        </div>
                    </template>
                </Column>

                <!-- Estado de Sesión -->
                <Column header="Estado" style="min-width: 130px">
                    <template #body="{ data }">
                        <Tag
                            :value="data.activa ? 'Sesión Activa' : 'Finalizada'"
                            :severity="data.activa ? 'success' : 'secondary'"
                            class="text-xs font-bold"
                        />
                    </template>
                </Column>

                <!-- IP y Navegador -->
                <Column header="Origen y Navegador" style="min-width: 260px">
                    <template #body="{ data }">
                        <div class="space-y-0.5 text-xs">
                            <span class="font-bold text-surface-900 dark:text-surface-0 block">
                                IP: {{ data.ip_address || 'Desconocida' }}
                            </span>
                            <span class="text-surface-500 block truncate max-w-xs" :title="data.user_agent">
                                {{ data.user_agent || 'Cliente HTTP' }}
                            </span>
                        </div>
                    </template>
                </Column>

                <!-- Horario de Inicio -->
                <Column header="Inicio de Sesión" style="min-width: 170px">
                    <template #body="{ data }">
                        <span class="text-xs font-bold text-surface-900 dark:text-surface-0">
                            {{ formatFechaVisual(data.login_at) }}
                        </span>
                    </template>
                </Column>

                <!-- Última Actividad -->
                <Column header="Última Actividad" style="min-width: 170px">
                    <template #body="{ data }">
                        <span class="text-xs text-surface-600 dark:text-surface-400">
                            {{ formatFechaVisual(data.last_activity_at) }}
                        </span>
                    </template>
                </Column>

                <!-- Cierre de Sesión -->
                <Column header="Cierre de Sesión" style="min-width: 170px">
                    <template #body="{ data }">
                        <span v-if="data.logout_at" class="text-xs text-surface-600 dark:text-surface-400">
                            {{ formatFechaVisual(data.logout_at) }}
                        </span>
                        <span v-else class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold">
                            En curso
                        </span>
                    </template>
                </Column>
            </DataTable>
        </div>

        <!-- Modal Inspector de Cambios -->
        <ModalDetalleBitacora
            v-model:visible="modalDetalleVisible"
            :registro="registroSeleccionado"
        />
    </div>
</template>
