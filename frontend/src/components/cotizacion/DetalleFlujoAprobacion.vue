<script setup>
defineProps({
    approvalCards: {
        type: Array,
        default: () => []
    },
    inDrawer: {
        type: Boolean,
        default: false
    }
});
</script>

<template>
    <div
        :class="[
            inDrawer
                ? 'space-y-2.5'
                : 'bg-surface-0 dark:bg-surface-900 rounded-xl shadow-xs border border-surface-200 dark:border-surface-800 p-5 sticky top-20'
        ]"
    >
        <!-- Encabezado del Flujo (solo si no está dentro del Drawer) -->
        <div v-if="!inDrawer" class="flex items-center justify-between pb-3.5 mb-4 border-b border-surface-200 dark:border-surface-800">
            <div class="flex items-center gap-2">
                <i class="pi pi-list-check text-primary text-base"></i>
                <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0 tracking-tight">
                    Flujo de Aprobación
                </h3>
            </div>
            <span class="text-xs font-semibold text-surface-500 uppercase tracking-wider">
                {{ approvalCards.length }} Pasos
            </span>
        </div>

        <!-- Lista de Pasos / Tarjetas de Aprobación -->
        <div class="flex flex-col gap-2.5">
            <div
                v-for="step in approvalCards"
                :key="step.id"
                class="rounded-lg border p-3 flex items-start gap-3 relative transition-all duration-200"
                :class="[
                    step.status === 'completed'
                        ? 'bg-surface-50/60 dark:bg-surface-800/40 border-surface-200 dark:border-surface-700'
                        : step.status === 'current'
                          ? 'bg-primary-50/40 dark:bg-primary-950/30 border-primary-300 dark:border-primary-700 ring-1 ring-primary-500/20 shadow-xs'
                          : 'bg-transparent border-dashed border-surface-200/80 dark:border-surface-800/80 opacity-70 hover:opacity-100'
                ]"
            >
                <!-- Icono de la Etapa -->
                <div
                    class="w-8 h-8 rounded-lg flex-shrink-0 flex items-center justify-center mt-0.5 text-xs transition-colors"
                    :class="[
                        step.status === 'completed'
                            ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400'
                            : step.status === 'current'
                              ? 'bg-primary text-white shadow-xs'
                              : 'bg-surface-100 text-surface-500 dark:bg-surface-800 dark:text-surface-400'
                    ]"
                >
                    <i :class="step.icon"></i>
                </div>

                <!-- Información Central -->
                <div class="flex-grow min-w-0">
                    <div class="flex items-center justify-between gap-1.5">
                        <span class="font-bold text-surface-900 dark:text-surface-0 text-sm leading-snug truncate">
                            {{ step.title }}
                        </span>

                        <button
                            v-if="step.canView"
                            type="button"
                            @click="step.onView()"
                            class="text-xs font-semibold text-primary hover:underline cursor-pointer bg-transparent border-0 p-0 flex items-center gap-1 whitespace-nowrap"
                        >
                            <span>Ver</span>
                            <i class="pi pi-arrow-up-right text-[10px]"></i>
                        </button>
                    </div>

                    <p v-if="step.line1" class="text-xs text-surface-700 dark:text-surface-200 font-medium m-0 truncate mt-1">
                        {{ step.line1 }}
                    </p>
                    <p v-if="step.line2" class="text-xs text-surface-500 dark:text-surface-400 m-0 truncate mt-0.5">
                        {{ step.line2 }}
                    </p>
                </div>

                <!-- Indicador de Estado (Check / Reloj / Círculo) -->
                <div class="flex-shrink-0 flex items-center justify-center w-5 mt-1">
                    <span
                        v-if="step.status === 'completed'"
                        class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] shadow-xs"
                        title="Etapa completada"
                    >
                        <i class="pi pi-check font-bold"></i>
                    </span>
                    <i
                        v-else-if="step.status === 'current'"
                        class="pi pi-spin pi-spinner text-primary text-sm"
                        title="En proceso actual"
                    ></i>
                    <span
                        v-else
                        class="w-3.5 h-3.5 rounded-full border border-surface-300 dark:border-surface-600"
                        title="Pendiente"
                    ></span>
                </div>
            </div>
        </div>
    </div>
</template>
