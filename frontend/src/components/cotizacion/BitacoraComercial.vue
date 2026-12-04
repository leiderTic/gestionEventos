<template>
    <div
        class="bg-surface-0 dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-800 shadow-xs overflow-hidden mt-8"
    >
        <!-- HEADER DE SECCIÓN -->
        <div
            class="px-5 py-4 border-b border-surface-200 dark:border-surface-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-surface-50/50 dark:bg-surface-900/60"
        >
            <div class="flex items-center gap-3">
                <div
                    class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0"
                >
                    <i class="pi pi-comments text-base"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0 leading-tight">
                            Bitácora Comercial
                        </h3>
                        <Tag :value="String(totalRegistros)" severity="secondary" rounded class="text-xs font-bold px-2" />
                    </div>
                    <p class="text-xs text-surface-500 dark:text-surface-400 m-0 mt-0.5 font-medium">
                        Línea de tiempo de interacciones comerciales con el solicitante.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Filtro rápido por canal cuando existen registros -->
                <Select
                    v-if="totalRegistros > 0"
                    v-model="filtroCanal"
                    :options="opcionesFiltro"
                    optionLabel="label"
                    optionValue="value"
                    class="text-xs w-44"
                    size="small"
                />
                <Button
                    v-if="canEditar"
                    label="Nueva Interacción"
                    icon="pi pi-plus"
                    severity="primary"
                    size="small"
                    class="font-bold text-xs shrink-0"
                    @click="abrirModal"
                />
            </div>
        </div>

        <!-- CONTENIDO: TIMELINE O ESTADO VACÍO COMPACTO -->
        <div class="p-5 sm:p-6">
            <Timeline
                v-if="itemsFiltrados.length > 0"
                :value="itemsFiltrados"
                class="bitacora-timeline"
            >
                <template #opposite="slotProps">
                    <div class="hidden sm:flex flex-col items-end pr-2 text-right">
                        <span class="text-xs font-bold text-surface-800 dark:text-surface-100">
                            {{ formatFecha(slotProps.item.fecha) }}
                        </span>
                        <div class="flex items-center gap-1.5 mt-1 text-[11px] text-surface-500 dark:text-surface-400">
                            <span>{{ slotProps.item.usuarioNombre }}</span>
                            <Avatar
                                :label="getIniciales(slotProps.item.usuarioNombre)"
                                shape="circle"
                                class="!w-5 !h-5 !text-[9px] font-bold bg-primary/15 text-primary"
                            />
                        </div>
                    </div>
                </template>

                <template #marker="slotProps">
                    <span
                        class="flex w-7 h-7 items-center justify-center rounded-full border-2 shadow-2xs shrink-0"
                        :class="slotProps.item.nodeBgClass"
                    >
                        <i :class="[slotProps.item.icon, 'text-[11px]']"></i>
                    </span>
                </template>

                <template #content="slotProps">
                    <div
                        class="mb-4 rounded-xl border border-surface-200 dark:border-surface-800 bg-surface-50/50 dark:bg-surface-900/50 p-3.5 hover:shadow-xs transition-shadow"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <Tag :severity="slotProps.item.tagSeverity" class="text-[11px] font-bold">
                                <span class="flex items-center gap-1.5">
                                    <i :class="[slotProps.item.icon, 'text-[10px]']"></i>
                                    {{ slotProps.item.titulo }}
                                </span>
                            </Tag>
                            <span class="sm:hidden text-[11px] text-surface-500 font-medium">
                                {{ formatFecha(slotProps.item.fecha) }} · {{ slotProps.item.usuarioNombre }}
                            </span>
                        </div>
                        <p class="text-sm text-surface-700 dark:text-surface-200 m-0 leading-relaxed whitespace-pre-line">
                            {{ slotProps.item.descripcion }}
                        </p>
                    </div>
                </template>
            </Timeline>

            <!-- Estado vacío compacto -->
            <div
                v-else
                class="flex flex-col sm:flex-row items-center justify-between gap-3 px-4 py-4 rounded-xl border border-dashed border-surface-300 dark:border-surface-700 bg-surface-50/40 dark:bg-surface-900/30"
            >
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-surface-100 dark:bg-surface-800 text-surface-400 flex items-center justify-center shrink-0">
                        <i class="pi pi-comments text-base"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-surface-700 dark:text-surface-200 m-0">
                            {{ totalRegistros > 0 ? 'Sin coincidencias para el canal seleccionado' : 'No existen interacciones comerciales registradas' }}
                        </p>
                        <p class="text-[11px] text-surface-500 m-0 mt-0.5">
                            {{ totalRegistros > 0 ? 'Cambia el filtro superior para ver todas las interacciones.' : 'Registra llamadas, WhatsApp, correos o visitas para mantener la trazabilidad comercial.' }}
                        </p>
                    </div>
                </div>
                <Button
                    v-if="canEditar && totalRegistros === 0"
                    label="Registrar primera interacción"
                    icon="pi pi-plus"
                    size="small"
                    outlined
                    class="text-xs font-bold shrink-0"
                    @click="abrirModal"
                />
            </div>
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
import { ref, computed, reactive } from "vue";
import { useToast } from "primevue/usetoast";

const toast = useToast();

