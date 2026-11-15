<script setup>
import { ref, computed } from "vue";

const props = defineProps({
    gestiones: {
        type: Array,
        default: () => []
    },
    reuniones: {
        type: Array,
        default: () => []
    },
    saving: {
        type: Boolean,
        default: false
    },
    canEditar: {
        type: Boolean,
        default: true
    }
});

const emit = defineEmits(["guardar", "abrir-acta"]);

const mostrarFormulario = ref(false);
const filtroActivo = ref("todos"); // "todos" | "reuniones" | "crms"

const form = ref({
    tipo_crm_id: 1,
    fecha: new Date(),
    descripcion: "",
    resultado: ""
});

const canalesCrm = [
    { id: 1, label: "Llamada telefónica", icon: "pi pi-phone", badgeClass: "bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 border-blue-200 dark:border-blue-800" },
    { id: 4, label: "Mensaje WhatsApp", icon: "pi pi-whatsapp", badgeClass: "bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800" },
    { id: 3, label: "Correo Electrónico", icon: "pi pi-envelope", badgeClass: "bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 border-sky-200 dark:border-sky-800" },
    { id: 2, label: "Reunión Comercial / Preliminar", icon: "pi pi-users", badgeClass: "bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 border-purple-200 dark:border-purple-800" },
    { id: 5, label: "Visita Guiada al Predio", icon: "pi pi-map-marker", badgeClass: "bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 border-teal-200 dark:border-teal-800" }
];

const getCanalMeta = (tipoId, desc) => {
    if (tipoId) {
        const found = canalesCrm.find((c) => c.id === Number(tipoId));
        if (found) return found;
    }
    if (desc) {
        const lower = desc.toLowerCase();
        if (lower.includes("whatsapp")) return canalesCrm[1];
        if (lower.includes("correo") || lower.includes("email")) return canalesCrm[2];
        if (lower.includes("llamada")) return canalesCrm[0];
        if (lower.includes("visita")) return canalesCrm[4];
        if (lower.includes("reunión") || lower.includes("reunion")) return canalesCrm[3];
    }
    return {
        id: 0,
        label: desc || "Gestión Comercial",
        icon: "pi pi-comments",
        badgeClass: "bg-surface-100 text-surface-800 dark:bg-surface-800 dark:text-surface-200 border-surface-200 dark:border-surface-700"
    };
};

const getStorageUrl = (path) => {
    if (!path) return "";
    if (path.startsWith("http") || path.startsWith("blob:")) return path;
    const host = typeof window !== "undefined" && window.location ? window.location.hostname : "localhost";
    return "http://" + host + ":8081/storage/" + path;
};

const formatDate = (val) => {
    if (!val) return "";
    try {
        const d = new Date(val);
        if (isNaN(d.getTime())) return String(val);
        return d.toLocaleDateString("es-BO", { day: "2-digit", month: "2-digit", year: "numeric" });
    } catch {
        return String(val);
    }
};

const formatDateTime = (val) => {
    if (!val) return "";
    try {
        const d = new Date(val);
        if (isNaN(d.getTime())) return String(val);
        return d.toLocaleString("es-BO", { day: "2-digit", month: "2-digit", year: "numeric", hour: "2-digit", minute: "2-digit" });
    } catch {
        return String(val);
    }
};

const limpiarFormulario = () => {
    form.value = {
        tipo_crm_id: 1,
        fecha: new Date(),
        descripcion: "",
        resultado: ""
    };
    mostrarFormulario.value = false;
};

const handleGuardar = () => {
    if (!form.value.descripcion || !form.value.descripcion.trim()) return;

    let fechaIso = form.value.fecha;
    if (form.value.fecha instanceof Date) {
        const y = form.value.fecha.getFullYear();
        const m = String(form.value.fecha.getMonth() + 1).padStart(2, "0");
        const d = String(form.value.fecha.getDate()).padStart(2, "0");
        const h = String(form.value.fecha.getHours()).padStart(2, "0");
        const min = String(form.value.fecha.getMinutes()).padStart(2, "0");
        fechaIso = y + "-" + m + "-" + d + " " + h + ":" + min + ":00";
    }

    emit("guardar", {
        tipo_crm_id: form.value.tipo_crm_id,
        fecha: fechaIso,
        descripcion: form.value.descripcion.trim(),
        resultado: form.value.resultado ? form.value.resultado.trim() : null
    });
    limpiarFormulario();
};

