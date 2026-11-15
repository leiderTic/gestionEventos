<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    visible: {
        type: Boolean,
        default: false
    },
    registro: {
        type: Object,
        default: null
    }
});

const emit = defineEmits(['update:visible']);

const vistaActiva = ref('diferencias'); // 'diferencias' | 'crudo'
const copiado = ref(false);

const cerrar = () => {
    emit('update:visible', false);
};

// Formatear etiquetas legibles de tablas
const formatTabla = (tabla) => {
    const mapa = {
        cotizaciones: 'Cotizaciones',
        cotizacion_cliente: 'Responsables de Cotización',
        clientes: 'Directorio de Clientes',
        pagos: 'Gestión de Pagos',
        reservas: 'Reservas de Espacios'
    };
    return mapa[tabla] || tabla || 'Registro';
};

// Severidad según la acción
const getAccionSeverity = (accion) => {
    switch (accion) {
        case 'INSERT':
            return 'success';
        case 'UPDATE':
            return 'info';
        case 'DELETE':
            return 'danger';
        default:
            return 'secondary';
    }
};

const getAccionLabel = (accion) => {
    switch (accion) {
        case 'INSERT':
            return 'Creación (INSERT)';
        case 'UPDATE':
            return 'Modificación (UPDATE)';
        case 'DELETE':
            return 'Eliminación (DELETE)';
        default:
            return accion || 'Operación';
    }
};