const props = defineProps({
    gestiones: {
        type: Array,
        default: () => [],
    },
    saving: {
        type: Boolean,
        default: false,
    },
    canEditar: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["guardar"]);

const modalVisible = ref(false);
const filtroCanal = ref("TODOS");

const canales = [
    { id: 1, descripcion: "Llamada telefónica", icon: "pi pi-phone", colorClass: "text-blue-600 dark:text-blue-400" },
    { id: 4, descripcion: "WhatsApp / Mensajería", icon: "pi pi-whatsapp", colorClass: "text-emerald-600 dark:text-emerald-400" },
    { id: 3, descripcion: "Correo Electrónico", icon: "pi pi-envelope", colorClass: "text-purple-600 dark:text-purple-400" },
    { id: 2, descripcion: "Reunión Presencial / Virtual", icon: "pi pi-users", colorClass: "text-amber-600 dark:text-amber-400" },
    { id: 5, descripcion: "Visita Guiada al Recinto", icon: "pi pi-map-marker", colorClass: "text-teal-600 dark:text-teal-400" },
];

const opcionesFiltro = computed(() => [
    { label: "Todos los canales", value: "TODOS" },
    ...canales.map(c => ({ label: c.descripcion, value: c.id })),
]);

const getCanalInfo = (tipoId, tipoTexto = "") => {
    if (tipoId) {
        const found = canales.find((c) => c.id === Number(tipoId));
        if (found) return found;
    }
    const lower = (tipoTexto || "").toLowerCase();
    if (lower.includes("whatsapp")) return canales[1];
    if (lower.includes("correo") || lower.includes("email")) return canales[2];
    if (lower.includes("llamada")) return canales[0];
    if (lower.includes("visita")) return canales[4];
    if (lower.includes("reunión") || lower.includes("reunion")) return canales[3];
    return {
        id: tipoId || 1,
        descripcion: tipoTexto || "Seguimiento Comercial",
        icon: "pi pi-comment",
        colorClass: "text-primary",
    };
};

const form = reactive({
    tipo_interaccion_id: 1,
    fecha: new Date(),
    descripcion: "",
});

const abrirModal = () => {
    form.tipo_interaccion_id = 1;
    form.fecha = new Date();
    form.descripcion = "";
    modalVisible.value = true;
};

const submitForm = () => {
    if (!form.tipo_interaccion_id || !form.fecha || !form.descripcion?.trim()) {
        toast.add({
            severity: "warn",
            summary: "Datos incompletos",
            detail: "Por favor seleccione un canal e ingrese el detalle de la interacción.",
            life: 3500,
        });
        return;
    }
    emit("guardar", {
        tipo_interaccion_id: form.tipo_interaccion_id,
        fecha: form.fecha,
        descripcion: form.descripcion.trim(),
    });
    modalVisible.value = false;
};

const totalRegistros = computed(() => (props.gestiones || []).length);

const itemsOrdenados = computed(() => {
    return (props.gestiones || [])
        .map((g) => {
            const canalDesc = g.tipo_interaccion?.descripcion || g.tipoInteraccion?.descripcion || "";
            const canalInfo = getCanalInfo(g.tipo_interaccion_id, canalDesc);

            let tagSeverity = "info";
            let nodeBgClass = "bg-blue-50 border-blue-500 text-blue-600 dark:bg-blue-950 dark:text-blue-300";

            if (canalInfo.id === 4) {
                tagSeverity = "success";
                nodeBgClass = "bg-emerald-50 border-emerald-500 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-300";
            } else if (canalInfo.id === 3) {
                tagSeverity = "secondary";
                nodeBgClass = "bg-purple-50 border-purple-500 text-purple-600 dark:bg-purple-950 dark:text-purple-300";
            } else if (canalInfo.id === 5) {
                tagSeverity = "contrast";
                nodeBgClass = "bg-teal-50 border-teal-500 text-teal-600 dark:bg-teal-950 dark:text-teal-300";
            } else if (canalInfo.id === 2) {
                tagSeverity = "warn";
                nodeBgClass = "bg-amber-50 border-amber-500 text-amber-600 dark:bg-amber-950 dark:text-amber-300";
            }

            return {
                id: g.id,
                canalId: canalInfo.id,
                fecha: g.fecha,
                titulo: canalDesc || canalInfo.descripcion,
                descripcion: g.descripcion,
                usuarioNombre: g.user?.name || "Ejecutivo Comercial",
                icon: canalInfo.icon,
                tagSeverity,
                nodeBgClass,
            };
        })
        .sort((a, b) => new Date(b.fecha || 0) - new Date(a.fecha || 0));
});

const itemsFiltrados = computed(() => {
    if (filtroCanal.value === "TODOS") return itemsOrdenados.value;
    return itemsOrdenados.value.filter(i => Number(i.canalId) === Number(filtroCanal.value));
});

const getIniciales = (nombre) => {
    const parts = String(nombre || "EC").trim().split(/\s+/);
    return (parts[0]?.[0] || "E") + (parts[1]?.[0] || "");
};

const formatFecha = (val) => {
    if (!val) return "-";
    const d = new Date(val);
    if (isNaN(d.getTime())) return String(val);
    return d.toLocaleDateString("es-BO", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
};
</script>

<style scoped>
:deep(.bitacora-timeline .p-timeline-event-opposite) {
    flex: 0 0 185px;
    padding-left: 0;
}

@media (max-width: 639px) {
    :deep(.bitacora-timeline .p-timeline-event-opposite) {
        display: none;
    }
}
</style>
