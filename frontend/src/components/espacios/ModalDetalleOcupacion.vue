<template>
    <Dialog :visible="visible" @update:visible="$emit('update:visible', $event)" modal
        :style="{ width: '92vw', maxWidth: '580px' }" :closable="true" :dismissableMask="true"
        class="p-0 overflow-hidden shadow-2xl rounded-2xl"
        :pt="{ mask: { style: 'backdrop-filter: blur(4px); background: rgba(0,0,0,0.5)' } }">

        <template #header>
            <div class="flex items-center gap-3 w-full pr-4">
                <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 shadow-sm border border-surface-200 dark:border-surface-700 bg-primary/10 text-primary">
                    <i class="pi pi-building text-xl"></i>
                </div>
                <div class="flex flex-col min-w-0 flex-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-extrabold text-base text-surface-900 dark:text-surface-0 tracking-tight">
                            {{ evento?.espacio_nombre || 'Espacio Reservado' }}
                        </span>
                        <Tag v-if="evento?.bloque_nombre" :value="'Bloque ' + evento.bloque_nombre"
                            :style="evento.bloque_color ? { backgroundColor: evento.bloque_color + '15', color: evento.bloque_color, borderColor: evento.bloque_color + '40' } : {}"
                            severity="secondary" class="text-xs !py-0.5 !px-2 font-bold uppercase border" />
                    </div>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-400 truncate mt-0.5">
                        {{ evento?.cotizacion_codigo }} &bull; {{ evento?.tipo_evento || 'Evento' }}
                    </span>
                </div>
            </div>
        </template>

        <div v-if="evento" class="p-6 space-y-4 bg-surface-50/50 dark:bg-surface-900/40 text-sm">
            <!-- Evento & Cotización Card -->
            <div class="p-4 bg-surface-0 dark:bg-surface-800 rounded-xl border border-surface-200 dark:border-surface-700 shadow-xs">
                <div class="text-xs font-bold text-surface-500 uppercase tracking-wider mb-1">Descripción del Evento</div>
                <div class="font-bold text-surface-900 dark:text-surface-0 text-base leading-snug">
                    {{ evento.cotizacion_descripcion || 'Sin descripción' }}
                </div>
                <div class="flex items-center justify-between mt-3 pt-3 border-t border-surface-100 dark:border-surface-700 text-xs">
                    <span class="font-semibold text-surface-600 dark:text-surface-400">Etapa del expediente:</span>
                    <Tag :value="evento.estado_nombre || 'Sin etapa'" :icon="presentacionEstado(evento.estado_codigo).icon"
                        :severity="presentacionEstado(evento.estado_codigo).severity"
                        class="text-xs !py-0.5 !px-2 font-bold uppercase" />
                </div>
                <div class="flex items-center justify-between mt-2 text-xs">
                    <span class="font-semibold text-surface-600 dark:text-surface-400">Espacio:</span>
                    <Tag :value="evento.reservada ? 'Reservado' : 'Sin reservar'" :severity="evento.reservada ? 'danger' : 'success'"
                        :icon="evento.reservada ? 'pi pi-lock' : 'pi pi-lock-open'" class="text-xs !py-0.5 !px-2 font-bold uppercase" />
                </div>
            </div>

            <!-- Cronograma Completo (fases antes, días del evento, fases después) -->
            <div class="p-4 bg-surface-0 dark:bg-surface-800 rounded-xl border border-surface-200 dark:border-surface-700 shadow-xs space-y-2.5">
                <div class="text-xs font-bold text-surface-500 uppercase tracking-wider">Cronograma de Ocupación</div>

                <!-- Fases antes del evento (premontaje, montaje) -->
                <div v-for="t in fasesAntes" :key="t.codigo" class="flex items-center justify-between p-2.5 rounded-lg bg-surface-100/70 dark:bg-surface-700/40">
                    <div class="flex items-center gap-2.5">
                        <div class="w-6 h-6 rounded-md bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <i class="pi pi-wrench text-xs"></i>
                        </div>
                        <span class="text-xs text-surface-700 dark:text-surface-300 font-bold">{{ t.nombre }}</span>
                    </div>
                    <span class="font-bold text-xs text-surface-900 dark:text-surface-0">
                        {{ formatFechaTexto(t.fecha_inicio) }}<template v-if="t.fecha_fin !== t.fecha_inicio"> &rarr; {{ formatFechaTexto(t.fecha_fin) }}</template>
                    </span>
                </div>

                <!-- Sin fases (cotizaciones anteriores): montaje, solo si empieza antes del evento -->
                <div v-if="!tieneFases && evento.fecha_montaje !== evento.fecha_ini" class="flex items-center justify-between p-2.5 rounded-lg bg-surface-100/70 dark:bg-surface-700/40">
                    <div class="flex items-center gap-2.5">
                        <div class="w-6 h-6 rounded-md bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <i class="pi pi-wrench text-xs"></i>
                        </div>
                        <span class="text-xs text-surface-700 dark:text-surface-300 font-bold">Montaje desde</span>
                    </div>
                    <span class="font-bold text-xs text-surface-900 dark:text-surface-0">
                        {{ formatFechaTexto(evento.fecha_montaje) }}
                    </span>
                </div>

                <!-- Período Oficial del Evento -->
                <div class="flex items-center justify-between p-3 rounded-lg bg-primary-50 dark:bg-primary-950/30 border border-primary-200 dark:border-primary-800/40">
                    <div class="flex items-center gap-2.5">
                        <div class="w-6 h-6 rounded-md bg-primary/20 text-primary flex items-center justify-center">
                            <i class="pi pi-calendar-check text-xs"></i>
                        </div>
                        <span class="text-xs font-bold text-primary">Días del Evento</span>
                    </div>
                    <span class="font-bold text-xs text-primary">
                        {{ formatFechaTexto(evento.fecha_ini) }} &rarr; {{ formatFechaTexto(evento.fecha_fin) }}
                    </span>
                </div>

                <!-- Fases después del evento (desmontaje, postmontaje) -->
                <div v-for="t in fasesDespues" :key="t.codigo" class="flex items-center justify-between p-2.5 rounded-lg bg-surface-100/70 dark:bg-surface-700/40">
                    <div class="flex items-center gap-2.5">
                        <div class="w-6 h-6 rounded-md bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <i class="pi pi-wrench text-xs"></i>
                        </div>
                        <span class="text-xs text-surface-700 dark:text-surface-300 font-bold">{{ t.nombre }}</span>
                    </div>
                    <span class="font-bold text-xs text-surface-900 dark:text-surface-0">
                        {{ formatFechaTexto(t.fecha_inicio) }}<template v-if="t.fecha_fin !== t.fecha_inicio"> &rarr; {{ formatFechaTexto(t.fecha_fin) }}</template>
                    </span>
                </div>

                <!-- Sin fases (cotizaciones anteriores): desmontaje, solo si termina después del evento -->
                <div v-if="!tieneFases && evento.fecha_desmontaje !== evento.fecha_fin" class="flex items-center justify-between p-2.5 rounded-lg bg-surface-100/70 dark:bg-surface-700/40">
                    <div class="flex items-center gap-2.5">
                        <div class="w-6 h-6 rounded-md bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <i class="pi pi-truck text-xs"></i>
                        </div>
                        <span class="text-xs text-surface-700 dark:text-surface-300 font-bold">Desmontaje hasta</span>
                    </div>
                    <span class="font-bold text-xs text-surface-900 dark:text-surface-0">
                        {{ formatFechaTexto(evento.fecha_desmontaje) }}
                    </span>
                </div>
            </div>

            <!-- Cliente y Contacto -->
            <div class="p-4 bg-surface-0 dark:bg-surface-800 rounded-xl border border-surface-200 dark:border-surface-700 shadow-xs space-y-2.5">
                <div class="text-xs font-bold text-surface-500 uppercase tracking-wider">Cliente Responsable</div>
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-surface-600 dark:text-surface-400">Entidad / Cliente:</span>
                    <span class="font-bold text-surface-900 dark:text-surface-0">{{ evento.cliente || 'No registrado' }}</span>
                </div>
                <div v-if="evento.contacto" class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-surface-600 dark:text-surface-400">Persona de Contacto:</span>
                    <span class="font-bold text-surface-800 dark:text-surface-100">{{ evento.contacto }}</span>
                </div>
                <div v-if="evento.contacto_telefono" class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-surface-600 dark:text-surface-400">Teléfono / Celular:</span>
                    <span class="font-bold text-surface-800 dark:text-surface-100">{{ evento.contacto_telefono }}</span>
                </div>
            </div>
        </div>

        <template #footer>
            <div class="flex items-center justify-between w-full px-6 py-3.5 border-t border-surface-200 dark:border-surface-700 bg-surface-0 dark:bg-surface-800">
                <Button label="Cerrar" severity="secondary" text @click="$emit('update:visible', false)" class="text-xs font-bold" />
                <Button v-if="evento?.cotizacion_id && evento.puede_abrir" label="Ver Expediente de Cotización" icon="pi pi-external-link" size="small"
                    class="text-xs font-bold" @click="irACotizacion(evento.cotizacion_id)" />
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { presentacionEstado } from '@/utils/cotizacionProcesos';

const props = defineProps({
    visible: {
        type: Boolean,
        default: false
    },
    evento: {
        type: Object,
        default: null
    }
});

const emit = defineEmits(['update:visible']);

// Fases registradas al cotizar: las que terminan hasta el inicio del evento van antes, el resto después
const tramos = computed(() => props.evento?.tramos || []);
const tieneFases = computed(() => tramos.value.length > 0);
const fasesAntes = computed(() => tramos.value.filter((t) => t.fecha_fin <= props.evento.fecha_ini));
const fasesDespues = computed(() => tramos.value.filter((t) => t.fecha_fin > props.evento.fecha_ini));
const router = useRouter();

const formatFechaTexto = (fechaStr) => {
    if (!fechaStr) return '-';
    const parts = fechaStr.split('-');
    if (parts.length === 3) {
        const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        return d.toLocaleDateString('es-ES', { day: '2-digit', month: 'short', year: 'numeric' });
    }
    return fechaStr;
};

const irACotizacion = (id) => {
    emit('update:visible', false);
    router.push({ name: 'cotizacionDetalle', params: { id } });
};
</script>
