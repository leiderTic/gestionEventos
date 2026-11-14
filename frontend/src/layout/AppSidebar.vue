<script setup>
import { useLayout } from "@/layout/composables/layout";
import { onBeforeUnmount, ref, watch } from "vue";
import { useRoute } from "vue-router";
import AppMenu from "./AppMenu.vue";
import AppConfigurator from "./AppConfigurator.vue";
import { useAuthStore } from "@/stores/auth";

const { layoutState, isDesktop, hasOpenOverlay, toggleDarkMode, isDarkTheme } = useLayout();
const route = useRoute();
const authStore = useAuthStore();
const sidebarRef = ref(null);
const configPopover = ref(null);
let outsideClickListener = null;

const toggleConfigPopover = (event) => {
    configPopover.value?.toggle(event);
};

watch(
    () => route.path,
    (newPath) => {
        if (isDesktop()) layoutState.activePath = null;
        else layoutState.activePath = newPath;

        layoutState.overlayMenuActive = false;
        layoutState.mobileMenuActive = false;
        layoutState.menuHoverActive = false;
    },
    { immediate: true }
);

watch(hasOpenOverlay, (newVal) => {
    if (isDesktop()) {
        if (newVal) bindOutsideClickListener();
        else unbindOutsideClickListener();
    }
});

const bindOutsideClickListener = () => {
    if (!outsideClickListener) {
        outsideClickListener = (event) => {
            if (isOutsideClicked(event)) {
                layoutState.overlayMenuActive = false;
            }
        };

        document.addEventListener("click", outsideClickListener);
    }
};

const unbindOutsideClickListener = () => {
    if (outsideClickListener) {
        document.removeEventListener("click", outsideClickListener);
        outsideClickListener = null;
    }
};

const isOutsideClicked = (event) => {
    const topbarButtonEl = document.querySelector(".layout-menu-button");

    return !(sidebarRef.value.isSameNode(event.target) || sidebarRef.value.contains(event.target) || topbarButtonEl?.isSameNode(event.target) || topbarButtonEl?.contains(event.target));
};

onBeforeUnmount(() => {
    unbindOutsideClickListener();
});
</script>

<template>
    <div ref="sidebarRef" class="layout-sidebar flex flex-col justify-between">
        <!-- Navegación del Menú -->
        <div class="overflow-y-auto flex-1 pr-1 pb-2">
            <AppMenu />
        </div>

        <!-- Footer del Sidebar: Preferencias de Usuario y Personalización -->
        <div class="pt-3 pb-1 border-t border-surface-200 dark:border-surface-800 mt-auto flex flex-col gap-2">
            <!-- 1. Interruptor Modo Claro / Modo Oscuro (Para TODOS los usuarios con persistencia) -->
            <button
                type="button"
                @click="toggleDarkMode"
                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition-all bg-surface-100 hover:bg-surface-200 dark:bg-surface-800 dark:hover:bg-surface-700 text-surface-700 dark:text-surface-200 cursor-pointer border border-surface-200 dark:border-surface-700 shadow-2xs"
                :title="isDarkTheme ? 'Cambiar a Modo Claro' : 'Cambiar a Modo Oscuro'"
            >
                <span class="flex items-center gap-2">
                    <i :class="['pi text-sm transition-transform', isDarkTheme ? 'pi-moon text-indigo-400 rotate-12' : 'pi-sun text-amber-500 hover:rotate-45']"></i>
                    <span>{{ isDarkTheme ? "Modo Oscuro" : "Modo Claro" }}</span>
                </span>
                <span
                    class="text-[10px] uppercase font-black px-2 py-0.5 rounded-full"
                    :class="isDarkTheme ? 'bg-indigo-900/40 text-indigo-300 border border-indigo-700/50' : 'bg-amber-100 text-amber-800 border border-amber-300'"
                >
                    {{ isDarkTheme ? "Oscuro" : "Claro" }}
                </span>
            </button>

            <!-- 2. Botón Paleta de Colores (Exclusivo para ADMINISTRADOR) -->
            <div v-if="authStore.isAdmin" class="relative">
                <button
                    type="button"
                    @click="toggleConfigPopover"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition-all bg-primary/10 hover:bg-primary/20 text-primary dark:text-primary-400 cursor-pointer border border-primary/20 shadow-2xs"
                    title="Personalización de Tema (Exclusivo Administrador)"
                >
                    <span class="flex items-center gap-2">
                        <i class="pi pi-palette text-sm"></i>
                        <span>Paleta y Tema</span>
                    </span>
                    <span class="text-[10px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded bg-primary/20 text-primary dark:text-primary-300">
                        Admin
                    </span>
                </button>

                <!-- Popover del Configurator anclado al botón -->
                <Popover ref="configPopover" class="!p-0 !border-none !shadow-2xl">
                    <AppConfigurator />
                </Popover>
            </div>
        </div>
    </div>
</template>
