<script setup>
import { ref, computed, onMounted } from 'vue';
import { useAuthStore } from '@/stores/auth';
import ModalCambiarPassword from '@/components/perfil/ModalCambiarPassword.vue';

const authStore = useAuthStore();

const loading = ref(false);
const modalPasswordVisible = ref(false);

const user = computed(() => authStore.user || {});

const userInitials = computed(() => {
    if (user.value.alias) return user.value.alias.toUpperCase();
    if (user.value.name) {
        const parts = user.value.name.trim().split(/\s+/);
        return (parts[0][0] + (parts[1] ? parts[1][0] : '')).toUpperCase();
    }
    return 'US';
});

const getRolSeverity = (rol) => {
    switch (rol) {
        case 'Administrador':
            return 'contrast';
        case 'Tecnico Comercial':
            return 'info';
        case 'Tecnico UAF':
            return 'warn';
        case 'Tecnico Legal':
            return 'secondary';
        default:
            return 'secondary';
    }
};

const areaDependencia = computed(() => {
    const roles = Array.isArray(user.value.roles) ? user.value.roles : [];
    if (roles.includes('Administrador')) return 'Dirección General / Administración';
    if (roles.includes('Tecnico Comercial')) return 'Área Comercial y Mercadeo';
    if (roles.includes('Tecnico UAF')) return 'Unidad Administrativa Financiera (UAF)';
    if (roles.includes('Tecnico Legal')) return 'Área Jurídica y Legal';
    return 'Campo Ferial Chuquiago Marka';
});

