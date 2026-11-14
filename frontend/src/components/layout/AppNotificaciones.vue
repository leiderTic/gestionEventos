<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from "vue";
import { useRouter, useRoute } from "vue-router";
import { useNotificacionesStore } from "@/stores/notificaciones";
import { storeToRefs } from "pinia";

const router = useRouter();
const route = useRoute();
const notifStore = useNotificacionesStore();
const { total, notificaciones, loading } = storeToRefs(notifStore);
const popoverRef = ref(null);
let intervalId = null;

const togglePopover = (event) => {
    popoverRef.value?.toggle(event);
    if (!popoverRef.value?.visible) {
        notifStore.cargarPendientes();
    }
};

const irACotizacion = (notif) => {
    if (popoverRef.value) {
        popoverRef.value.hide();
    }
    if (notif.cotizacion_id) {
        router.push(`/admin/cotizacion/${notif.cotizacion_id}`);
    }
};

const formatMonto = (val) => {
    return Number(val || 0).toLocaleString("es-BO", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
};

// Refrescar automáticamente al cambiar de ruta
watch(() => route.path, () => {
    notifStore.cargarPendientes();
});

const ejecutarSondeo = () => {
    // Optimización de rendimiento: Si el usuario minimizó la ventana o cambió de pestaña, no consume servidor
    if (typeof document !== "undefined" && document.hidden) return;
    notifStore.cargarPendientes();
};

const onVisibilityChange = () => {
    // Cuando el usuario regresa a la pestaña, refresca al instante
    if (!document.hidden) notifStore.cargarPendientes();
};

onMounted(() => {
    notifStore.cargarPendientes();
    intervalId = setInterval(ejecutarSondeo, 45000);
    window.addEventListener("cfchm:refrescar-notificaciones", () => notifStore.cargarPendientes());
    document.addEventListener("visibilitychange", onVisibilityChange);
});

onBeforeUnmount(() => {
    if (intervalId) clearInterval(intervalId);
    window.removeEventListener("cfchm:refrescar-notificaciones", () => notifStore.cargarPendientes());
    document.removeEventListener("visibilitychange", onVisibilityChange);
});
</script>

<template>
    <div class="relative flex items-center">
        <!-- Botón Clásico de Campana de Notificaciones -->
        <button
            type="button"
            class="layout-topbar-action relative flex items-center justify-center cursor-pointer transition-colors"
            @click="togglePopover"
            title="Solicitudes Pendientes de Aprobación"
        >
            <i class="pi pi-bell text-lg"></i>

            <!-- Badge contador de pendientes (reactivo en tiempo real) -->
            <div
                v-if="total > 0"
                class="!flex absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-black rounded-full h-4.5 min-w-4.5 px-1 items-center justify-center shadow-xs pointer-events-none z-10 animate-pulse"
            >
                {{ total > 99 ? "99+" : total }}
            </div>
        </button>

        <!-- Popover Desplegable de Tareas / Solicitudes Pendientes -->
        <Popover ref="popoverRef" class="!p-0 !border-none !shadow-2xl">
            <div class="w-80 sm:w-96 bg-surface-0 dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-800 overflow-hidden shadow-xl">
                <!-- Cabecera -->
                <div class="p-3.5 bg-surface-50/80 dark:bg-surface-800/60 border-b border-surface-200 dark:border-surface-700 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="pi pi-bell text-primary font-bold text-sm"></i>
                        <span class="text-xs font-black uppercase tracking-wider text-surface-900 dark:text-surface-0">
                            Aprobaciones Pendientes
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-950/60 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-800">
                            {{ total }} pendientes
                        </span>
                    </div>

                    <button
                        type="button"
                        @click="notifStore.cargarPendientes"
                        class="p-1 rounded-lg text-surface-500 hover:text-surface-900 dark:hover:text-surface-0 hover:bg-surface-200 dark:hover:bg-surface-700 transition-colors cursor-pointer"
                        title="Actualizar bandeja"
                    >
                        <i :class="['pi pi-refresh text-xs', { 'animate-spin': loading }]"></i>
                    </button>
                </div>

                <!-- Lista de Notificaciones -->
                <div class="max-h-84 overflow-y-auto divide-y divide-surface-100 dark:divide-surface-800">
                    <!-- Estado Vacío -->
                    <div v-if="notificaciones.length === 0" class="py-8 px-4 text-center text-surface-500 dark:text-surface-400">
                        <div class="w-10 h-10 mx-auto rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-lg mb-2">
                            <i class="pi pi-check"></i>
                        </div>
                        <p class="text-xs font-bold text-surface-800 dark:text-surface-200 m-0">Al día sin pendientes</p>
                        <p class="text-[11px] text-surface-500 m-0 mt-0.5">No tienes expedientes esperando tu aprobación.</p>
                    </div>

                    <!-- Items de Notificación -->
                    <div
                        v-for="item in notificaciones"
                        :key="item.id"
                        class="p-3 hover:bg-surface-50 dark:hover:bg-surface-800/50 cursor-pointer transition-colors flex items-start gap-3 group"
                        @click="irACotizacion(item)"
                    >
                        <!-- Icono según tipo -->
                        <div
                            class="w-8 h-8 rounded-xl flex items-center justify-center text-sm font-bold shrink-0 mt-0.5"
                            :class="item.tipo === 'uaf_pago' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300'"
                        >
                            <i :class="item.icono"></i>
                        </div>

                        <!-- Detalle -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-1 mb-0.5">
                                <span class="text-xs font-black text-surface-900 dark:text-surface-0 truncate group-hover:text-primary transition-colors">
                                    {{ item.titulo }}
                                </span>
                                <span class="text-[10px] text-surface-400 font-medium shrink-0">
                                    {{ item.fecha }}
                                </span>
                            </div>

                            <p class="text-[11px] text-surface-600 dark:text-surface-300 m-0 truncate font-medium">
                                {{ item.subtitulo }}
                            </p>

                            <div class="mt-1 flex items-center justify-between text-[11px]">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-surface-400">
                                    {{ item.categoria }}
                                </span>
                                <span v-if="item.monto" class="font-black text-surface-900 dark:text-surface-100">
                                    Bs {{ formatMonto(item.monto) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer del Popover -->
                <div class="p-2.5 bg-surface-50/50 dark:bg-surface-800/30 border-t border-surface-200 dark:border-surface-700 text-center">
                    <span class="text-[10px] text-surface-400 font-semibold">
                        Haz clic en una solicitud para abrir el expediente
                    </span>
                </div>
            </div>
        </Popover>
    </div>
</template>
