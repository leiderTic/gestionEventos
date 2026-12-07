<template>
    <!-- Aviso único de la aplicación (useAvisar): un solo botón; el de éxito se cierra solo -->
    <Dialog
        :visible="estadoAviso.visible"
        modal
        :header="estadoAviso.titulo"
        :style="{ width: '28rem' }"
        :breakpoints="{ '640px': '92vw' }"
        :draggable="false"
        @update:visible="(v) => !v && cerrarAviso()"
    >
        <div class="flex items-start gap-3.5">
            <span
                class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                :class="{
                    'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300': estadoAviso.severity === 'warn',
                    'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300': estadoAviso.severity === 'danger',
                    'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300': estadoAviso.severity === 'success',
                    'bg-primary/10 text-primary': !['warn', 'danger', 'success'].includes(estadoAviso.severity)
                }"
            >
                <i :class="[estadoAviso.icono, 'text-lg']"></i>
            </span>
            <div class="flex flex-col gap-1.5">
                <p class="text-sm text-surface-800 dark:text-surface-100 m-0 leading-relaxed">{{ estadoAviso.mensaje }}</p>
                <p v-if="estadoAviso.detalle" class="text-sm text-surface-600 dark:text-surface-400 m-0 leading-relaxed">{{ estadoAviso.detalle }}</p>
            </div>
        </div>
        <!-- Tiempo restante del cierre automático -->
        <div v-if="estadoAviso.cierreAutomatico" :key="estadoAviso.mensaje" class="mt-4 h-1 rounded-full bg-surface-100 dark:bg-surface-800 overflow-hidden">
            <div class="aviso-progreso h-full bg-emerald-500" :style="{ animationDuration: `${CIERRE_AUTOMATICO_MS}ms` }"></div>
        </div>
        <template #footer>
            <Button label="Aceptar" :severity="estadoAviso.severity === 'danger' ? 'danger' : estadoAviso.severity === 'warn' ? 'warn' : 'success'" autofocus @click="cerrarAviso" />
        </template>
    </Dialog>
</template>

<script setup>
import { estadoAviso, cerrarAviso, CIERRE_AUTOMATICO_MS } from '@/composables/useAvisar';
</script>

<style scoped>
.aviso-progreso {
    animation-name: aviso-cuenta-atras;
    animation-timing-function: linear;
    animation-fill-mode: forwards;
}
@keyframes aviso-cuenta-atras {
    from { width: 100%; }
    to { width: 0%; }
}
</style>
