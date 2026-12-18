<script setup>
import { useLayout } from '@/layout/composables/layout';

// Pantallas sin sesión (inicio de sesión, página no encontrada): solo modo claro/oscuro.
// La paleta y el tema son exclusivos del Administrador y se cambian desde el menú del usuario (AppTopbar).
const { toggleDarkMode, isDarkTheme } = useLayout();
</script>

<template>
    <div class="fixed flex gap-4 top-8 right-8">
        <Button type="button" @click="toggleDarkMode" rounded :icon="isDarkTheme ? 'pi pi-moon' : 'pi pi-sun'" severity="secondary" />
    </div>
</template>
