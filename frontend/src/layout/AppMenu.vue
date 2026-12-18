<script setup>
import { ref, computed, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useLayout } from '@/layout/composables/layout';

const route = useRoute();
const authStore = useAuthStore();
const { layoutState } = useLayout();

// Estado de acordeón reactivo para cada sección desplegable
const openSections = ref({
    comercial: false,
    financiera: false,
    juridica: false,
    reportes: false,
    recinto: false,
    sistema: false
});

const toggleSection = (key) => {
    openSections.value[key] = !openSections.value[key];
};

const onItemClick = () => {
    layoutState.overlayMenuActive = false;
    layoutState.mobileMenuActive = false;
    layoutState.menuHoverActive = false;
};

// 1. Enlaces Directos Superiores (Visibles para TODOS los usuarios, afuera sin cabecera de sección)
const enlacesDirectosSuperiores = [
    { label: 'Dashboard', icon: 'pi pi-fw pi-chart-bar', to: '/admin/dashboard' },
    { label: 'Calendario de Ocupación', icon: 'pi pi-fw pi-calendar', to: '/admin/calendario' }
];

// 2. Secciones con Submenús Desplegables según el Rol del Usuario
const seccionesColapsables = computed(() => {
    const secciones = [];

    // A. Gestión Comercial (Comercial y Administrador)
    const comercialItems = [];
    if (authStore.can('cotizaciones.crear')) {
        comercialItems.push({
            label: 'Nueva Cotización',
            icon: 'pi pi-fw pi-plus-circle',
            to: '/admin/cotizacion/nueva'
        });
    }
    if (authStore.can(['cotizaciones.ver_propias', 'cotizaciones.crear'])) {
        comercialItems.push({
            label: 'Mis Cotizaciones',
            icon: 'pi pi-fw pi-file',
            to: '/admin/cotizacion/mias'
        });
    }
    if (authStore.can('cotizaciones.ver_todas')) {
        comercialItems.push({
            label: 'Control de Cotizaciones',
            icon: 'pi pi-fw pi-inbox',
            to: '/admin/cotizacion'
        });
    }
    if (authStore.can(['cotizaciones.crear', 'cotizaciones.ver_todas', 'cotizaciones.ver_propias', 'catalogos.gestionar'])) {
        comercialItems.push({
            label: 'Clientes',
            icon: 'pi pi-fw pi-users',
            to: '/admin/clientes'
        });
        comercialItems.push({
            label: 'Instituciones',
            icon: 'pi pi-fw pi-building',
            to: '/admin/instituciones'
        });
    }
    if (comercialItems.length > 0) {
        secciones.push({
            key: 'comercial',
            label: 'Gestión Comercial',
            icon: 'pi pi-fw pi-briefcase',
            items: comercialItems
        });
    }

    // B. Gestión Financiera (Técnico UAF y Administrador)
    const uafItems = [];
    if (authStore.can(['uaf.ver_con_boucher', 'uaf.subir_c21_factura'])) {
        uafItems.push({
            label: 'Validación y Facturación C21',
            icon: 'pi pi-fw pi-money-bill',
            to: '/admin/financiera'
        });
    }
    if (uafItems.length > 0) {
        secciones.push({
            key: 'financiera',
            label: 'Gestión Financiera (UAF)',
            icon: 'pi pi-fw pi-receipt',
            items: uafItems
        });
    }

    // C. Gestión Jurídica (Técnico Legal y Administrador)
    const legalItems = [];
    if (authStore.can(['legal.ver_pagadas', 'legal.revisar', 'contratos.gestionar'])) {
        legalItems.push({
            label: 'Revisión y Contratos',
            icon: 'pi pi-fw pi-file-edit',
            to: '/admin/legal'
        });
    }
    if (legalItems.length > 0) {
        secciones.push({
            key: 'juridica',
            label: 'Gestión Jurídica',
            icon: 'pi pi-fw pi-shield',
            items: legalItems
        });
    }

    // D. Reportes (Jefe y Administrador)
    const reportesItems = [];
    if (authStore.can('reportes.ver')) {
        reportesItems.push({ label: 'Cartera por técnico', icon: 'pi pi-fw pi-users', to: '/admin/reportes/cartera' });
        reportesItems.push({ label: 'Avance de expedientes', icon: 'pi pi-fw pi-sort-amount-down', to: '/admin/reportes/avance' });
        reportesItems.push({ label: 'Pago del anticipo', icon: 'pi pi-fw pi-check-circle', to: '/admin/reportes/anticipo' });
        reportesItems.push({ label: 'Cotizado y recaudado', icon: 'pi pi-fw pi-wallet', to: '/admin/reportes/recaudacion' });
    }
    if (reportesItems.length > 0) {
        secciones.push({
            key: 'reportes',
            label: 'Reportes',
            icon: 'pi pi-fw pi-chart-pie',
            items: reportesItems
        });
    }

    // E. Recintos y Catálogos (Administrador)
    const recintoItems = [];
    if (authStore.can('catalogos.gestionar')) {
        recintoItems.push({ label: 'Espacios y Tarifas', icon: 'pi pi-fw pi-building', to: '/admin/espacios' });
        recintoItems.push({ label: 'Servicios Adicionales', icon: 'pi pi-fw pi-box', to: '/admin/servicios' });
        recintoItems.push({ label: 'Diseñador de Plantillas', icon: 'pi pi-fw pi-palette', to: '/admin/plantillas-documentos' });
    }
    if (recintoItems.length > 0) {
        secciones.push({
            key: 'recinto',
            label: 'Recinto y Catálogos',
            icon: 'pi pi-fw pi-building',
            items: recintoItems
        });
    }

    // F. Configuración del Sistema (Administrador)
    const sistemaItems = [];
    if (authStore.can('usuarios.gestionar')) {
        sistemaItems.push({ label: 'Usuarios y Roles', icon: 'pi pi-fw pi-users', to: '/admin/usuarios' });
        sistemaItems.push({ label: 'Bitácora y Auditoría', icon: 'pi pi-fw pi-shield', to: '/admin/bitacora' });
    }
    if (sistemaItems.length > 0) {
        secciones.push({
            key: 'sistema',
            label: 'Configuración',
            icon: 'pi pi-fw pi-cog',
            items: sistemaItems
        });
    }

    return secciones;
});

