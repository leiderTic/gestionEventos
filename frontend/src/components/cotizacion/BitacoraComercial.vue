<template>
    <div class="bg-surface-0 dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-800 shadow-xs overflow-hidden mt-8">
        <!-- ENCABEZADO -->
        <div class="px-5 py-4 border-b border-surface-200 dark:border-surface-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3 bg-surface-50/50 dark:bg-surface-900/60">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i class="pi pi-comments text-base"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0 leading-tight">Bitácora Comercial</h3>
                        <Badge :value="totalRegistros" severity="secondary" />
                    </div>
                    <p class="text-xs text-surface-500 dark:text-surface-400 m-0 mt-0.5 font-medium">
                        Quién se comunicó con el solicitante, cuándo y por qué canal.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Button
                    v-if="canEditar"
                    label="Nueva Interacción"
                    icon="pi pi-plus"
                    size="small"
                    class="font-bold text-xs shrink-0"
                    @click="abrirModal"
                />
            </div>
        </div>

        <!-- CONTENIDO: LÍNEA DE TIEMPO + RESUMEN -->
        <div class="p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div :class="totalRegistros > 0 ? 'lg:col-span-8' : 'lg:col-span-12'">
                <!-- Filtro activo -->
                <div v-if="hayFiltros" class="flex flex-wrap items-center gap-2 mb-4">
                    <span class="text-xs font-bold uppercase tracking-wide text-surface-600 dark:text-surface-400">Filtrando por</span>
                    <Chip v-if="usuarioFiltrado" :label="usuarioFiltrado.nombre" removable class="!text-xs" @remove="filtroUsuario = null" />
                    <Chip v-if="canalFiltrado" :label="canalFiltrado.canal" :icon="canalFiltrado.icon" removable class="!text-xs" @remove="filtroCanal = null" />
                </div>

                <Timeline v-if="itemsFiltrados.length > 0" :value="itemsFiltrados" class="bitacora-timeline">
                    <template #marker="{ item }">
                        <span
                            class="flex w-8 h-8 items-center justify-center rounded-full border shrink-0 bg-surface-0 dark:bg-surface-900 border-surface-300 dark:border-surface-700"
                            v-tooltip.left="item.canal"
                        >
                            <i :class="[item.icon, item.iconClass, 'text-sm']"></i>
                        </span>
                    </template>

                    <template #content="{ item }">
                        <div class="mb-3 rounded-xl border border-surface-200 dark:border-surface-800 bg-surface-0 dark:bg-surface-900 px-4 py-3 hover:shadow-xs transition-shadow">
                            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                <div class="flex flex-wrap items-center gap-2 min-w-0">
                                    <Avatar :label="item.autor.iniciales" shape="circle" size="small" class="font-bold shrink-0" :class="item.autor.avatarClass" />
                                    <span class="text-sm font-bold text-surface-900 dark:text-surface-0">{{ item.autor.nombre }}</span>
                                    <Tag :value="item.autor.areaNombre" :severity="item.autor.areaSeverity" class="!text-xs !py-0" />
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-surface-600 dark:text-surface-300">
                                        <i :class="[item.icon, item.iconClass, 'text-xs']"></i>
                                        {{ item.canal }}
                                    </span>
                                </div>
                                <span class="text-xs text-surface-500 dark:text-surface-400 whitespace-nowrap" v-tooltip.top="formatFecha(item.fecha)">
                                    {{ tiempoRelativo(item.fecha) }} · {{ formatFecha(item.fecha) }}
                                </span>
                            </div>
                            <p class="text-sm text-surface-700 dark:text-surface-200 m-0 mt-2 leading-relaxed whitespace-pre-line">{{ item.descripcion }}</p>
                        </div>
                    </template>
                </Timeline>

                <!-- Estado vacío -->
                <div
                    v-else
                    class="flex flex-col sm:flex-row items-center justify-between gap-3 px-4 py-4 rounded-xl border border-dashed border-surface-300 dark:border-surface-700 bg-surface-50/40 dark:bg-surface-900/30"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-surface-100 dark:bg-surface-800 text-surface-400 flex items-center justify-center shrink-0">
                            <i class="pi pi-comments text-base"></i>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-surface-700 dark:text-surface-200 m-0">
                                {{ totalRegistros > 0 ? 'Sin coincidencias para los filtros seleccionados' : 'No existen interacciones comerciales registradas' }}
                            </p>
                            <p class="text-xs text-surface-500 m-0 mt-0.5">
                                {{ totalRegistros > 0 ? 'Quita un filtro para ver más interacciones.' : 'Registra llamadas, WhatsApp, correos o visitas para mantener la trazabilidad comercial.' }}
                            </p>
                        </div>
                    </div>
                    <Button v-if="totalRegistros > 0" label="Limpiar filtros" size="small" text class="text-xs font-bold shrink-0" @click="limpiarFiltros" />
                    <Button
                        v-else-if="canEditar"
                        label="Registrar primera interacción"
                        icon="pi pi-plus"
                        size="small"
                        outlined
                        class="text-xs font-bold shrink-0"
                        @click="abrirModal"
                    />
                </div>
            </div>

            <!-- RESUMEN: participantes y canales (clic para filtrar) -->
            <aside v-if="totalRegistros > 0" class="lg:col-span-4 flex flex-col gap-4 lg:sticky lg:top-20">
                <div class="rounded-xl border border-surface-200 dark:border-surface-800 overflow-hidden">
                    <div class="px-4 py-2.5 bg-surface-50 dark:bg-surface-800/40 border-b border-surface-200 dark:border-surface-800 flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wide text-surface-600 dark:text-surface-300">Participantes</span>
                        <span class="text-xs font-semibold text-surface-500">{{ participantes.length }}</span>
                    </div>
                    <button
                        v-for="p in participantes"
                        :key="p.id"
                        type="button"
                        class="w-full flex items-center gap-3 px-4 py-2.5 text-left border-0 border-b last:border-b-0 border-surface-100 dark:border-surface-800 cursor-pointer transition-colors"
                        :class="filtroUsuario === p.id ? 'bg-primary/10' : 'bg-transparent hover:bg-surface-50 dark:hover:bg-surface-800/50'"
                        @click="alternarUsuario(p.id)"
                    >
                        <Avatar :label="p.iniciales" shape="circle" class="font-bold shrink-0" :class="p.avatarClass" />
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-bold text-surface-900 dark:text-surface-0 truncate">{{ p.nombre }}</div>
                            <Tag :value="p.areaNombre" :severity="p.areaSeverity" class="!text-xs !py-0 mt-0.5" />
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-base font-extrabold text-surface-900 dark:text-surface-0 leading-none">{{ p.cantidad }}</div>
                            <div class="text-xs text-surface-500 mt-0.5">{{ tiempoRelativo(p.ultimaFecha) }}</div>
                        </div>
                    </button>
                </div>

                <div class="rounded-xl border border-surface-200 dark:border-surface-800 overflow-hidden">
                    <div class="px-4 py-2.5 bg-surface-50 dark:bg-surface-800/40 border-b border-surface-200 dark:border-surface-800">
                        <span class="text-xs font-bold uppercase tracking-wide text-surface-600 dark:text-surface-300">Canales</span>
                    </div>
                    <button
                        v-for="c in resumenCanales"
                        :key="c.id"
                        type="button"
                        class="w-full flex items-center gap-2.5 px-4 py-2 text-left border-0 border-b last:border-b-0 border-surface-100 dark:border-surface-800 cursor-pointer transition-colors"
                        :class="filtroCanal === c.id ? 'bg-primary/10' : 'bg-transparent hover:bg-surface-50 dark:hover:bg-surface-800/50'"
                        @click="alternarCanal(c.id)"
                    >
                        <i :class="[c.icon, c.iconClass, 'text-sm']"></i>
                        <span class="text-sm text-surface-700 dark:text-surface-200 flex-1">{{ c.canal }}</span>
                        <Badge :value="c.cantidad" severity="secondary" />
                    </button>
                </div>
            </aside>
        </div>

        <!-- MODAL PARA NUEVA INTERACCIÓN -->
        <Dialog
            v-model:visible="modalVisible"
            modal
            header="Nueva Interacción Comercial"
            :style="{ width: '34rem' }"
            :breakpoints="{ '640px': '95vw' }"
            :pt="{
                header: { class: 'bg-surface-50 dark:bg-surface-900 border-b border-surface-200 dark:border-surface-800 px-5 py-3.5' },
                content: { class: 'p-5 bg-surface-0 dark:bg-surface-900' }
            }"
        >
            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                            Canal de Interacción <span class="text-red-500">*</span>
                        </label>
                        <Select
                            v-model="form.tipo_interaccion_id"
                            :options="canales"
                            optionLabel="descripcion"
                            optionValue="id"
                            placeholder="Seleccionar canal..."
                            fluid
                        >
                            <template #value="slotProps">
                                <div v-if="slotProps.value" class="flex items-center gap-2">
                                    <i :class="[getCanalInfo(slotProps.value).icon, getCanalInfo(slotProps.value).colorClass]"></i>
                                    <span>{{ getCanalInfo(slotProps.value).descripcion }}</span>
                                </div>
                                <span v-else>{{ slotProps.placeholder }}</span>
                            </template>
                            <template #option="slotProps">
                                <div class="flex items-center gap-2">
                                    <i :class="[slotProps.option.icon, slotProps.option.colorClass]"></i>
                                    <span>{{ slotProps.option.descripcion }}</span>
                                </div>
                            </template>
                        </Select>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                            Fecha y Hora <span class="text-red-500">*</span>
                        </label>
                        <DatePicker
                            v-model="form.fecha"
                            showTime
                            hourFormat="24"
                            fluid
                            showIcon
                            placeholder="dd/mm/aaaa hh:mm"
                        />
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                        Detalle de lo Tratado <span class="text-red-500">*</span>
                    </label>
                    <Textarea
                        v-model.trim="form.descripcion"
                        rows="4"
                        autoResize
                        fluid
                        placeholder="Ej: Se coordinó con el solicitante respecto al cronograma de montaje y requerimientos..."
                        class="text-sm"
                    />
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-2 pt-2">
                    <Button label="Cancelar" icon="pi pi-times" text severity="secondary" :disabled="saving" @click="modalVisible = false" />
                    <Button label="Registrar en Bitácora" icon="pi pi-check" severity="primary" :loading="saving" @click="submitForm" />
                </div>
            </template>
        </Dialog>
    </div>