const timelineItems = computed(() => {
    const list = [];

    // 1. Reuniones Operativas Oficiales (Art. 41)
    const ahora = Date.now();
    (props.reuniones || []).forEach((r) => {
        const fechaHoraStr = r.fecha ? (r.fecha + "T" + (r.hora || "10:00")) : r.created_at;
        const fechaMs = new Date(fechaHoraStr).getTime() || 0;
        const yaPaso = fechaMs < ahora;

        let estadoLabel = "Programada";
        let estadoBadgeClass = "bg-blue-100 text-blue-900 dark:bg-blue-950/40 dark:text-blue-200 border border-blue-300 dark:border-blue-700";
        let estadoIcon = "pi pi-calendar";

        if (r.acta) {
            estadoLabel = "Realizada (Con Acta)";
            estadoBadgeClass = "bg-emerald-600 text-white shadow-2xs";
            estadoIcon = "pi pi-check-circle";
        } else if (yaPaso) {
            estadoLabel = "Concluida (Falta Acta)";
            estadoBadgeClass = "bg-amber-100 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200 border border-amber-300 dark:border-amber-700";
            estadoIcon = "pi pi-exclamation-triangle";
        } else {
            estadoLabel = "Programada (Próxima)";
            estadoBadgeClass = "bg-blue-100 text-blue-900 dark:bg-blue-950/40 dark:text-blue-200 border border-blue-300 dark:border-blue-700";
            estadoIcon = "pi pi-clock";
        }

        list.push({
            id: "reunion-" + r.id,
            origen: "reunion",
            titulo: "Reunión Operativa (Art. 41)",
            subtitulo: "Reglamento de Arrendamientos CFCHM",
            fechaRaw: fechaMs,
            fechaDisplay: formatDate(r.fecha),
            horaDisplay: r.hora ? r.hora.slice(0, 5) : "10:00",
            descripcion: r.observaciones || "Coordinación técnica y operativa oficial para la ejecución del evento.",
            resultado: r.acta?.resumen_acuerdos || null,
            estadoLabel,
            estadoBadgeClass,
            estadoIcon,
            yaPaso,
            modalidad: r.modalidad?.descripcion || "Presencial",
            acta: r.acta || null,
            user: r.user?.name || "Técnico Comercial",
            raw: r
        });
    });

    // 2. Gestiones Comerciales / Bitácora CRM
    (props.gestiones || []).forEach((c) => {
        const tipoMeta = getCanalMeta(c.tipo_crm_id, c.tipo_crm?.descripcion || c.tipo);
        list.push({
            id: "crm-" + (c.id || Math.random()),
            origen: "crm",
            titulo: tipoMeta.label,
            subtitulo: "Bitácora Comercial y Seguimiento",
            fechaRaw: new Date(c.fecha || c.created_at).getTime() || 0,
            fechaDisplay: formatDateTime(c.fecha || c.created_at),
            horaDisplay: null,
            descripcion: c.descripcion,
            resultado: c.resultado || null,
            estado: "Registrada",
            modalidad: null,
            acta: null,
            user: c.user?.name || "Ejecutivo Comercial",
            canalMeta: tipoMeta,
            raw: c
        });
    });

    // Ordenar cronológicamente descendente
    return list.sort((a, b) => b.fechaRaw - a.fechaRaw);
});

const itemsFiltrados = computed(() => {
    if (filtroActivo.value === "reuniones") {
        return timelineItems.value.filter((i) => i.origen === "reunion");
    }
    if (filtroActivo.value === "crms") {
        return timelineItems.value.filter((i) => i.origen === "crm");
    }
    return timelineItems.value;
});

const totalReuniones = computed(() => (props.reuniones || []).length);
const totalCrms = computed(() => (props.gestiones || []).length);
</script>