// Sincronizar apertura automática de la sección correspondiente cuando cambia la ruta
watch(
    () => route.path,
    (currentPath) => {
        seccionesColapsables.value.forEach((sec) => {
            if (sec.items && sec.items.some((item) => item.to === currentPath)) {
                openSections.value[sec.key] = true;
            }
        });
    },
    { immediate: true }
);

// Verificar si alguna ruta hija de la sección está activa
const isSectionActive = (sec) => {
    return sec.items && sec.items.some((item) => route.path === item.to || (item.to !== '/admin/cotizacion' && route.path.startsWith(item.to)));
};

// 3. Enlace Directo Inferior (Visible para TODOS los usuarios, afuera sin cabecera)
const enlacesDirectosInferiores = [
    { label: 'Mi Perfil', icon: 'pi pi-fw pi-user', to: '/admin/perfil' }
];
</script>

<template>
    <div class="flex flex-col gap-1 py-1">
        <!-- 1. ENLACES DIRECTOS SUPERIORES (Dashboard, Calendario) -->
        <ul class="m-0 p-0 list-none space-y-0.5">
            <li v-for="item in enlacesDirectosSuperiores" :key="item.to">
                <router-link
                    :to="item.to"
                    @click="onItemClick"
                    exactActiveClass="!bg-primary-50 dark:!bg-primary-950/40 !text-primary !font-bold shadow-2xs"
                    class="group flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold text-surface-700 dark:text-surface-200 hover:bg-surface-100 dark:hover:bg-surface-800 transition-all cursor-pointer"
                >
                    <div class="w-6 h-6 rounded-lg flex items-center justify-center text-surface-500 dark:text-surface-400 group-hover:text-primary transition-colors shrink-0">
                        <i :class="item.icon" class="text-base" />
                    </div>
                    <span class="flex-1 truncate tracking-tight">{{ item.label }}</span>
                </router-link>
            </li>
        </ul>

        <!-- Separador sutil -->
        <div v-if="seccionesColapsables.length > 0" class="my-2 mx-1 border-t border-surface-200/80 dark:border-surface-800/80"></div>

        <!-- 2. SECCIONES DESPLEGABLES EJECUTIVAS (Acordeón fluido y elegante) -->
        <div v-for="sec in seccionesColapsables" :key="sec.key" class="space-y-0.5">
            <!-- Botón Cabecera de la Sección -->
            <button
                type="button"
                @click="toggleSection(sec.key)"
                class="w-full flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl text-sm font-semibold transition-all cursor-pointer text-left select-none group"
                :class="[
                    openSections[sec.key] || isSectionActive(sec)
                        ? 'text-surface-900 dark:text-surface-0 bg-surface-100/70 dark:bg-surface-800/40'
                        : 'text-surface-700 dark:text-surface-300 hover:bg-surface-100/60 dark:hover:bg-surface-800/50'
                ]"
            >
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <div
                        class="w-6 h-6 rounded-lg flex items-center justify-center text-surface-500 dark:text-surface-400 group-hover:text-primary transition-colors shrink-0"
                        :class="{ '!text-primary dark:!text-primary-400': isSectionActive(sec) }"
                    >
                        <i :class="sec.icon" class="text-base" />
                    </div>
                    <span class="truncate tracking-tight font-semibold text-sm">{{ sec.label }}</span>
                </div>
                <i
                    class="pi pi-chevron-down text-xs transition-transform duration-200 shrink-0 text-surface-400 group-hover:text-surface-600 dark:group-hover:text-surface-200"
                    :class="{ 'rotate-180 !text-primary': openSections[sec.key] }"
                />
            </button>

            <!-- Submenús Desplegables con Indentación Limpia (Sin líneas cortadas) -->
            <Transition name="layout-submenu">
                <ul
                    v-show="openSections[sec.key]"
                    class="m-0 pl-7 pr-1 py-1 space-y-0.5 list-none"
                >
                    <li v-for="child in sec.items" :key="child.label + '_' + child.to">
                        <router-link
                            :to="child.to"
                            @click="onItemClick"
                            exactActiveClass="!bg-primary-50 dark:!bg-primary-950/40 !text-primary !font-bold shadow-2xs"
                            class="group flex items-center gap-2.5 px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium text-surface-600 dark:text-surface-300 hover:text-surface-900 dark:hover:text-surface-0 hover:bg-surface-100 dark:hover:bg-surface-800 transition-all cursor-pointer"
                        >
                            <i :class="child.icon" class="text-xs text-surface-400 group-hover:text-primary transition-colors shrink-0" />
                            <span class="flex-1 truncate">{{ child.label }}</span>
                        </router-link>
                    </li>
                </ul>
            </Transition>
        </div>

        <!-- Separador sutil -->
        <div class="my-2 mx-1 border-t border-surface-200/80 dark:border-surface-800/80"></div>

        <!-- 3. ENLACE DIRECTO INFERIOR (Mi Perfil) -->
        <ul class="m-0 p-0 list-none space-y-0.5">
            <li v-for="item in enlacesDirectosInferiores" :key="item.to">
                <router-link
                    :to="item.to"
                    @click="onItemClick"
                    exactActiveClass="!bg-primary-50 dark:!bg-primary-950/40 !text-primary !font-bold shadow-2xs"
                    class="group flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold text-surface-700 dark:text-surface-200 hover:bg-surface-100 dark:hover:bg-surface-800 transition-all cursor-pointer"
                >
                    <div class="w-6 h-6 rounded-lg flex items-center justify-center text-surface-500 dark:text-surface-400 group-hover:text-primary transition-colors shrink-0">
                        <i :class="item.icon" class="text-base" />
                    </div>
                    <span class="flex-1 truncate tracking-tight">{{ item.label }}</span>
                </router-link>
            </li>
        </ul>
    </div>
</template>

<style scoped>
.layout-submenu-enter-from,
.layout-submenu-leave-to {
    max-height: 0;
    opacity: 0;
}

.layout-submenu-enter-to,
.layout-submenu-leave-from {
    max-height: 500px;
    opacity: 1;
}

.layout-submenu-leave-active {
    overflow: hidden;
    transition: max-height 0.25s cubic-bezier(0, 1, 0, 1), opacity 0.18s ease-out;
}

.layout-submenu-enter-active {
    overflow: hidden;
    transition: max-height 0.3s ease-in-out, opacity 0.2s ease-in;
}
</style>

