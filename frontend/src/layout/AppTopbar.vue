<script setup>
import { useLayout } from "@/layout/composables/layout";
import logoCfchm from "@/assets/logo-cfchm.png";
import AppNotificaciones from "@/components/layout/AppNotificaciones.vue";
import { ref } from "vue";
import { useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth";

const { toggleMenu } = useLayout();
const router = useRouter();
const authStore = useAuthStore();
const op = ref();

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

            <!-- 2. Clásico Botón de Usuario (Perfil y Salir) -->
            <button
                type="button"
                class="layout-topbar-action flex items-center justify-center cursor-pointer transition-colors"
                @click="toggleProfile"
                title="Mi Cuenta y Opciones"
            >
                <i class="pi pi-user text-lg"></i>
            </button>

            <!-- Popover de Perfil y Salir -->
            <Popover ref="op">
                <div class="flex flex-col gap-4 w-[18rem]">
                    <div>
                        <span class="font-bold block mb-2 text-surface-500 dark:text-surface-400 text-xs uppercase tracking-wider">Usuario</span>
                        <div class="flex items-center gap-3 p-3 bg-surface-100 dark:bg-surface-800 rounded-xl">
                            <Avatar
                                :label="authStore.user?.alias || (authStore.user?.name ? authStore.user.name.substring(0, 2).toUpperCase() : 'U')"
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
