<template>
    <Dialog
        :visible="visible"
        @update:visible="$emit('update:visible', $event)"
        modal
        :style="{ width: '38rem', maxWidth: '96vw' }"
        :breakpoints="{ '960px': '75vw', '640px': '98vw' }"
    >
        <template #header>
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
                    :class="modo === 'responsable'
                        ? 'bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300'
                        : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'"
                >
                    <i :class="modo === 'responsable' ? 'pi pi-id-card text-lg' : 'pi pi-user text-lg'"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0 leading-tight">
                        <template v-if="modo === 'responsable'">
                            {{ contacto?.id ? 'Editar Responsable de Institución' : 'Asignar Responsable a Institución' }}
                        </template>
                        <template v-else>
                            {{ contacto?.id ? 'Editar Cliente' : 'Nuevo Cliente (Persona Natural)' }}
                        </template>
                    </h3>
                    <p class="text-xs text-surface-500 dark:text-surface-400 m-0 mt-0.5">
                        <template v-if="modo === 'responsable'">
                            Registrar persona de contacto o representante oficial para la entidad.
                        </template>
                        <template v-else>
                            Datos personales y de contacto del cliente para cotizaciones y eventos.
                        </template>
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-4 pt-2">
            <!-- Si es modo responsable: Institución obligatoria -->
            <div v-if="modo === 'responsable'">
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                    Institución o Empresa a la que Representa <span class="text-red-500">*</span>
                </label>
                <Select
                    v-model="form.cliente_id"
                    :options="instituciones"
                    optionLabel="nombre"
                    optionValue="id"
                    placeholder="Seleccione la institución..."
                    filter
                    filterPlaceholder="Buscar institución..."
                    fluid
                    class="text-sm"
                    :disabled="Boolean(institucionPreseleccionadaId)"
                >
                    <template #option="{ option }">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <span class="font-semibold text-surface-900 dark:text-surface-0">{{ option.nombre }}</span>
                            <span v-if="option.ci_nit" class="text-xs text-surface-400">NIT: {{ option.ci_nit }}</span>
                        </div>
                    </template>
                </Select>
            </div>

            <!-- Datos Personales -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <!-- Nombre Completo -->
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Nombre Completo <span class="text-red-500">*</span>
                    </label>
                    <InputText
                        v-model="form.nombre"
                        fluid
                        class="text-sm font-semibold"
                        placeholder="Ej: Lic. Carlos Mendoza Rojas"
                    />
                </div>

                <!-- C.I. / Documento -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        C.I. / Documento
                    </label>
                    <InputText
                        v-model="form.ci_nit"
                        fluid
                        class="text-sm"
                        placeholder="Ej: 4893201 LP"
                    />
                </div>
            </div>

            <!-- Naturaleza Jurídica -->
            <div>
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                    Naturaleza Jurídica
                </label>
                <Select
                    v-model="form.naturaleza_juridica_id"
                    :options="naturalezasJuridicas"
                    optionLabel="nombre"
                    optionValue="id"
                    placeholder="Seleccione la naturaleza jurídica..."
                    fluid
                    class="text-sm"
                />
            </div>

            <!-- Datos de Contacto -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- Celular / WhatsApp con selector de país -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Celular / WhatsApp <span class="text-red-500">*</span>
                    </label>
                    <div class="flex items-stretch w-full">
                        <Select
                            v-model="form.telefono_codigo"
                            :options="countryCodes"
                            optionValue="code"
                            optionLabel="label"
                            filter
                            filterPlaceholder="País..."
                            class="w-[6.5rem] shrink-0"
                            :pt="{ root: { class: 'rounded-r-none border-r-0 hover:z-10 focus:z-10' } }"
                        >
                            <template #value="{ value }">
                                <span v-if="value" class="font-semibold text-sm tracking-tight flex items-center h-full">
                                    {{ countryCodes.find(c => c.code === value)?.flag }}&thinsp;+{{ value }}
                                </span>
                            </template>
                            <template #option="{ option }">
                                <span class="text-sm">{{ option.label }}</span>
                            </template>
                        </Select>
                        <InputText
                            v-model="form.telefono"
                            placeholder="70000000"
                            class="flex-1 min-w-0 w-full text-sm !rounded-l-none focus:z-10 relative"
                            type="tel"
                            inputmode="numeric"
                        />
                    </div>
                </div>

                <!-- Correo Electrónico -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Correo Electrónico
                    </label>
                    <InputText
                        v-model="form.correo"
                        fluid
                        class="text-sm"
                        placeholder="correo@ejemplo.com"
                        type="email"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- Teléfono Fijo / Domicilio -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Teléfono Fijo / Domicilio
                    </label>
                    <InputText
                        v-model="form.telefono_fijo"
                        fluid
                        class="text-sm"
                        placeholder="Ej: 22123456"
                    />
                </div>

                <!-- Si es modo cliente: Vinculación institucional Opcional -->
                <div v-if="modo !== 'responsable'">
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        ¿Representa a una Empresa? <span class="text-surface-400 font-normal normal-case">(Opcional)</span>
                    </label>
                    <Select
                        v-model="form.cliente_id"
                        :options="instituciones"
                        optionLabel="nombre"
                        optionValue="id"
                        showClear
                        placeholder="Ninguna (Cliente Particular)"
                        filter
                        filterPlaceholder="Buscar empresa..."
                        fluid
                        class="text-sm"
                    >
                        <template #option="{ option }">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="font-semibold text-surface-900 dark:text-surface-0">{{ option.nombre }}</span>
                                <span v-if="option.ci_nit" class="text-xs text-surface-400">NIT: {{ option.ci_nit }}</span>
                            </div>
                        </template>
                    </Select>
                    <span v-if="form.cliente_id" class="text-[11px] text-blue-600 dark:text-blue-400 block mt-1">
                        <i class="pi pi-info-circle text-[10px]"></i> Vinculado como representante institucional.
                    </span>
                    <span v-else class="text-[11px] text-surface-400 block mt-1">
                        Cliente particular independiente.
                    </span>
                </div>
            </div>

            <!-- Dirección Física -->
            <div>
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                    Dirección Física / Domicilio <span class="text-surface-400 font-normal normal-case">(Opcional)</span>
                </label>
                <InputText
                    v-model="form.direccion"
                    fluid
                    class="text-sm"
                    placeholder="Ej: Av. Costanera #123, Calacoto"
                />
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 pt-3">
                <Button label="Cancelar" icon="pi pi-times" text severity="secondary" @click="$emit('update:visible', false)" />
                <Button
                    :label="contacto?.id
                        ? 'Actualizar'
                        : (modo === 'responsable' || form.cliente_id ? 'Guardar Contacto' : 'Guardar Cliente')"
                    icon="pi pi-check"
                    severity="primary"
                    :loading="guardando"
                    @click="guardar"
                />
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useCountryCodes } from '@/composables/useCountryCodes';
import clienteServices from '@/services/cliente.services';
import { NATURALEZA, idNaturaleza } from '@/utils/naturalezaJuridica';

