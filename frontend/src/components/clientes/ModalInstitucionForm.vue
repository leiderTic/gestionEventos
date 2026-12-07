<template>
    <Dialog
        :visible="visible"
        @update:visible="$emit('update:visible', $event)"
        modal
        :style="{ width: '36rem', maxWidth: '96vw' }"
        :breakpoints="{ '960px': '75vw', '640px': '98vw' }"
    >
        <template #header>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400 flex items-center justify-center flex-shrink-0">
                    <i class="pi pi-building text-lg"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0 leading-tight">
                        {{ institucion?.id ? 'Editar Institución / Empresa' : 'Nueva Institución / Empresa' }}
                    </h3>
                    <p class="text-xs text-surface-500 dark:text-surface-400 m-0 mt-0.5">
                        Registre los datos corporativos, fiscales y de contacto de la entidad.
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-4 pt-2">
            <!-- Razón Social / Nombre -->
            <div>
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                    Razón Social / Nombre de la Institución <span class="text-red-500">*</span>
                </label>
                <InputText
                    v-model="form.nombre"
                    fluid
                    class="text-sm font-semibold"
                    placeholder="Ej: Ministerio de Economía y Finanzas Públicas"
                />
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
                    showClear
                    fluid
                    class="text-sm"
                />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- NIT / Documento Fiscal -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        NIT / Documento Fiscal
                    </label>
                    <InputText
                        v-model="form.ci_nit"
                        fluid
                        class="text-sm"
                        placeholder="Ej: 1020304050"
                    />
                </div>

                <!-- Correo Institucional -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Correo Electrónico
                    </label>
                    <InputText
                        v-model="form.correo"
                        fluid
                        class="text-sm"
                        placeholder="contacto@institucion.gob.bo"
                        type="email"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- Teléfono Celular / WhatsApp con selector de país -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Teléfono Móvil / WhatsApp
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
                            placeholder="71524321"
                            class="flex-1 min-w-0 w-full text-sm !rounded-l-none focus:z-10 relative"
                            type="tel"
                            inputmode="numeric"
                        />
                    </div>
                </div>

                <!-- Teléfono Fijo -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        Teléfono Fijo / Central
                    </label>
                    <InputText
                        v-model="form.telefono_fijo"
                        fluid
                        class="text-sm"
                        placeholder="Ej: 22123456"
                    />
                </div>
            </div>

            <!-- Dirección -->
            <div>
                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                    Dirección Física <span class="text-surface-400 font-normal normal-case">(Opcional)</span>
                </label>
                <InputText
                    v-model="form.direccion"
                    fluid
                    class="text-sm"
                    placeholder="Ej: Av. Mariscal Santa Cruz, Edificio Centro"
                />
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 pt-3">
                <Button label="Cancelar" icon="pi pi-times" text severity="secondary" @click="$emit('update:visible', false)" />
                <Button
                    :label="institucion?.id ? 'Actualizar Institución' : 'Guardar Institución'"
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
    institucion: {
        type: Object,
        default: null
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
    tipo_cliente_id: 1,
    cliente_id: null
});

watch(
    () => props.visible,
    (val) => {
        if (val) {
            if (props.institucion) {
                form.id = props.institucion.id;
                form.nombre = props.institucion.nombre || '';
                form.ci_nit = props.institucion.ci_nit || '';
                form.correo = props.institucion.correo || '';
                form.telefono = props.institucion.telefono || '';
                form.telefono_codigo = props.institucion.telefono_codigo || defaultCode;
                form.telefono_fijo = props.institucion.telefono_fijo || '';
                form.direccion = props.institucion.direccion || '';
                form.naturaleza_juridica_id = props.institucion.naturaleza_juridica_id ?? null;
            } else {
                form.id = null;
                form.nombre = '';
                form.ci_nit = '';
                form.correo = '';
                form.telefono = '';
                form.telefono_codigo = defaultCode;
                form.telefono_fijo = '';
                form.direccion = '';
                form.naturaleza_juridica_id = null;
            }
        }
    }
);

const guardar = async () => {
    if (!form.nombre.trim()) {
        toast.add({ severity: 'warn', summary: 'Campo requerido', detail: 'Debe ingresar el nombre o razón social de la institución.', life: 3500 });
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
            tipo_cliente_id: 1,
            cliente_id: null
        };

        let res;
        if (form.id) {
            res = await clienteServices.actualizar(form.id, payload);
        } else {
            res = await clienteServices.guardar(payload);
        }

        toast.add({
            severity: 'success',
            summary: form.id ? 'Institución Actualizada' : 'Institución Registrada',
            detail: res.data?.message || 'Operación realizada con éxito.',
            life: 3500
        });

        const instGuardada = res.data?.cliente || res.data;
        emit('saved', instGuardada);
        emit('guardado', instGuardada);
        emit('update:visible', false);
    } catch (e) {
        console.error('Error al guardar institución', e);
        toast.add({
            severity: 'error',
            summary: 'Error al procesar',
            detail: e.response?.data?.message || 'No se pudo guardar la institución.',
            life: 4500
        });
    } finally {
        guardando.value = false;
    }
};
</script>
