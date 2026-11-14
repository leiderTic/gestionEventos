<script setup>
import { ref, reactive } from 'vue';
import { useToast } from 'primevue/usetoast';
import authService from '@/services/auth.service';

const props = defineProps({
    visible: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['update:visible', 'password-updated']);

const toast = useToast();
const loading = ref(false);

const form = reactive({
    current_password: '',
    password: '',
    password_confirmation: ''
});

const resetForm = () => {
    form.current_password = '';
    form.password = '';
    form.password_confirmation = '';
};

const cerrarModal = () => {
    resetForm();
    emit('update:visible', false);
};

const guardarPassword = async () => {
    if (!form.current_password || !form.password || !form.password_confirmation) {
        toast.add({
            severity: 'warn',
            summary: 'Campos requeridos',
            detail: 'Debe completar todos los campos de contraseña.',
            life: 3000
        });
        return;
    }

    if (form.password.length < 8) {
        toast.add({
            severity: 'warn',
            summary: 'Contraseña débil',
            detail: 'La nueva contraseña debe tener al menos 8 caracteres.',
            life: 3000
        });
        return;
    }

    if (form.password !== form.password_confirmation) {
        toast.add({
            severity: 'error',
            summary: 'No coinciden',
            detail: 'La confirmación no coincide con la nueva contraseña.',
            life: 3000
        });
        return;
    }

    loading.value = true;
    try {
        await authService.actualizarPassword({
            current_password: form.current_password,
            password: form.password,
            password_confirmation: form.password_confirmation
        });

        toast.add({
            severity: 'success',
            summary: 'Contraseña actualizada',
            detail: 'Su contraseña ha sido modificada satisfactoriamente.',
            life: 3000
        });

        emit('password-updated');
        cerrarModal();
    } catch (e) {
        const errorMsg = e.response?.data?.message || 'Error al cambiar la contraseña. Verifique su contraseña actual.';
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: errorMsg,
            life: 4000
        });
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <Dialog
        :visible="visible"
        modal
        header="Cambiar Contraseña"
        :style="{ width: '92vw', maxWidth: '460px' }"
        :closable="!loading"
        @update:visible="(val) => { if (!val) cerrarModal(); }"
    >
        <template #header>
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold">
                    <i class="pi pi-lock text-base" />
                </div>
                <div>
                    <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0">
                        Cambiar Contraseña
                    </h3>
                    <p class="text-xs text-surface-500 m-0">
                        Actualice sus credenciales de acceso institucional.
                    </p>
                </div>
            </div>
        </template>

        <form @submit.prevent="guardarPassword" class="flex flex-col gap-4 pt-2">
            <div class="flex flex-col gap-1.5">
                <label for="current_password" class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                    Contraseña Actual <span class="text-red-500">*</span>
                </label>
                <Password
                    id="current_password"
                    v-model="form.current_password"
                    :feedback="false"
                    toggleMask
                    placeholder="Ingresa tu contraseña actual"
                    fluid
                    :disabled="loading"
                    autofocus
                />
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="new_password" class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                    Nueva Contraseña <span class="text-red-500">*</span>
                </label>
                <Password
                    id="new_password"
                    v-model="form.password"
                    toggleMask
                    placeholder="Mínimo 8 caracteres"
                    fluid
                    :disabled="loading"
                    promptLabel="Ingrese una clave segura"
                    weakLabel="Demasiado simple"
                    mediumLabel="Aceptable"
                    strongLabel="Segura"
                />
                <span class="text-xs text-surface-500">Mínimo 8 caracteres.</span>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="password_confirmation" class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                    Confirmar Nueva Contraseña <span class="text-red-500">*</span>
                </label>
                <Password
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    :feedback="false"
                    toggleMask
                    placeholder="Repita la nueva contraseña"
                    fluid
                    :disabled="loading"
                />
            </div>
        </form>

        <template #footer>
            <div class="flex justify-end gap-2 pt-2">
                <Button
                    label="Cancelar"
                    icon="pi pi-times"
                    severity="secondary"
                    outlined
                    :disabled="loading"
                    @click="cerrarModal"
                />
                <Button
                    label="Guardar Contraseña"
                    icon="pi pi-check"
                    severity="primary"
                    :loading="loading"
                    @click="guardarPassword"
                />
            </div>
        </template>
    </Dialog>
</template>