onMounted(async () => {
    loading.value = true;
    try {
        await authStore.fetchMe();
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="card p-0 overflow-hidden shadow-sm border border-surface-200 dark:border-surface-700 rounded-xl bg-white dark:bg-surface-900">
        <!-- CABECERA INSTITUCIONAL (misma jerarquía visual que UsuarioList y Espacios) -->
        <div class="p-5 border-b border-surface-200 dark:border-surface-700 flex flex-col md:flex-row justify-between md:items-center gap-3">
            <div>
                <h1 class="text-xl font-bold text-surface-900 dark:text-surface-0 m-0">
                    Mi Perfil Institucional
                </h1>
                <p class="text-sm text-surface-500 mt-0.5 m-0">
                    Ficha oficial de registro de funcionario, rol funcional y credenciales de acceso.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <Button
                    label="Cambiar Contraseña"
                    icon="pi pi-lock"
                    severity="primary"
                    @click="modalPasswordVisible = true"
                />
            </div>
        </div>

        <!-- HERO / CREDENCIAL DEL FUNCIONARIO -->
        <div class="p-6 bg-surface-50 dark:bg-surface-800/40 border-b border-surface-200 dark:border-surface-700">
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
                <!-- Avatar distintivo con iniciales -->
                <div class="w-20 h-20 rounded-2xl bg-primary/10 border-2 border-primary/20 text-primary flex items-center justify-center text-2xl font-black shadow-sm flex-shrink-0 select-none">
                    {{ userInitials }}
                </div>

                <!-- Datos de cabecera -->
                <div class="flex-1 text-center sm:text-left space-y-2">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 justify-between">
                        <div>
                            <h2 class="text-xl font-bold text-surface-900 dark:text-surface-0 m-0 leading-tight">
                                {{ user.name || 'Cargando datos...' }}
                            </h2>
                            <p class="text-sm text-surface-500 m-0 mt-0.5">
                                @{{ user.username || '-' }}
                            </p>
                        </div>

                        <!-- Tag de Estado de la Cuenta -->
                        <div class="self-center sm:self-start">
                            <Tag
                                :severity="user.activo ? 'success' : 'danger'"
                                :value="user.activo ? 'Cuenta Activa' : 'Cuenta Inactiva'"
                                :icon="user.activo ? 'pi pi-check-circle' : 'pi pi-times-circle'"
                                class="text-xs px-2.5 py-1"
                            />
                        </div>
                    </div>

                    <!-- Roles y Sigla CITE -->
                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 pt-1">
                        <Tag
                            v-for="rol in (user.roles || [])"
                            :key="rol"
                            :value="rol"
                            :severity="getRolSeverity(rol)"
                            class="text-xs px-2.5 py-0.5"
                        />

                        <span
                            v-if="user.alias"
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-surface-200 dark:bg-surface-700 text-surface-700 dark:text-surface-200 text-xs font-semibold"
                            title="Sigla oficial para CITE"
                        >
                            <i class="pi pi-tag text-xs" />
                            CITE: {{ user.alias }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- CUERPO: ESPECIFICACIONES DE LA FICHA INSTITUCIONAL (Sólo Lectura) -->
        <div class="p-6">
            <h3 class="text-xs font-bold text-surface-500 uppercase tracking-wider mb-4">
                Datos Oficiales del Funcionario
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- Nombre Oficial -->
                <div class="p-4 rounded-xl border border-surface-200 dark:border-surface-700 bg-white dark:bg-surface-900 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold text-surface-500 uppercase tracking-wider block mb-1">
                            Nombre Completo
                        </span>
                        <span class="text-sm font-semibold text-surface-900 dark:text-surface-0 block">
                            {{ user.name || '-' }}
                        </span>
                    </div>
                    <span class="text-xs text-surface-400 mt-2 block">
                        Registrado oficialmente en el sistema
                    </span>
                </div>

                <!-- Usuario -->
                <div class="p-4 rounded-xl border border-surface-200 dark:border-surface-700 bg-white dark:bg-surface-900 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold text-surface-500 uppercase tracking-wider block mb-1">
                            Usuario de Acceso
                        </span>
                        <span class="text-sm font-semibold text-surface-900 dark:text-surface-0 block">
                            @{{ user.username || '-' }}
                        </span>
                    </div>
                    <span class="text-xs text-surface-400 mt-2 block">
                        Identificador único para inicio de sesión
                    </span>
                </div>

                <!-- Correo -->
                <div class="p-4 rounded-xl border border-surface-200 dark:border-surface-700 bg-white dark:bg-surface-900 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold text-surface-500 uppercase tracking-wider block mb-1">
                            Correo Institucional
                        </span>
                        <span class="text-sm font-semibold text-surface-900 dark:text-surface-0 block truncate" :title="user.email">
                            {{ user.email || '-' }}
                        </span>
                    </div>
                    <span class="text-xs text-surface-400 mt-2 block">
                        Canal oficial de notificaciones
                    </span>
                </div>

                <!-- Sigla CITE -->
                <div class="p-4 rounded-xl border border-surface-200 dark:border-surface-700 bg-white dark:bg-surface-900 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold text-surface-500 uppercase tracking-wider block mb-1">
                            Sigla / CITE Oficial
                        </span>
                        <span class="text-sm font-semibold text-surface-900 dark:text-surface-0 block">
                            {{ user.alias || 'Sin sigla asignada' }}
                        </span>
                    </div>
                    <span class="text-xs text-surface-400 mt-2 block">
                        Prefijo para emisión de cotizaciones y notas
                    </span>
                </div>

                <!-- Dependencia / Área -->
                <div class="p-4 rounded-xl border border-surface-200 dark:border-surface-700 bg-white dark:bg-surface-900 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold text-surface-500 uppercase tracking-wider block mb-1">
                            Área / Dependencia
                        </span>
                        <span class="text-sm font-semibold text-surface-900 dark:text-surface-0 block">
                            {{ areaDependencia }}
                        </span>
                    </div>
                    <span class="text-xs text-surface-400 mt-2 block">
                        Campo Ferial Chuquiago Marka
                    </span>
                </div>

                <!-- Roles Asignados -->
                <div class="p-4 rounded-xl border border-surface-200 dark:border-surface-700 bg-white dark:bg-surface-900 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold text-surface-500 uppercase tracking-wider block mb-1">
                            Rol Funcional
                        </span>
                        <div class="flex flex-wrap gap-1 mt-1">
                            <Tag
                                v-for="rol in (user.roles || [])"
                                :key="rol"
                                :value="rol"
                                :severity="getRolSeverity(rol)"
                                class="text-xs"
                            />
                            <span v-if="!user.roles || user.roles.length === 0" class="text-sm text-surface-500">
                                Sin rol asignado
                            </span>
                        </div>
                    </div>
                    <span class="text-xs text-surface-400 mt-2 block">
                        Nivel de privilegios y permisos en módulos
                    </span>
                </div>
            </div>

            <!-- ALERTA INFORMATIVA INSTITUCIONAL -->
            <div class="mt-6 p-4 rounded-xl bg-blue-50/70 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-900/50 flex items-start gap-3">
                <i class="pi pi-info-circle text-blue-600 dark:text-blue-400 text-lg mt-0.5 flex-shrink-0" />
                <div class="text-xs text-blue-900 dark:text-blue-200 leading-relaxed">
                    <strong class="font-semibold block mb-0.5">Nota sobre la actualización de datos institucionales:</strong>
                    Por motivos de seguridad y trazabilidad institucional, los datos de filiación oficial (nombre, usuario, correo institucional y sigla CITE), así como los roles asignados, son gestionados exclusivamente por el Administrador del Sistema. Si requiere actualizar algún dato, solicítelo mediante el canal oficial correspondiente.
                </div>
            </div>
        </div>

        <!-- MODAL PARA CAMBIAR CONTRASEÑA -->
        <ModalCambiarPassword
            v-model:visible="modalPasswordVisible"
        />
    </div>
</template>