<template>
    <div class="bg-surface-0 dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-800 shadow-sm overflow-hidden">
        <!-- Header Principal -->
        <div class="px-6 py-4.5 bg-surface-50/70 dark:bg-surface-900 border-b border-surface-200 dark:border-surface-800 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary dark:bg-primary/20 dark:text-primary-400 flex items-center justify-center text-lg border border-primary/20">
                    <i class="pi pi-calendar-clock"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-black text-surface-900 dark:text-surface-0 m-0 tracking-tight">
                            Historial de Reuniones y Bitácora Comercial
                        </h3>
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-surface-200/80 dark:bg-surface-800 text-surface-700 dark:text-surface-300">
                            {{ timelineItems.length }}
                        </span>
                    </div>
                    <p class="text-xs text-surface-600 dark:text-surface-400 m-0 mt-0.5">
                        Cronograma oficial de la Reunión Operativa (Art. 41) y seguimiento comercial continuo.
                    </p>
                </div>
            </div>

            <!-- Botón de Acción -->
            <Button
                v-if="canEditar"
                :label="mostrarFormulario ? 'Cancelar' : '+ Registrar Gestión'"
                :icon="mostrarFormulario ? 'pi pi-times' : 'pi pi-plus'"
                :severity="mostrarFormulario ? 'secondary' : 'primary'"
                size="small"
                :outlined="mostrarFormulario"
                class="!font-bold !text-xs !py-2 !px-3.5 shadow-sm rounded-xl"
                @click="mostrarFormulario = !mostrarFormulario"
            />
        </div>

        <!-- Formulario Desplegable para Registrar Nueva Gestión Comercial -->
        <div
            v-if="mostrarFormulario"
            class="p-6 bg-surface-50 dark:bg-surface-800/40 border-b border-surface-200 dark:border-surface-800 transition-all"
        >
            <div class="max-w-3xl space-y-4">
                <div class="flex items-center gap-2 pb-2 border-b border-surface-200 dark:border-surface-700">
                    <i class="pi pi-file-edit text-primary font-bold text-sm"></i>
                    <span class="text-xs font-bold text-surface-900 dark:text-surface-100 uppercase tracking-wider">
                        Nueva Interacción Comercial con el Solicitante
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                            Canal de Interacción <span class="text-red-500">*</span>
                        </label>
                        <Select
                            v-model="form.tipo_crm_id"
                            :options="canalesCrm"
                            optionLabel="label"
                            optionValue="id"
                            class="w-full text-sm"
                            placeholder="Seleccione canal"
                        >
                            <template #option="slotProps">
                                <div class="flex items-center gap-2 text-xs font-medium">
                                    <i :class="slotProps.option.icon"></i>
                                    <span>{{ slotProps.option.label }}</span>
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
                            dateFormat="dd/mm/yy"
                            showTime
                            hourFormat="24"
                            showIcon
                            fluid
                            class="text-sm"
                        />
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                        Detalle de lo Tratado <span class="text-red-500">*</span>
                    </label>
                    <Textarea
                        v-model="form.descripcion"
                        rows="2"
                        autoResize
                        placeholder="Ej: Se coordinó con el solicitante respecto al cronograma de montaje y requerimientos..."
                        class="w-full text-sm"
                    />
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                        Acuerdos / Compromisos / Próximo Paso
                    </label>
                    <InputText
                        v-model="form.resultado"
                        placeholder="Ej: El cliente enviará el comprobante de saldo antes del viernes..."
                        class="w-full text-sm"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button
                        label="Cancelar"
                        size="small"
                        severity="secondary"
                        text
                        class="font-semibold text-xs"
                        @click="limpiarFormulario"
                    />
                    <Button
                        label="Guardar en Bitácora"
                        icon="pi pi-check"
                        size="small"
                        severity="primary"
                        class="font-bold text-xs"
                        :loading="saving"
                        :disabled="!form.descripcion"
                        @click="handleGuardar"
                    />
                </div>
            </div>
        </div>

        <!-- Barra de Filtros / Pestañas Rápidas -->
        <div class="px-6 py-3 bg-surface-0 dark:bg-surface-900 border-b border-surface-200 dark:border-surface-800 flex items-center justify-between gap-2 overflow-x-auto">
            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
                    :class="filtroActivo === 'todos'
                        ? 'bg-primary text-white shadow-xs'
                        : 'bg-surface-100 hover:bg-surface-200 dark:bg-surface-800 dark:hover:bg-surface-700 text-surface-600 dark:text-surface-300'"
                    @click="filtroActivo = 'todos'"
                >
                    <i class="pi pi-list text-[11px]"></i>
                    <span>Todos</span>
                    <span class="text-[10px] px-1.5 py-0.2 rounded-full font-black" :class="filtroActivo === 'todos' ? 'bg-white/20 text-white' : 'bg-surface-200 dark:bg-surface-700 text-surface-700 dark:text-surface-300'">
                        {{ timelineItems.length }}
                    </span>
                </button>

                <button
                    type="button"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
                    :class="filtroActivo === 'reuniones'
                        ? 'bg-primary text-white shadow-xs'
                        : 'bg-surface-100 hover:bg-surface-200 dark:bg-surface-800 dark:hover:bg-surface-700 text-surface-600 dark:text-surface-300'"
                    @click="filtroActivo = 'reuniones'"
                >
                    <i class="pi pi-shield text-[11px]"></i>
                    <span>Reuniones Operativas (Art. 41)</span>
                    <span class="text-[10px] px-1.5 py-0.2 rounded-full font-black" :class="filtroActivo === 'reuniones' ? 'bg-white/20 text-white' : 'bg-surface-200 dark:bg-surface-700 text-surface-700 dark:text-surface-300'">
                        {{ totalReuniones }}
                    </span>
                </button>

                <button
                    type="button"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
                    :class="filtroActivo === 'crms'
                        ? 'bg-primary text-white shadow-xs'
                        : 'bg-surface-100 hover:bg-surface-200 dark:bg-surface-800 dark:hover:bg-surface-700 text-surface-600 dark:text-surface-300'"
                    @click="filtroActivo = 'crms'"
                >
                    <i class="pi pi-comments text-[11px]"></i>
                    <span>Bitácora Comercial</span>
                    <span class="text-[10px] px-1.5 py-0.2 rounded-full font-black" :class="filtroActivo === 'crms' ? 'bg-white/20 text-white' : 'bg-surface-200 dark:bg-surface-700 text-surface-700 dark:text-surface-300'">
                        {{ totalCrms }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Feed Cronológico de Eventos -->
        <div class="p-6">
            <!-- Estado Vacío -->
            <div v-if="itemsFiltrados.length === 0" class="py-12 text-center text-surface-500 dark:text-surface-400">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-surface-100 dark:bg-surface-800 flex items-center justify-center text-surface-400 text-2xl mb-3">
                    <i class="pi pi-calendar-times"></i>
                </div>
                <p class="text-sm font-bold text-surface-800 dark:text-surface-200 m-0">
                    No hay registros en esta sección
                </p>
                <p class="text-xs text-surface-500 m-0 mt-1 max-w-sm mx-auto">
                    {{ filtroActivo === 'reuniones'
                        ? 'La reunión operativa se programa en el Paso 2 durante la confirmación de la reserva.'
                        : 'Utilice el botón superior "+ Registrar Gestión" para documentar llamadas o acuerdos comerciales.' }}
                </p>
            </div>

            <!-- Listado Cronológico -->
            <div v-else class="space-y-4">
                <div
                    v-for="item in itemsFiltrados"
                    :key="item.id"
                    class="rounded-xl border transition-all overflow-hidden"
                    :class="item.origen === 'reunion'
                        ? 'border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/20 dark:bg-emerald-950/10 shadow-xs'
                        : 'border-surface-200 dark:border-surface-800 bg-surface-50/40 dark:bg-surface-800/30'"
                >
                    <!-- CABECERA DEL ITEM -->
                    <div
                        class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 border-b"
                        :class="item.origen === 'reunion'
                            ? 'border-emerald-200/70 dark:border-emerald-800/50 bg-emerald-50/50 dark:bg-emerald-950/20'
                            : 'border-surface-200 dark:border-surface-800 bg-surface-100/40 dark:bg-surface-800/40'"
                    >
                        <div class="flex items-center gap-2.5">
                            <!-- Icono distintivo -->
                            <div
                                class="w-8 h-8 rounded-lg flex items-center justify-center text-sm font-bold shadow-2xs"
                                :class="item.origen === 'reunion'
                                    ? 'bg-emerald-600 text-white'
                                    : item.canalMeta?.badgeClass || 'bg-surface-200 text-surface-700'"
                            >
                                <i :class="item.origen === 'reunion' ? 'pi pi-calendar-clock' : item.canalMeta?.icon || 'pi pi-comments'"></i>
                            </div>

                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-black text-surface-900 dark:text-surface-100 tracking-tight">
                                        {{ item.titulo }}
                                    </span>

                                    <!-- Badge oficial si es Art 41 -->
                                    <span
                                        v-if="item.origen === 'reunion'"
                                        class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 border border-emerald-300 dark:border-emerald-700"
                                    >
                                        Oficial Art. 41
                                    </span>
                                </div>
                                <span class="text-[11px] text-surface-500 font-medium block">
                                    {{ item.subtitulo }}
                                </span>
                            </div>
                        </div>

                        <!-- Metadatos de Fecha, Hora y Modalidad -->
                        <div class="flex items-center flex-wrap gap-2 text-xs">
                            <!-- Modalidad si es reunión -->
                            <span
                                v-if="item.modalidad"
                                class="inline-flex items-center gap-1 font-bold text-[11px] px-2.5 py-1 rounded-md bg-surface-200/80 dark:bg-surface-700 text-surface-700 dark:text-surface-200"
                            >
                                <i :class="item.modalidad.toLowerCase().includes('presencial') ? 'pi pi-building' : 'pi pi-video'"></i>
                                <span>{{ item.modalidad }}</span>
                            </span>

                            <!-- Estado -->
                            <span
                                v-if="item.origen === 'reunion'"
                                class="inline-flex items-center gap-1 font-bold text-[11px] px-2.5 py-1 rounded-md"
                                :class="item.estadoBadgeClass"
                            >
                                <i :class="item.estadoIcon"></i>
                                <span>{{ item.estadoLabel }}</span>
                            </span>

                            <!-- Fecha y Hora -->
                            <span class="inline-flex items-center gap-1 font-bold text-[11px] text-surface-600 dark:text-surface-300 bg-surface-100 dark:bg-surface-800 px-2.5 py-1 rounded-md border border-surface-200 dark:border-surface-700">
                                <i class="pi pi-calendar text-[10px]"></i>
                                <span>{{ item.fechaDisplay }}</span>
                                <span v-if="item.horaDisplay" class="text-surface-400">• {{ item.horaDisplay }}</span>
                            </span>
                        </div>
                    </div>

                    <!-- CUERPO DEL ITEM -->
                    <div class="p-5 space-y-3">
                        <!-- Descripción / Notas -->
                        <div>
                            <span class="text-[10px] font-bold text-surface-500 uppercase tracking-wider block mb-1">
                                {{ item.origen === 'reunion' ? 'Puntos / Observaciones de la Reunión' : 'Detalle de la Interacción' }}
                            </span>
                            <p class="text-xs sm:text-sm text-surface-800 dark:text-surface-200 m-0 leading-relaxed font-medium">
                                {{ item.descripcion }}
                            </p>
                        </div>

                        <!-- Próximo Paso o Resumen de Acuerdos -->
                        <div
                            v-if="item.resultado"
                            class="p-3 rounded-lg border text-xs leading-relaxed"
                            :class="item.origen === 'reunion'
                                ? 'bg-emerald-500/10 border-emerald-300 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200'
                                : 'bg-surface-100 dark:bg-surface-800/80 border-surface-200 dark:border-surface-700 text-surface-700 dark:text-surface-300'"
                        >
                            <div class="flex items-center gap-1.5 font-bold mb-0.5" :class="item.origen === 'reunion' ? 'text-emerald-700 dark:text-emerald-400' : 'text-primary'">
                                <i :class="item.origen === 'reunion' ? 'pi pi-check-square' : 'pi pi-flag'"></i>
                                <span>{{ item.origen === 'reunion' ? 'Acuerdos Técnicos del Acta:' : 'Compromiso / Próximo Paso:' }}</span>
                            </div>
                            <span class="italic font-medium">"{{ item.resultado }}"</span>
                        </div>

                        <!-- SECCIÓN ESPECIAL PARA REUNIÓN OPERATIVA: ACTA -->
                        <div
                            v-if="item.origen === 'reunion'"
                            class="pt-3 border-t border-surface-200/80 dark:border-surface-800 flex flex-wrap items-center justify-between gap-3"
                        >
                            <!-- Caso con Acta Firmada -->
                            <div v-if="item.acta" class="flex items-center gap-2">
                                <span class="text-xs text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1">
                                    <i class="pi pi-verified"></i> Documento respaldatorio oficial disponible
                                </span>
                                <a
                                    :href="getStorageUrl(item.acta.archivo_path)"
                                    target="_blank"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-900 hover:bg-surface-800 text-white dark:bg-primary-600 dark:hover:bg-primary-700 text-xs font-bold shadow-xs transition-colors"
                                >
                                    <i class="pi pi-download"></i>
                                    <span>Ver / Descargar Acta Firmada</span>
                                </a>
                            </div>

                            <!-- Caso sin Acta -->
                            <div v-else class="flex flex-wrap items-center justify-between gap-3 w-full">
                                <div class="text-xs text-amber-800 dark:text-amber-300 flex items-center gap-1.5">
                                    <i class="pi pi-info-circle font-bold"></i>
                                    <span>Reunión reglamentaria. Al finalizar, debe adjuntarse el acta con los acuerdos técnicos y firmas correspondientes.</span>
                                </div>
                                <Button
                                    label="Subir Acta de Reunión"
                                    icon="pi pi-upload"
                                    severity="success"
                                    size="small"
                                    class="!font-bold !text-xs !py-1.5 !px-3 shadow-xs"
                                    @click="emit('abrir-acta', item.raw)"
                                />
                            </div>
                        </div>

                        <!-- Footer con usuario que registró -->
                        <div class="pt-2 flex items-center justify-between text-[11px] text-surface-500 font-medium">
                            <span class="flex items-center gap-1">
                                <i class="pi pi-user text-[10px]"></i>
                                <span>Coordinado por: <strong>{{ item.user }}</strong></span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
