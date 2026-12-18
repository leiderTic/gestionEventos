<script setup>
// tarjetas: [{ titulo, valor, detalle, icono, ver?: { titulo, filtro } }]; las que traen `ver` abren sus expedientes
defineProps({
    tarjetas: { type: Array, required: true }
});

const emit = defineEmits(['ver']);
</script>

<template>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" :class="tarjetas.length > 3 ? 'xl:grid-cols-4' : 'xl:grid-cols-3'">
        <component
            :is="tarjeta.ver ? 'button' : 'div'"
            v-for="tarjeta in tarjetas"
            :key="tarjeta.titulo"
            :type="tarjeta.ver ? 'button' : undefined"
            class="text-left rounded-xl p-4 border border-surface-200 dark:border-surface-800 bg-surface-0 dark:bg-surface-900 shadow-sm flex flex-col gap-2"
            :class="tarjeta.ver ? 'cursor-pointer hover:border-primary transition-colors' : ''"
            @click="tarjeta.ver && emit('ver', tarjeta.ver)"
        >
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-surface-600 dark:text-surface-400">{{ tarjeta.titulo }}</span>
                <i :class="tarjeta.icono" class="text-primary" />
            </div>
            <span class="text-2xl font-bold text-surface-900 dark:text-surface-0 leading-none">{{ tarjeta.valor }}</span>
            <span class="text-xs font-semibold text-surface-600 dark:text-surface-400">{{ tarjeta.detalle }}</span>
        </component>
    </div>
</template>
