<template>
    <Dialog
        :visible="visible"
        modal
        header="Registrar depósito"
        :style="{ width: '34rem' }"
        :breakpoints="{ '640px': '95vw' }"
        :closable="!guardando"
        @update:visible="(v) => !v && cerrar()"
    >
        <div class="space-y-3.5 text-sm">
            <div>
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Tipo de pago</label>
                <Select
                    v-model="form.tipo_pago"
                    :options="tiposPendientes"
                    optionLabel="nombre"
                    optionValue="codigo"
                    fluid
                    placeholder="Seleccione"
                    :invalid="!!errores.tipo_pago"
                    @update:model-value="sugerirMonto"
                >
                    <template #option="{ option }">
                        <div class="flex flex-col">
                            <span class="font-semibold">{{ option.nombre }}</span>
                            <span class="text-xs text-surface-500">Falta Bs {{ formatMoney(option.pendiente) }}</span>
                        </div>
                    </template>
                </Select>
                <small v-if="errores.tipo_pago" data-error-campo="tipo_pago" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.tipo_pago }}</small>
                <p v-if="tipoElegido?.cuenta" class="text-xs text-surface-600 dark:text-surface-400 mt-1.5 mb-0">
                    <i class="pi pi-building-columns text-xs mr-1"></i>{{ tipoElegido.cuenta.banco }} · Cta. {{ tipoElegido.cuenta.numero }} · {{ tipoElegido.cuenta.titular }}
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Monto (Bs)</label>
                    <InputNumber v-model="form.monto_pagado" mode="decimal" :minFractionDigits="2" :maxFractionDigits="2" locale="es-BO" fluid :invalid="!!errores.monto_pagado" />
                    <small v-if="errores.monto_pagado" data-error-campo="monto_pagado" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.monto_pagado }}</small>
                </div>
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Fecha de depósito</label>
                    <DatePicker v-model="form.fecha" dateFormat="dd/mm/yy" :maxDate="hoy" showIcon fluid :invalid="!!errores.fecha_deposito" />
                    <small v-if="errores.fecha_deposito" data-error-campo="fecha_deposito" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha_deposito }}</small>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Banco</label>
                    <Select v-model="form.banco_id" :options="bancos" optionLabel="nombre" optionValue="id" fluid placeholder="Seleccione" :invalid="!!errores.banco_id" />
                    <small v-if="errores.banco_id" data-error-campo="banco_id" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.banco_id }}</small>
                </div>
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">N° de comprobante</label>
                    <InputText v-model.trim="form.nro_comprobante" fluid :invalid="!!errores.nro_comprobante" />
                    <small v-if="errores.nro_comprobante" data-error-campo="nro_comprobante" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.nro_comprobante }}</small>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Boucher (imagen JPG o PNG)</label>
                <div
                    class="flex items-center gap-3 p-3 rounded-lg border border-dashed cursor-pointer"
                    :class="errores.boucher ? 'border-red-400' : 'border-surface-300 dark:border-surface-600 hover:border-primary'"
                    @click="archivoRef?.click()"
                >
                    <i :class="['text-xl', form.boucher ? 'pi pi-check-circle text-emerald-500' : 'pi pi-upload text-surface-400']"></i>
                    <span class="font-semibold truncate">{{ form.boucher?.name || 'Seleccionar imagen' }}</span>
                </div>
                <input ref="archivoRef" type="file" accept="image/jpeg,image/png" class="hidden" @change="(e) => (form.boucher = e.target.files?.[0] || null)" />
                <small v-if="errores.boucher" data-error-campo="boucher" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.boucher }}</small>
            </div>
        </div>

        <template #footer>
            <Button label="Cancelar" severity="secondary" text :disabled="guardando" @click="cerrar" />
            <Button label="Registrar depósito" icon="pi pi-save" :loading="guardando" @click="guardar" />
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { useErroresValidacion } from '@/composables/useErroresValidacion';
import pagoServices from '@/services/pago.services';
import bancoServices from '@/services/banco.services';

// Depósito de la etapa de cobro actual (saldo del arrendamiento o garantía). Las reglas de monto, plazo y
// cuenta viven en `tipos_pago` y las valida el backend; aquí solo se capturan los datos.
const props = defineProps({
    visible: { type: Boolean, default: false },
    cotizacion: { type: Object, required: true }
});
const emit = defineEmits(['update:visible', 'guardado']);

const avisar = useAvisar();
const hoy = new Date();
const archivoRef = ref(null);
const guardando = ref(false);
const bancos = ref([]);

const formVacio = () => ({ tipo_pago: null, monto_pagado: null, fecha: new Date(), banco_id: null, nro_comprobante: '', boucher: null });
const form = reactive(formVacio());

const tiposPendientes = computed(() => (props.cotizacion?.resumen_financiero?.tipos || []).filter((t) => t.pendiente > 0.01));
const tipoElegido = computed(() => tiposPendientes.value.find((t) => t.codigo === form.tipo_pago) || null);

const fechaYMD = (d) => (d instanceof Date ? `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}` : '');

const payload = () => ({
    tipo_pago: form.tipo_pago,
    monto_pagado: form.monto_pagado,
    fecha_deposito: fechaYMD(form.fecha),
    banco_id: form.banco_id,
    nro_comprobante: form.nro_comprobante,
    boucher: form.boucher
});
const { errores, reiniciar, manejarError } = useErroresValidacion(payload);

// Por defecto, lo que falta del tipo elegido
const sugerirMonto = () => {
    form.monto_pagado = tipoElegido.value?.pendiente ?? null;
};

watch(
    () => props.visible,
    async (abierto) => {
        if (!abierto) return;
        Object.assign(form, formVacio());
        reiniciar();
        if (tiposPendientes.value.length === 1) {
            form.tipo_pago = tiposPendientes.value[0].codigo;
            sugerirMonto();
        }
        if (!bancos.value.length) {
            try {
                bancos.value = (await bancoServices.listar()).data || [];
            } catch (e) {
                console.error('No se pudo cargar el catálogo de bancos', e);
            }
        }
    }
);

const cerrar = () => emit('update:visible', false);

const guardar = async () => {
    const fd = new FormData();
    Object.entries(payload()).forEach(([clave, valor]) => {
        if (valor !== null && valor !== undefined && valor !== '') fd.append(clave, valor);
    });
    try {
        guardando.value = true;
        const res = await pagoServices.registrarPago(props.cotizacion.id, fd);
        cerrar();
        emit('guardado');
        avisar({ titulo: 'Depósito registrado', mensaje: res.data?.message || 'Depósito registrado y pendiente de validación de UAF.' });
    } catch (e) {
        manejarError(e, 'No se pudo registrar el depósito.');
    } finally {
        guardando.value = false;
    }
};

const formatMoney = (v) => Number(v || 0).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
</script>