</template>

<script setup>
import { ref, computed, reactive, onMounted } from 'vue';
import { useToast } from 'primevue/usetoast';
import tipoInteraccionComercialServices from '@/services/tipoInteraccionComercial.services';

const toast = useToast();

const props = defineProps({
    gestiones: {
        type: Array,
        default: () => []
    },
    saving: {
        type: Boolean,
        default: false
    },
    canEditar: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['guardar']);

const modalVisible = ref(false);
const filtroCanal = ref(null);
const filtroUsuario = ref(null);

// Catálogo de canales desde la tabla `tipo_interacciones_comerciales`
const catalogoCanales = ref([]);

onMounted(async () => {
    try {
        const { data } = await tipoInteraccionComercialServices.listar();
        catalogoCanales.value = data || [];
    } catch (e) {
        catalogoCanales.value = [];
    }
});

// Presentación visual (no es dato): ícono y color según el nombre del canal
const PRESENTACION_CANAL = [
    { clave: 'whatsapp', icon: 'pi pi-whatsapp', colorClass: 'text-emerald-600 dark:text-emerald-400' },
    { clave: 'correo', icon: 'pi pi-envelope', colorClass: 'text-purple-600 dark:text-purple-400' },
    { clave: 'llamada', icon: 'pi pi-phone', colorClass: 'text-sky-600 dark:text-sky-400' },
    { clave: 'visita', icon: 'pi pi-map-marker', colorClass: 'text-teal-600 dark:text-teal-400' },
    { clave: 'reuni', icon: 'pi pi-users', colorClass: 'text-amber-600 dark:text-amber-400' }
];

const presentacionCanal = (descripcion = '') => {
    const texto = descripcion.toLowerCase();
    return PRESENTACION_CANAL.find((p) => texto.includes(p.clave)) || { icon: 'pi pi-comment', colorClass: 'text-primary' };
};

const canales = computed(() =>
    catalogoCanales.value.map((c) => ({ id: c.id, descripcion: c.descripcion, ...presentacionCanal(c.descripcion) }))
);

const getCanalInfo = (id) => canales.value.find((c) => c.id === Number(id)) || { descripcion: '', ...presentacionCanal() };

// Presentación por área del autor (mismo criterio de color que los estados)
const PRESENTACION_AREA = {
    COMERCIAL: { severity: 'warn', avatarClass: 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200' },
    UAF: { severity: 'info', avatarClass: 'bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-200' },
    LEGAL: { severity: 'info', avatarClass: 'bg-purple-100 text-purple-800 dark:bg-purple-900/50 dark:text-purple-200' }
};
const PRESENTACION_AREA_DEFECTO = { severity: 'secondary', avatarClass: 'bg-primary/15 text-primary' };

const getIniciales = (nombre) => {
    const partes = String(nombre || '?').trim().split(/\s+/);
    return ((partes[0]?.[0] || '') + (partes[1]?.[0] || '')).toUpperCase();
};

const describirAutor = (user) => {
    const rol = user?.roles?.[0]?.name || 'Usuario';
    const presentacion = PRESENTACION_AREA[user?.area?.codigo] || PRESENTACION_AREA_DEFECTO;
    return {
        id: user?.id ?? 0,
        nombre: user?.name || 'Usuario no identificado',
        iniciales: getIniciales(user?.name),
        rol,
        areaNombre: user?.area?.nombre || rol,
        areaSeverity: presentacion.severity,
        avatarClass: presentacion.avatarClass
    };
};

const form = reactive({
    tipo_interaccion_id: null,
    fecha: new Date(),
    descripcion: ''
});

const abrirModal = () => {
    form.tipo_interaccion_id = canales.value[0]?.id ?? null;
    form.fecha = new Date();
    form.descripcion = '';
    modalVisible.value = true;
};

const submitForm = () => {
    if (!form.tipo_interaccion_id || !form.fecha || !form.descripcion?.trim()) {
        toast.add({
            severity: 'warn',
            summary: 'Datos incompletos',
            detail: 'Por favor seleccione un canal e ingrese el detalle de la interacción.',
            life: 3500
        });
        return;
    }
    emit('guardar', {
        tipo_interaccion_id: form.tipo_interaccion_id,
        fecha: form.fecha,
        descripcion: form.descripcion.trim()
    });
    modalVisible.value = false;
};

const totalRegistros = computed(() => (props.gestiones || []).length);

const items = computed(() =>
    (props.gestiones || [])
        .map((g) => {
            const canal = g.tipo_interaccion?.descripcion || getCanalInfo(g.tipo_interaccion_id).descripcion || 'Seguimiento';
            const presentacion = presentacionCanal(canal);
            return {
                id: g.id,
                canalId: g.tipo_interaccion_id,
                canal,
                icon: presentacion.icon,
                iconClass: presentacion.colorClass,
                fecha: g.fecha,
                descripcion: g.descripcion,
                autor: describirAutor(g.user)
            };
        })
        .sort((a, b) => new Date(b.fecha || 0) - new Date(a.fecha || 0))
);

// Participantes únicos con su cantidad de registros y última interacción
const participantes = computed(() => {
    const mapa = new Map();
    items.value.forEach((i) => {
        const p = mapa.get(i.autor.id) || { ...i.autor, cantidad: 0, ultimaFecha: i.fecha };
        p.cantidad++;
        mapa.set(i.autor.id, p);
    });
    return [...mapa.values()].sort((a, b) => b.cantidad - a.cantidad);
});

// Canales usados en la bitácora con su cantidad
const resumenCanales = computed(() => {
    const mapa = new Map();
    items.value.forEach((i) => {
        const c = mapa.get(i.canalId) || { id: i.canalId, canal: i.canal, icon: i.icon, iconClass: i.iconClass, cantidad: 0 };
        c.cantidad++;
        mapa.set(i.canalId, c);
    });
    return [...mapa.values()].sort((a, b) => b.cantidad - a.cantidad);
});

const itemsFiltrados = computed(() =>
    items.value.filter(
        (i) =>
            (filtroUsuario.value === null || i.autor.id === filtroUsuario.value) &&
            (filtroCanal.value === null || Number(i.canalId) === Number(filtroCanal.value))
    )
);

const hayFiltros = computed(() => filtroUsuario.value !== null || filtroCanal.value !== null);
const usuarioFiltrado = computed(() => participantes.value.find((p) => p.id === filtroUsuario.value));
const canalFiltrado = computed(() => resumenCanales.value.find((c) => c.id === filtroCanal.value));

const alternarUsuario = (id) => {
    filtroUsuario.value = filtroUsuario.value === id ? null : id;
};

const alternarCanal = (id) => {
    filtroCanal.value = filtroCanal.value === id ? null : id;
};

const limpiarFiltros = () => {
    filtroUsuario.value = null;
    filtroCanal.value = null;
};

const formatFecha = (val) => {
    if (!val) return '-';
    const d = new Date(val);
    if (isNaN(d.getTime())) return String(val);
    return d.toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const tiempoRelativo = (val) => {
    const d = new Date(val);
    if (!val || isNaN(d.getTime())) return '';
    const minutos = Math.round((d.getTime() - Date.now()) / 60000);
    const rtf = new Intl.RelativeTimeFormat('es', { numeric: 'auto' });
    if (Math.abs(minutos) < 60) return rtf.format(minutos, 'minute');
    const horas = Math.round(minutos / 60);
    if (Math.abs(horas) < 24) return rtf.format(horas, 'hour');
    const dias = Math.round(horas / 24);
    if (Math.abs(dias) < 30) return rtf.format(dias, 'day');
    return rtf.format(Math.round(dias / 30), 'month');
};
</script>

<style scoped>
/* Línea de tiempo alineada a la izquierda: el autor y la fecha van dentro de la tarjeta */
:deep(.bitacora-timeline .p-timeline-event-opposite) {
    display: none;
}
</style>
