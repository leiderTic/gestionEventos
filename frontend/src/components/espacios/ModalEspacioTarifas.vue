<script setup>
import { ref, watch } from 'vue';
import espacioServices from '@/services/espacio.services';
import { useAvisar } from '@/composables/useAvisar';

const props = defineProps({
    visible: {
        type: Boolean,
        default: false
    },
    espacio: {
        type: Object,
        default: null
    },
    eventos: {
        type: Array,
        default: () => []
    },
    temporadas: {
        type: Array,
        default: () => []
    }
});

const emit = defineEmits(['update:visible', 'saved']);

const avisar = useAvisar();
const saving = ref(false);
// Por tipo de evento: si el espacio se ofrece, si está sujeto a evaluación y su precio por temporada
const filas = ref({});

function cargarFilas() {
    const disponibles = props.espacio?.eventos_disponibles || [];
    const tarifas = props.espacio?.tarifas || [];
    filas.value = Object.fromEntries(
        props.eventos.map((ev) => {
            const oferta = disponibles.find((d) => Number(d.evento_id) === Number(ev.id));
            const precios = Object.fromEntries(
                props.temporadas.map((temp) => {
                    const t = tarifas.find((x) => Number(x.evento_id) === Number(ev.id) && Number(x.temporada_id) === Number(temp.id));
                    return [temp.id, t ? Number(t.precio_dia) : null];
                })
            );
            return [ev.id, { disponible: !!oferta, requiere_evaluacion: !!oferta?.requiere_evaluacion, precios }];
        })
    );
}

watch(
    () => props.visible,
    (val) => {
        if (val) {
            cargarFilas();
        }
    }
);

function cerrar() {
    emit('update:visible', false);
}

async function guardarTarifas() {
    if (!props.espacio?.id) return;

    const disponibles = props.eventos.filter((ev) => filas.value[ev.id]?.disponible);
    const eventosPayload = disponibles.map((ev) => ({ evento_id: ev.id, requiere_evaluacion: filas.value[ev.id].requiere_evaluacion }));
    const tarifasPayload = disponibles.flatMap((ev) =>
        props.temporadas.map((temp) => ({ evento_id: ev.id, temporada_id: temp.id, precio_dia: filas.value[ev.id].precios[temp.id] }))
    );

    saving.value = true;
    try {
        const { data } = await espacioServices.actualizarTarifas(props.espacio.id, eventosPayload, tarifasPayload);
        emit('saved', data);
        cerrar();
        avisar({ titulo: 'Costos guardados', mensaje: `Tarifario de ${props.espacio.nombre} actualizado.` });
    } catch (e) {
        const errores = e.response?.data?.errors;
        avisar({
            titulo: 'No se pudieron guardar los costos',
            mensaje: errores ? [...new Set(Object.values(errores).flat())].join(' ') : e.response?.data?.message || 'Intente nuevamente.',
            severity: 'danger',
            icono: 'pi pi-times-circle'
        });
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Dialog
        :visible="visible"
        @update:visible="(val) => emit('update:visible', val)"
        modal
        header="Asignación de costos por día"
        :style="{ width: '760px' }"
        :breakpoints="{ '760px': '95vw' }"
    >
        <div v-if="espacio" class="flex flex-col gap-4 pt-1">
            <div class="flex items-center justify-between py-2.5 px-3.5 rounded-lg bg-surface-50 dark:bg-surface-800 border border-surface-200 dark:border-surface-700">
                <div>
                    <div class="font-bold text-surface-900 dark:text-surface-0">{{ espacio.nombre }}</div>
                    <div class="text-xs text-surface-500">
                        {{ espacio.tipo_espacio?.nombre || 'Espacio' }} · Aforo {{ Number(espacio.aforo || 0).toLocaleString('es-BO') }} pers. · {{ espacio.area_m2 }} m²
                    </div>
                </div>
                <span
                    v-if="espacio.bloque"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-semibold border border-surface-200 dark:border-surface-700 bg-surface-0 dark:bg-surface-900"
                >
                    <span
                        class="w-2.5 h-2.5 rounded-[3px] border border-black/10 dark:border-white/10 shrink-0 inline-block shadow-xs"
                        :style="espacio.bloque.color ? { backgroundColor: espacio.bloque.color } : {}"
                    ></span>
                    Bloque {{ espacio.bloque.descripcion }}
                </span>
            </div>

            <p class="text-xs text-surface-600 dark:text-surface-300 m-0">
                <i class="pi pi-info-circle mr-1"></i>
                Marque los tipos de evento para los que se ofrece el espacio según el tarifario. Los demás no se pueden cotizar.
            </p>

            <div class="border border-surface-200 dark:border-surface-700 rounded-lg overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-surface-100 dark:bg-surface-800 text-surface-700 dark:text-surface-200 text-xs font-semibold">
                        <tr>
                            <th class="py-2.5 px-3 border-b border-surface-200 dark:border-surface-700">Tipo de evento</th>
                            <th class="py-2.5 px-3 border-b border-surface-200 dark:border-surface-700 w-24 text-center">Disponible</th>
                            <th v-for="temp in temporadas" :key="temp.id" class="py-2.5 px-3 border-b border-surface-200 dark:border-surface-700 w-40">
                                {{ temp.descripcion }} (Bs)
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-200 dark:divide-surface-700">
                        <tr v-for="ev in eventos" :key="ev.id" :class="{ 'bg-surface-50 dark:bg-surface-900/60': !filas[ev.id]?.disponible }">
                            <td class="py-2.5 px-3">
                                <div class="font-medium text-surface-800 dark:text-surface-100">{{ ev.descripcion }}</div>
                                <div v-if="filas[ev.id]?.disponible" class="flex items-center gap-1.5 mt-1">
                                    <Checkbox v-model="filas[ev.id].requiere_evaluacion" binary :inputId="`evaluacion_${ev.id}`" />
                                    <label :for="`evaluacion_${ev.id}`" class="text-xs font-semibold text-surface-600 dark:text-surface-300 cursor-pointer">Sujeto a evaluación técnica</label>
                                </div>
                            </td>
                            <td class="py-2 px-3 text-center">
                                <ToggleSwitch v-if="filas[ev.id]" v-model="filas[ev.id].disponible" />
                            </td>
                            <td v-for="temp in temporadas" :key="temp.id" class="py-2 px-3">
                                <InputNumber
                                    v-if="filas[ev.id]?.disponible"
                                    v-model="filas[ev.id].precios[temp.id]"
                                    mode="currency"
                                    currency="BOB"
                                    locale="es-BO"
                                    :min="0"
                                    class="w-full"
                                    inputClass="w-full text-right"
                                />
                                <span v-else class="text-xs font-semibold text-surface-500">No se ofrece</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2">
                <Button label="Cancelar" severity="secondary" text :disabled="saving" @click="cerrar" />
                <Button label="Guardar costos" icon="pi pi-check" :loading="saving" @click="guardarTarifas" />
            </div>
        </template>
    </Dialog>
</template>
