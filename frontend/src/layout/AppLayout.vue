<script setup>
import { useLayout } from '@/layout/composables/layout';
import { computed } from 'vue';
import AppFooter from './AppFooter.vue';
import AppSidebar from './AppSidebar.vue';
import AppTopbar from './AppTopbar.vue';
import AvisoGlobal from '@/components/AvisoGlobal.vue';

const { layoutConfig, layoutState, hideMobileMenu } = useLayout();

const containerClass = computed(() => {
    return {
        'layout-overlay': layoutConfig.menuMode === 'overlay',
        'layout-static': layoutConfig.menuMode === 'static',
        'layout-overlay-active': layoutState.overlayMenuActive,
        'layout-mobile-active': layoutState.mobileMenuActive,
        'layout-static-inactive': layoutState.staticMenuInactive
    };
});

// Tono del ícono del ConfirmDialog global: severidad del diálogo o del botón de acción
const tono = (message) => message.severity || message.acceptProps?.severity || 'primary';
</script>

<template>
    <div class="layout-wrapper" :class="containerClass">
        <AppTopbar />
        <AppSidebar />
        <div class="layout-main-container">
            <div class="layout-main">
                <router-view :key="$route.fullPath" />
            </div>
            <AppFooter />
        </div>
        <div class="layout-mask animate-fadein" @click="hideMobileMenu" />
    </div>
    <Toast />

    <!-- Aviso único de la aplicación (useAvisar): registro exitoso o error, un solo botón -->
    <AvisoGlobal />

    <!-- Diálogo de confirmación único de la aplicación (useConfirmar): solo para preguntas con Confirmar / Cancelar -->
    <ConfirmDialog :style="{ width: '30rem' }" :breakpoints="{ '640px': '92vw' }">
        <template #message="{ message }">
            <div class="flex items-start gap-3.5">
                <span
                    class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                    :class="{
                        'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300': tono(message) === 'warn',
                        'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300': tono(message) === 'danger',
                        'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300': tono(message) === 'success',
                        'bg-primary/10 text-primary': !['warn', 'danger', 'success'].includes(tono(message))
                    }"
                >
                    <i :class="[message.icon || 'pi pi-question-circle', 'text-lg']"></i>
                </span>
                <div class="flex flex-col gap-1.5">
                    <p class="text-sm text-surface-800 dark:text-surface-100 m-0 leading-relaxed">{{ message.message }}</p>
                    <p v-if="message.detalle" class="text-sm text-surface-600 dark:text-surface-400 m-0 leading-relaxed">{{ message.detalle }}</p>
                </div>
            </div>
        </template>
    </ConfirmDialog>
</template>