const { countryCodes, defaultCode } = useCountryCodes();
const naturalezasJuridicas = ref([]);
const cargarNaturalezas = async () => {
    try {
        const { data } = await clienteServices.naturalezasJuridicas();
        naturalezasJuridicas.value = Array.isArray(data) ? data : [];
    } catch (e) {
        console.error(e);
    }
};
cargarNaturalezas();

const props = defineProps({
    visible: {
        type: Boolean,
        default: false
    },
    contacto: {
        type: Object,
        default: null
    },
    instituciones: {
        type: Array,
        default: () => []
    },
    institucionPreseleccionadaId: {
        type: [Number, String],
        default: null
    },
    modo: {
        type: String,
        default: 'cliente' // 'cliente' | 'responsable'
    }
});

const emit = defineEmits(['update:visible', 'saved', 'guardado']);
const toast = useToast();

const guardando = ref(false);

const form = reactive({
    id: null,
    nombre: '',
    ci_nit: '',
    correo: '',
    telefono: '',
    telefono_codigo: defaultCode,
    telefono_fijo: '',
    direccion: '',
    naturaleza_juridica_id: null,
    tipo_cliente_id: 2,
    cliente_id: null
});

watch(
    () => props.visible,
    (val) => {
        if (val) {
            if (props.contacto) {
                form.id = props.contacto.id;
                form.nombre = props.contacto.nombre || '';
                form.ci_nit = props.contacto.ci_nit || '';
                form.correo = props.contacto.correo || '';
                form.telefono = props.contacto.telefono || '';
                form.telefono_codigo = props.contacto.telefono_codigo || defaultCode;
                form.telefono_fijo = props.contacto.telefono_fijo || '';
                form.cliente_id = props.contacto.cliente_id || null;
                form.direccion = props.contacto.direccion || '';
                form.naturaleza_juridica_id = props.contacto.naturaleza_juridica_id ?? idNaturaleza(naturalezasJuridicas.value, NATURALEZA.PERSONA_NATURAL);
            } else {
                form.id = null;
                form.nombre = '';
                form.ci_nit = '';
                form.correo = '';
                form.telefono = '';
                form.telefono_codigo = defaultCode;
                form.telefono_fijo = '';
                form.direccion = '';
                form.naturaleza_juridica_id = idNaturaleza(naturalezasJuridicas.value, NATURALEZA.PERSONA_NATURAL);
                if (props.modo === 'responsable' && props.institucionPreseleccionadaId) {
                    form.cliente_id = props.institucionPreseleccionadaId;
                } else {
                    form.cliente_id = null;
                }
            }
        }
    }
);