// Formatear fecha legible
const formatFecha = (fechaStr) => {
    if (!fechaStr) return '-';
    const d = new Date(fechaStr);
    if (isNaN(d.getTime())) return fechaStr;
    return d.toLocaleString('es-BO', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
};

// Formatear valores primitivos o JSON para la vista
const formatValor = (val) => {
    if (val === null || val === undefined) return 'null';
    if (typeof val === 'boolean') return val ? 'true' : 'false';
    if (typeof val === 'object') {
        try {
            return JSON.stringify(val, null, 2);
        } catch {
            return String(val);
        }
    }
    return String(val);
};

// Cálculo de diferencias para UPDATE
const camposDiferencias = computed(() => {
    if (!props.registro) return [];
    const viejo = props.registro.dato_viejo || {};
    const nuevo = props.registro.dato_nuevo || {};

    if (props.registro.accion === 'UPDATE') {
        const todosLosCampos = new Set([...Object.keys(viejo), ...Object.keys(nuevo)]);
        const diffs = [];

        for (const campo of todosLosCampos) {
            // Ignorar updated_at si es la única variación sin cambios reales
            const valV = viejo[campo];
            const valN = nuevo[campo];

            const strV = JSON.stringify(valV);
            const strN = JSON.stringify(valN);

            if (strV !== strN) {
                diffs.push({
                    campo,
                    viejo: valV,
                    nuevo: valN,
                    esObjeto: typeof valV === 'object' || typeof valN === 'object'
                });
            }
        }
        return diffs;
    }

    if (props.registro.accion === 'INSERT') {
        return Object.entries(nuevo).map(([campo, val]) => ({
            campo,
            viejo: null,
            nuevo: val,
            esObjeto: typeof val === 'object'
        }));
    }

    if (props.registro.accion === 'DELETE') {
        return Object.entries(viejo).map(([campo, val]) => ({
            campo,
            viejo: val,
            nuevo: null,
            esObjeto: typeof val === 'object'
        }));
    }

    return [];
});

const copiarJson = () => {
    if (!props.registro) return;
    const jsonStr = JSON.stringify(props.registro, null, 2);
    navigator.clipboard.writeText(jsonStr);
    copiado.value = true;
    setTimeout(() => {
        copiado.value = false;
    }, 2000);
};
</script>

<template>
    <Dialog
        :visible="visible"
        modal
        header="Inspección de Auditoría y Trazabilidad"
        :style="{ width: '780px', maxWidth: '95vw' }"
        :closable="true"
        @update:visible="emit('update:visible', $event)"
    >
        <div v-if="registro" class="space-y-4 pt-1">
            <!-- Encabezado con Contexto del Suceso -->
            <div class="p-3.5 bg-surface-50 dark:bg-surface-800/40 rounded-xl border border-surface-200 dark:border-surface-700">
                <div class="flex items-center justify-between flex-wrap gap-2 mb-3">
                    <div class="flex items-center gap-2">
                        <Tag
                            :value="getAccionLabel(registro.accion)"
                            :severity="getAccionSeverity(registro.accion)"
                            class="text-xs font-bold"
                        />
                        <span class="text-sm font-extrabold text-surface-900 dark:text-surface-0">
                            {{ formatTabla(registro.tabla) }}
                        </span>
                        <span class="text-xs text-surface-500 font-semibold">
                            (ID Registro: #{{ registro.registro_id }})
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="text-xs text-surface-500">
                            {{ formatFecha(registro.created_at) }}
                        </span>
                    </div>
                </div>

                <!-- Bento de Metadatos de la Operación -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                    <div class="p-2.5 bg-white dark:bg-surface-900 rounded-lg border border-surface-200 dark:border-surface-800">
                        <span class="text-surface-500 block font-semibold mb-0.5">Operador del Sistema</span>
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-md bg-primary-100 dark:bg-primary-950 text-primary-700 dark:text-primary-300 flex items-center justify-center font-bold text-xs shrink-0">
                                {{ registro.user?.name?.charAt(0) || 'S' }}
                            </div>
                            <div class="min-w-0">
                                <span class="font-bold text-surface-900 dark:text-surface-0 block truncate">
                                    {{ registro.user?.name || 'Sistema / Proceso Interno' }}
                                </span>
                                <span class="text-surface-500 block truncate">
                                    {{ registro.user?.email || ('ID: ' + (registro.user_id || 'N/A')) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="p-2.5 bg-white dark:bg-surface-900 rounded-lg border border-surface-200 dark:border-surface-800">
                        <span class="text-surface-500 block font-semibold mb-0.5">Origen y Conexión</span>
                        <div class="space-y-0.5">
                            <span class="font-bold text-surface-900 dark:text-surface-0 block">
                                IP: {{ registro.ip_address || '127.0.0.1' }}
                            </span>
                            <span class="text-surface-500 block">
                                Sesión #{{ registro.sesion_id || 'Directa' }}
                            </span>
                        </div>
                    </div>

                    <div class="p-2.5 bg-white dark:bg-surface-900 rounded-lg border border-surface-200 dark:border-surface-800">
                        <span class="text-surface-500 block font-semibold mb-0.5">Identificador de Evento</span>
                        <div class="space-y-0.5">
                            <span class="font-bold text-surface-900 dark:text-surface-0 block">
                                Bitácora #{{ registro.id }}
                            </span>
                            <span class="text-surface-500 block">
                                Tabla: {{ registro.tabla }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Selector de Vista: Comparador Visual vs JSON Crudo -->
            <div class="flex items-center justify-between border-b border-surface-200 dark:border-surface-800 pb-2">
                <div class="flex items-center gap-1">
                    <Button
                        label="Diferencias de Datos"
                        icon="pi pi-sliders-h"
                        size="small"
                        :outlined="vistaActiva !== 'diferencias'"
                        :severity="vistaActiva === 'diferencias' ? 'primary' : 'secondary'"
                        class="text-xs py-1"
                        @click="vistaActiva = 'diferencias'"
                    />
                    <Button
                        label="Estructura JSON Completa"
                        icon="pi pi-code"
                        size="small"
                        :outlined="vistaActiva !== 'crudo'"
                        :severity="vistaActiva === 'crudo' ? 'primary' : 'secondary'"
                        class="text-xs py-1"
                        @click="vistaActiva = 'crudo'"
                    />
                </div>

                <Button
                    :label="copiado ? '¡Copiado!' : 'Copiar Registro'"
                    :icon="copiado ? 'pi pi-check' : 'pi pi-copy'"
                    size="small"
                    severity="secondary"
                    text
                    class="text-xs"
                    @click="copiarJson"
                />
            </div>

            <!-- Vista 1: Tabla de Comparación de Diferencias -->
            <div v-if="vistaActiva === 'diferencias'" class="space-y-2">
                <div v-if="camposDiferencias.length === 0" class="text-center py-6 text-surface-500 text-xs">
                    No se detectaron diferencias entre el estado anterior y el nuevo.
                </div>

                <div v-else class="border border-surface-200 dark:border-surface-800 rounded-xl overflow-hidden max-h-80 overflow-y-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-surface-50 dark:bg-surface-800 text-surface-700 dark:text-surface-300 font-bold border-b border-surface-200 dark:border-surface-700">
                            <tr>
                                <th class="p-2.5 w-1/4">Campo Afectado</th>
                                <th v-if="registro.accion !== 'INSERT'" class="p-2.5 w-3/8">Valor Anterior (Dato Viejo)</th>
                                <th v-if="registro.accion !== 'DELETE'" class="p-2.5 w-3/8">Valor Resultante (Dato Nuevo)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-200 dark:divide-surface-800">
                            <tr
                                v-for="item in camposDiferencias"
                                :key="item.campo"
                                class="hover:bg-surface-50/50 dark:hover:bg-surface-800/30 transition-colors"
                            >
                                <td class="p-2.5 font-semibold text-surface-900 dark:text-surface-100 align-top">
                                    {{ item.campo }}
                                </td>

                                <!-- Valor Viejo -->
                                <td v-if="registro.accion !== 'INSERT'" class="p-2.5 align-top">
                                    <div
                                        class="p-1.5 rounded bg-red-50 dark:bg-red-950/30 text-red-700 dark:text-red-300 border border-red-200/50 dark:border-red-900/40 font-mono text-xs whitespace-pre-wrap break-all"
                                    >
                                        {{ formatValor(item.viejo) }}
                                    </div>
                                </td>

                                <!-- Valor Nuevo -->
                                <td v-if="registro.accion !== 'DELETE'" class="p-2.5 align-top">
                                    <div
                                        class="p-1.5 rounded bg-emerald-50 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-300 border border-emerald-200/50 dark:border-emerald-900/40 font-mono text-xs whitespace-pre-wrap break-all"
                                    >
                                        {{ formatValor(item.nuevo) }}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Vista 2: Visor JSON Completo (Auditoría Forense) -->
            <div v-else class="space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 block">
                            Dato Viejo (OLD State):
                        </span>
                        <pre class="p-3 bg-surface-950 text-surface-100 rounded-xl font-mono text-xs max-h-72 overflow-y-auto border border-surface-800">{{ JSON.stringify(registro.dato_viejo, null, 2) || '// Sin estado anterior (INSERT)' }}</pre>
                    </div>

                    <div class="space-y-1">
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 block">
                            Dato Nuevo (NEW State):
                        </span>
                        <pre class="p-3 bg-surface-950 text-surface-100 rounded-xl font-mono text-xs max-h-72 overflow-y-auto border border-surface-800">{{ JSON.stringify(registro.dato_nuevo, null, 2) || '// Sin estado resultante (DELETE)' }}</pre>
                    </div>
                </div>
            </div>
        </div>

        <template #footer>
            <div class="flex items-center justify-end pt-2">
                <Button label="Cerrar Inspector" severity="secondary" size="small" @click="cerrar" />
            </div>
        </template>
    </Dialog>
</template>
