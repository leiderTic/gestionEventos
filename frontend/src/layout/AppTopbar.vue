<script setup>
import { useLayout } from "@/layout/composables/layout";
import logoCfchm from "@/assets/logo-cfchm.png";
import AppNotificaciones from "@/components/layout/AppNotificaciones.vue";
import { ref, computed } from "vue";
import { useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth";

const { toggleMenu } = useLayout();
const router = useRouter();
const authStore = useAuthStore();
const op = ref();

const userInitials = computed(() => {
    if (authStore.user?.alias) return authStore.user.alias.toUpperCase();
    if (!authStore.user?.name) return 'U';
    const parts = authStore.user.name.trim().split(/\s+/);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return parts[0].substring(0, 2).toUpperCase();
});

const toggleProfile = (event) => {
    op.value?.toggle(event);
};

const irAPerfil = () => {
    if (op.value) op.value.hide();
    router.push("/admin/perfil");
};

const onLogout = () => {
    authStore.logout();
};
</script>

<template>
    <div class="layout-topbar">
        <!-- Logo y botón de colapso de menú -->
        <div class="layout-topbar-logo-container">
            <button class="layout-menu-button layout-topbar-action" @click="toggleMenu" title="Colapsar Menú">
                <i class="pi pi-bars"></i>
            </button>
            <router-link to="/admin/dashboard" class="layout-topbar-logo flex items-center gap-2">
                <img :src="logoCfchm" alt="Campo Ferial Chuquiago Marka" class="h-12 w-auto object-contain bg-white rounded px-2 py-0.5 shadow-2xs" />
            </router-link>
        </div>

        <!-- Acciones del Topbar a la derecha -->
        <div class="layout-topbar-actions flex items-center gap-2">
            <!-- 1. Campana de Notificaciones y Aprobaciones Pendientes -->
            <AppNotificaciones />

            <!-- 2. Botón de Usuario Ejecutivo (Icono/Avatar + Nombre a su lado) -->
            <button
                type="button"
                class="flex items-center gap-2.5 p-1 sm:px-3 sm:py-1.5 rounded-full hover:bg-surface-100 dark:hover:bg-surface-800 transition-all cursor-pointer border border-surface-200 dark:border-surface-700/80 select-none group shadow-2xs"
                @click="toggleProfile"
                title="Mi Cuenta y Opciones"
            >
                <!-- Avatar / Icono de Usuario -->
                <div class="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-xs shrink-0 border border-primary/20 group-hover:scale-105 transition-transform">
                    <span>{{ userInitials }}</span>
                </div>

                <!-- Nombre del Usuario & Rol a su lado -->
                <div class="hidden sm:flex flex-col text-left min-w-0 pr-1">
                    <span class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate max-w-[150px] leading-tight">
                        {{ authStore.user?.name || "Usuario" }}
                    </span>
                    <span class="text-[0.68rem] font-medium text-surface-500 dark:text-surface-400 truncate max-w-[150px] leading-none mt-0.5">
                        {{ authStore.userRoleSummary || "Usuario" }}
                    </span>
                </div>

                <!-- Flecha desplegable sutil -->
                <i class="hidden sm:block pi pi-chevron-down text-[0.65rem] text-surface-400 group-hover:text-surface-600 dark:group-hover:text-surface-200 transition-colors shrink-0"></i>
            </button>

            <!-- Popover de Perfil y Salir -->
            <Popover ref="op">
                <div class="flex flex-col gap-4 w-[18rem]">
                    <div>
                        <span class="font-bold block mb-2 text-surface-500 dark:text-surface-400 text-xs uppercase tracking-wider">Usuario</span>
                        <div class="flex items-center gap-3 p-3 bg-surface-100 dark:bg-surface-800 rounded-xl">
                            <Avatar
                                :label="userInitials"
                                size="large"
                                shape="circle"
                                class="bg-primary text-primary-contrast font-bold shrink-0"
                            />
                            <div class="flex flex-col min-w-0">
                                <span class="font-bold text-sm text-surface-900 dark:text-surface-0 truncate">{{ authStore.user?.name || "Usuario" }}</span>
                                <span class="text-xs text-surface-500 dark:text-surface-400 truncate">{{ authStore.user?.email || "@" + authStore.user?.username }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <div class="text-[11px] font-bold text-surface-500 uppercase tracking-wider px-1">Rol Asignado</div>
                        <div class="flex flex-wrap gap-1 px-1">
                            <span v-for="rol in authStore.roles" :key="rol" class="font-bold bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 px-2 py-0.5 rounded text-[11px]">
                                {{ rol }}
                            </span>
                            <span v-if="!authStore.roles || authStore.roles.length === 0" class="text-xs text-muted-color italic">Sin rol</span>
                        </div>
                    </div>

                    <div class="flex border-t border-surface-200 dark:border-surface-700 pt-3 gap-2">
                        <Button label="Mi Perfil" icon="pi pi-user-edit" severity="secondary" outlined class="flex-1 !text-xs !font-bold" @click="irAPerfil" />
                        <Button label="Cerrar Sesión" icon="pi pi-sign-out" severity="danger" class="flex-1 !text-xs !font-bold" @click="onLogout" />
                    </div>
                </div>
            </Popover>
        </div>
    </div>
</template>