const guardar = async () => {
    if (!form.nombre.trim()) {
        toast.add({ severity: 'warn', summary: 'Campo requerido', detail: 'Debe ingresar el nombre completo.', life: 3500 });
        return;
    }
    if (!form.telefono.trim()) {
        toast.add({ severity: 'warn', summary: 'Campo requerido', detail: 'Debe ingresar un número de celular/WhatsApp.', life: 3500 });
        return;
    }
    if (props.modo === 'responsable' && !form.cliente_id) {
        toast.add({ severity: 'warn', summary: 'Campo requerido', detail: 'Debe seleccionar la institución a la que representa.', life: 3500 });
        return;
    }

    try {
        guardando.value = true;
        const payload = {
            nombre: form.nombre.trim(),
            ci_nit: form.ci_nit ? form.ci_nit.trim() : null,
            correo: form.correo ? form.correo.trim().toLowerCase() : null,
            telefono: form.telefono ? form.telefono.trim() : null,
            telefono_codigo: form.telefono_codigo || defaultCode,
            telefono_fijo: form.telefono_fijo ? form.telefono_fijo.trim() : null,
            direccion: form.direccion ? form.direccion.trim() : null,
            naturaleza_juridica_id: form.naturaleza_juridica_id,
            tipo_cliente_id: 2,
            cliente_id: form.cliente_id || null
        };

        let res;
        if (form.id) {
            res = await clienteServices.actualizar(form.id, payload);
        } else {
            res = await clienteServices.guardar(payload);
        }

        const esResp = Boolean(form.cliente_id);
        toast.add({
            severity: 'success',
            summary: form.id
                ? (esResp ? 'Responsable Actualizado' : 'Cliente Actualizado')
                : (esResp ? 'Responsable Registrado' : 'Cliente Registrado'),
            detail: res.data?.message || 'Operación realizada con éxito.',
            life: 3500
        });

        const clienteCreado = res.data?.cliente || res.data;
        emit('saved', clienteCreado);
        emit('guardado', clienteCreado);
        emit('update:visible', false);
    } catch (e) {
        console.error('Error al guardar cliente', e);
        toast.add({
            severity: 'error',
            summary: 'Error al procesar',
            detail: e.response?.data?.message || 'No se pudo guardar el registro.',
            life: 4500
        });
    } finally {
        guardando.value = false;
    }
};
</script>
