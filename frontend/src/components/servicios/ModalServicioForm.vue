<template>
    <Dialog :visible="visible" @update:visible="$emit('update:visible', $event)" modal
        :style="{ width: '38rem', maxWidth: '96vw' }" :breakpoints="{ '960px': '75vw', '640px': '98vw' }">
        <template #header>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary dark:bg-primary/20 dark:text-primary-300 flex items-center justify-center flex-shrink-0">
                    <i class="pi pi-box text-lg"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0 leading-tight">
                        {{ servicio?.id ? 'Editar Servicio Adicional' : 'Nuevo Servicio Adicional' }}
                    </h3>
                    <p class="text-xs text-surface-600 dark:text-surface-400 m-0 mt-0.5">
                        Defina el ítem de equipamiento, mobiliario o servicio y su tarifa oficial.
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-4 pt-2">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- Código -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Código
                    </label>
                    <InputText v-model="form.codigo" fluid class="text-sm font-semibold" placeholder="Ej: S16" />
                </div>

                <!-- Nombre -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Nombre del Servicio <span class="text-red-500">*</span>
                    </label>
                    <InputText v-model="form.nombre" fluid class="text-sm font-semibold" placeholder="Ej: Pantalla LED 4x3m" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <!-- Precio -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Precio Unitario (Bs) <span class="text-red-500">*</span>
                    </label>
                    <InputNumber v-model="form.precio" fluid :min="0" :minFractionDigits="2" :maxFractionDigits="2"
                        mode="currency" currency="BOB" locale="es-BO" placeholder="0.00" class="text-sm font-bold" />
                </div>

                <!-- Unidad -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Unidad de Cobro <span class="text-red-500">*</span>
                    </label>
                    <Select v-model="form.unidad" :options="opcionesUnidad" editable fluid class="text-sm" placeholder="Seleccione o escriba..." />
                </div>

                <!-- Stock / Capacidad Total -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1 flex items-center justify-between">
                        <span>Stock Total</span>
                        <span class="text-[10px] text-surface-400 font-normal lowercase">(inventario inicial)</span>
                    </label>
                    <InputNumber v-model="form.stock" fluid :min="0" placeholder="0 (o ilimitado)" class="text-sm font-bold" />
                </div>
            </div>

            <!-- Modalidad de cálculo: Por Día vs Por Evento -->
            <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-900/50 border border-surface-200 dark:border-surface-700 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="block text-xs font-bold text-surface-900 dark:text-surface-0">
                        {{ form.porEv ? 'Tarifa Fija por Evento' : 'Tarifa Diaria (se multiplica por días del evento)' }}
                    </span>
                    <p class="text-[12px] text-surface-500 m-0 mt-0.5">
                        {{ form.porEv ? 'El costo se cobra una sola vez independientemente de la duración del evento.' : 'El subtotal se calculará: Cantidad × Días × Precio Unitario.' }}
                    </p>
                </div>
                <ToggleSwitch v-model="form.porEv" inputId="porEv_switch" />
            </div>

            <!-- Nota o Especificación -->
            <div>
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                    Nota Técnica / Observación
                </label>
                <Textarea v-model="form.nota" rows="2" fluid class="text-sm" placeholder="Ej: Por metro lineal, incluye 1 operador técnico, etc." autoResize />
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 pt-3">
                <Button label="Cancelar" icon="pi pi-times" text severity="secondary" @click="$emit('update:visible', false)" />
                <Button :label="servicio?.id ? 'Actualizar' : 'Guardar Servicio'" icon="pi pi-check" severity="primary" :loading="guardando" @click="guardar" />
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import servicioServices from '@/services/servicio.services';

const props = defineProps({
    visible: {
        type: Boolean,
        default: false
    },
    servicio: {
        type: Object,
        default: null
    }
});

const emit = defineEmits(['update:visible', 'saved']);
const toast = useToast();

const guardando = ref(false);

const opcionesUnidad = ['Día', 'Evento', 'Hora', 'Unidad', 'Metro lineal', 'Paquete'];

const form = reactive({
    id: null,
    codigo: '',
    nombre: '',
    unidad: 'Día',
    precio: 0,
    stock: 0,
    porEv: false,
    nota: ''
});

watch(
    () => props.visible,
    (val) => {
        if (val) {
            if (props.servicio) {
                form.id = props.servicio.id;
                form.codigo = props.servicio.codigo || '';
                form.nombre = props.servicio.nombre || '';
                form.unidad = props.servicio.unidad || 'Día';
                form.precio = Number(props.servicio.precio) || 0;
                form.stock = props.servicio.stock !== null && props.servicio.stock !== undefined ? Number(props.servicio.stock) : 0;
                form.porEv = Boolean(props.servicio.porEv);
                form.nota = props.servicio.nota || '';
            } else {
                form.id = null;
                form.codigo = '';
                form.nombre = '';
                form.unidad = 'Día';
                form.precio = 0;
                form.stock = 0;
                form.porEv = false;
                form.nota = '';
            }
        }
    }
);

watch(
    () => form.porEv,
    (isPorEv) => {
        if (isPorEv && form.unidad === 'Día') {
            form.unidad = 'Evento';
        } else if (!isPorEv && form.unidad === 'Evento') {
            form.unidad = 'Día';
        }
    }
);

const guardar = async () => {
    if (!form.nombre.trim()) {
        toast.add({ severity: 'warn', summary: 'Campo requerido', detail: 'Debe ingresar el nombre del servicio.', life: 3500 });
        return;
    }
    if (form.precio === null || form.precio === undefined || form.precio < 0) {
        toast.add({ severity: 'warn', summary: 'Campo requerido', detail: 'Debe ingresar un precio válido mayor o igual a 0.', life: 3500 });
        return;
    }

    try {
        guardando.value = true;
        const payload = {
            codigo: form.codigo ? form.codigo.trim() : null,
            nombre: form.nombre.trim(),
            unidad: form.unidad ? form.unidad.trim() : 'Día',
            precio: form.precio,
            stock: form.stock !== null && form.stock !== undefined ? Number(form.stock) : 0,
            porEv: form.porEv,
            nota: form.nota ? form.nota.trim() : null
        };

        let res;
        if (form.id) {
            res = await servicioServices.actualizar(form.id, payload);
        } else {
            res = await servicioServices.guardar(payload);
        }

        toast.add({
            severity: 'success',
            summary: form.id ? 'Servicio Actualizado' : 'Servicio Creado',
            detail: res.data?.message || 'Operación realizada exitosamente.',
            life: 4000
        });

        emit('saved', res.data?.servicio || res.data);
        emit('update:visible', false);
    } catch (e) {
        console.error('Error al guardar servicio', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: e.response?.data?.message || 'No se pudo guardar el servicio.',
            life: 4500
        });
    } finally {
        guardando.value = false;
    }
};
</script>
