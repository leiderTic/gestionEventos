<template>
    <Dialog :visible="visible" @update:visible="$emit('update:visible', $event)" modal
        :style="{ width: '56rem', maxWidth: '96vw' }" :breakpoints="{ '960px': '85vw', '640px': '98vw' }">
        <template #header>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary dark:bg-primary/20 dark:text-primary-300 flex items-center justify-center flex-shrink-0">
                    <i class="pi pi-file-edit text-lg"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0 leading-tight">
                        {{ plantilla?.id ? 'Configuración de Plantilla Base' : 'Nueva Plantilla Base' }}
                    </h3>
                    <p class="text-xs text-surface-600 dark:text-surface-400 m-0 mt-0.5">
                        Edición de CITE, cuentas del Banco Unión, contactos institucionales y textos oficiales.
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-4 pt-1">
            <!-- Píldoras de Navegación por Pestañas -->
            <div class="flex flex-wrap gap-1.5 p-1 bg-surface-100 dark:bg-surface-800 rounded-xl border border-surface-200 dark:border-surface-700">
                <button
                    type="button"
                    v-for="tab in tabs"
                    :key="tab.id"
                    @click="tabActiva = tab.id"
                    :class="[
                        'flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer border-none',
                        tabActiva === tab.id
                            ? 'bg-surface-0 dark:bg-surface-900 text-primary shadow-xs'
                            : 'bg-transparent text-surface-600 dark:text-surface-400 hover:text-surface-900 dark:hover:text-surface-100'
                    ]"
                >
                    <i :class="tab.icon"></i>
                    <span>{{ tab.label }}</span>
                </button>
            </div>

            <!-- TAB 1: IDENTIFICACIÓN & CITE -->
            <div v-show="tabActiva === 'identificacion'" class="space-y-4">
                <div class="p-4 rounded-xl bg-surface-50 dark:bg-surface-900/40 border border-surface-200 dark:border-surface-700 space-y-4">
                    <div class="flex items-center gap-2 pb-2 border-b border-surface-200 dark:border-surface-700">
                        <i class="pi pi-id-card text-primary font-bold"></i>
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                            Identificación del Documento
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Título Oficial <span class="text-red-500">*</span>
                            </label>
                            <InputText v-model="form.titulo" fluid class="text-sm font-semibold" placeholder="Título visible del documento" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Código Identificador
                            </label>
                            <InputText v-model="form.codigo" fluid disabled class="text-sm bg-surface-100 dark:bg-surface-800 font-bold" />
                            <p class="text-[12px] text-surface-500 m-0 mt-1">Identificador del tipo de documento en el sistema.</p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Prefijo de CITE Oficial <span class="text-red-500">*</span>
                            </label>
                            <InputText v-model="form.prefijo_cite" fluid class="text-sm font-bold" placeholder="Ej: MEFP/UCPP/ UCFCM/NE N°" />
                            <p class="text-[12px] text-surface-500 m-0 mt-1">Formato prefijo con el que se emite la nota oficial institucional.</p>
                        </div>

                        <div class="flex items-center gap-3 pt-2">
                            <ToggleSwitch v-model="form.activo" inputId="plantilla_activa" />
                            <label for="plantilla_activa" class="text-xs font-bold text-surface-900 dark:text-surface-0 cursor-pointer">
                                Plantilla Activa (Disponible para emisión comercial)
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: CONTACTO & FIRMAS -->
            <div v-show="tabActiva === 'contacto'" class="space-y-4">
                <div class="p-4 rounded-xl bg-surface-50 dark:bg-surface-900/40 border border-surface-200 dark:border-surface-700 space-y-4">
                    <div class="flex items-center gap-2 pb-2 border-b border-surface-200 dark:border-surface-700">
                        <i class="pi pi-phone text-primary font-bold"></i>
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                            Canales de Contacto Oficial
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Teléfono de Contacto
                            </label>
                            <InputText v-model="form.parametros.telefono" fluid class="text-sm" placeholder="77240445" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Correo Institucional
                            </label>
                            <InputText v-model="form.parametros.correo_electronico" fluid class="text-sm" placeholder="heidy.burgoa@economiayfinanzas.gob.bo" />
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Siglas / Moscas Oficiales
                            </label>
                            <InputText v-model="form.parametros.moscas" fluid class="text-sm font-semibold" placeholder="RMRR/JLJC/HABB" />
                            <p class="text-[12px] text-surface-500 m-0 mt-1">Iniciales de los funcionarios responsables de la elaboración, revisión y firma.</p>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-surface-50 dark:bg-surface-900/40 border border-surface-200 dark:border-surface-700 space-y-4">
                    <div class="flex items-center gap-2 pb-2 border-b border-surface-200 dark:border-surface-700">
                        <i class="pi pi-user text-primary font-bold"></i>
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                            Autoridad Firmante
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Cargo Firmante
                            </label>
                            <InputText v-model="form.estatico.cargo_firmante" fluid class="text-sm" placeholder="Dirección General Ejecutiva" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Unidad / Institución Firmante
                            </label>
                            <InputText v-model="form.estatico.institucion_firmante" fluid class="text-sm" placeholder="Unidad de Coordinación de Programas y Proyectos (UCPP)" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: CUENTAS BANCARIAS & CONDICIONES -->
            <div v-show="tabActiva === 'cuentas'" class="space-y-4">
                <!-- Plazos generales -->
                <div class="p-4 rounded-xl bg-surface-50 dark:bg-surface-900/40 border border-surface-200 dark:border-surface-700 space-y-4">
                    <div class="flex items-center gap-2 pb-2 border-b border-surface-200 dark:border-surface-700">
                        <i class="pi pi-clock text-primary font-bold"></i>
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                            Plazos por Defecto
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Plazo Formalización / Anticipo
                            </label>
                            <InputText v-model="form.parametros.plazo_anticipo" fluid class="text-sm font-semibold" placeholder="tres (3) días hábiles" />
                        </div>

                        <div v-if="esArrendamiento">
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Plazo Saldo Restante
                            </label>
                            <InputText v-model="form.parametros.plazo_saldo" fluid class="text-sm font-semibold" placeholder="hasta diez (10) días calendario" />
                        </div>
                    </div>
                </div>

                <!-- Cuenta Anticipo / Recursos Propios -->
                <div class="p-4 rounded-xl bg-blue-50/40 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800 space-y-4">
                    <div class="flex items-center gap-2 pb-2 border-b border-blue-200 dark:border-blue-800 text-blue-900 dark:text-blue-300">
                        <i class="pi pi-wallet font-bold"></i>
                        <span class="text-xs font-bold uppercase tracking-wider">
                            {{ esArrendamiento ? 'Cuenta Anticipo / Pago de Arrendamiento (Recursos Propios)' : 'Cuenta Pago Total de Servicios (Recursos Propios)' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Entidad Bancaria
                            </label>
                            <InputText v-model="cuentaAnticipoBanco" fluid class="text-sm" placeholder="Banco Unión S.A." />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Número de Cuenta Corriente Fiscal
                            </label>
                            <InputText v-model="cuentaAnticipoNumero" fluid class="text-sm font-bold" placeholder="10000041434220" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Titular de la Cuenta
                            </label>
                            <InputText v-model="cuentaAnticipoTitular" fluid class="text-sm font-semibold" placeholder="MEFP-UCPP-RECURSOS PROPIOS" />
                        </div>

                        <div v-if="esArrendamiento">
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                % Anticipo
                            </label>
                            <InputNumber v-model="form.parametros.porcentaje_anticipo" fluid suffix="%" :min="0" :max="100" />
                        </div>

                        <div v-if="esArrendamiento">
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                % Saldo
                            </label>
                            <InputNumber v-model="form.parametros.porcentaje_saldo" fluid suffix="%" :min="0" :max="100" />
                        </div>

                        <div v-if="!esArrendamiento">
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                % Pago Total Servicios
                            </label>
                            <InputNumber v-model="form.parametros.porcentaje_pago_total" fluid suffix="%" :min="0" :max="100" />
                        </div>
                    </div>
                </div>

                <!-- Cuenta Garantía / Fondo Rotativo -->
                <div class="p-4 rounded-xl bg-teal-50/40 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800 space-y-4">
                    <div class="flex items-center gap-2 pb-2 border-b border-teal-200 dark:border-teal-800 text-teal-900 dark:text-teal-300">
                        <i class="pi pi-shield font-bold"></i>
                        <span class="text-xs font-bold uppercase tracking-wider">
                            Cuenta de Garantía de Cumplimiento (Fondo Rotativo)
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Entidad Bancaria
                            </label>
                            <InputText v-model="form.parametros.cuenta_garantia_banco" fluid class="text-sm" placeholder="Banco Unión S.A." />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Número de Cuenta Corriente Fiscal
                            </label>
                            <InputText v-model="form.parametros.cuenta_garantia_numero" fluid class="text-sm font-bold" placeholder="10000041433686" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Titular de la Cuenta
                            </label>
                            <InputText v-model="form.parametros.cuenta_garantia_titular" fluid class="text-sm font-semibold" placeholder="MEFP-UCPP-FONDO ROTATIVO" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                % Garantía
                            </label>
                            <InputNumber v-model="form.parametros.porcentaje_garantia" fluid suffix="%" :min="0" :max="100" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 4: TEXTOS & CLÁUSULAS INSTITUCIONALES -->
            <div v-show="tabActiva === 'textos'" class="space-y-4">
                <div class="p-4 rounded-xl bg-surface-50 dark:bg-surface-900/40 border border-surface-200 dark:border-surface-700 space-y-4">
                    <div class="flex items-center gap-2 pb-2 border-b border-surface-200 dark:border-surface-700">
                        <i class="pi pi-align-left text-primary font-bold"></i>
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                            Cláusulas y Textos Oficiales
                        </span>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Referencia Base del Documento
                            </label>
                            <InputText v-model="form.estatico.referencia_base" fluid class="text-sm font-semibold" />
                        </div>

                        <!-- Si es Arrendamiento -->
                        <template v-if="esArrendamiento">
                            <div>
                                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                    Párrafo de Agradecimiento y Disposición
                                </label>
                                <Textarea v-model="form.estatico.parrafo_agradecimiento" rows="3" fluid class="text-sm" autoResize />
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                    Normativa y Cumplimiento de Reglamento Operativo
                                </label>
                                <Textarea v-model="form.estatico.normativa_reglamento" rows="3" fluid class="text-sm" autoResize />
                            </div>
                        </template>

                        <!-- Si es Servicios Adicionales -->
                        <template v-else>
                            <div>
                                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                    Párrafo Introductorio
                                </label>
                                <Textarea v-model="form.estatico.parrafo_intro" rows="3" fluid class="text-sm" autoResize />
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                    Párrafo de Formalización de Servicios
                                </label>
                                <Textarea v-model="form.estatico.parrafo_formalizacion" rows="2" fluid class="text-sm" autoResize />
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                    Párrafo de Suscripción de Orden de Servicios
                                </label>
                                <Textarea v-model="form.estatico.parrafo_orden_servicios" rows="3" fluid class="text-sm" autoResize />
                            </div>
                        </template>

                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Despedida Institucional
                            </label>
                            <InputText v-model="form.estatico.despedida" fluid class="text-sm font-semibold" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 pt-3">
                <Button label="Cancelar" icon="pi pi-times" text severity="secondary" @click="$emit('update:visible', false)" />
                <Button label="Guardar Configuración" icon="pi pi-check" severity="primary" :loading="guardando" @click="guardarPlantilla" />
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import plantillaDocumentoServices from '@/services/plantillaDocumento.services';

const props = defineProps({
    visible: {
        type: Boolean,
        default: false
    },
    plantilla: {
        type: Object,
        default: null
    }
});

const emit = defineEmits(['update:visible', 'saved']);
const toast = useToast();

const guardando = ref(false);
const tabActiva = ref('identificacion');

const tabs = [
    { id: 'identificacion', label: '1. Identificación & CITE', icon: 'pi pi-file' },
    { id: 'contacto', label: '2. Contacto & Firmas', icon: 'pi pi-user' },
    { id: 'cuentas', label: '3. Cuentas & Plazos', icon: 'pi pi-wallet' },
    { id: 'textos', label: '4. Textos Oficiales', icon: 'pi pi-align-left' },
];

const form = reactive({
    id: null,
    codigo: '',
    titulo: '',
    prefijo_cite: '',
    activo: true,
    parametros: {},
    estatico: {}
});

const esArrendamiento = computed(() => {
    const cod = (form.codigo || props.plantilla?.codigo || '').toUpperCase();
    return cod.includes('ARRENDAMIENTO');
});

// Getter / Setter computados para cuenta de pago/anticipo unificados
const cuentaAnticipoBanco = computed({
    get: () => esArrendamiento.value ? form.parametros.cuenta_anticipo_banco : form.parametros.cuenta_pago_banco,
    set: (v) => {
        if (esArrendamiento.value) form.parametros.cuenta_anticipo_banco = v;
        else form.parametros.cuenta_pago_banco = v;
    }
});

const cuentaAnticipoNumero = computed({
    get: () => esArrendamiento.value ? form.parametros.cuenta_anticipo_numero : form.parametros.cuenta_pago_numero,
    set: (v) => {
        if (esArrendamiento.value) form.parametros.cuenta_anticipo_numero = v;
        else form.parametros.cuenta_pago_numero = v;
    }
});

const cuentaAnticipoTitular = computed({
    get: () => esArrendamiento.value ? form.parametros.cuenta_anticipo_titular : form.parametros.cuenta_pago_titular,
    set: (v) => {
        if (esArrendamiento.value) form.parametros.cuenta_anticipo_titular = v;
        else form.parametros.cuenta_pago_titular = v;
    }
});

watch(
    () => props.visible,
    (val) => {
        if (val) {
            tabActiva.value = 'identificacion';
            if (props.plantilla) {
                form.id = props.plantilla.id;
                form.codigo = props.plantilla.codigo || '';
                form.titulo = props.plantilla.titulo || '';
                form.prefijo_cite = props.plantilla.prefijo_cite || 'MEFP/UCPP/ UCFCM/NE N°';
                form.activo = props.plantilla.activo !== false;
                form.parametros = JSON.parse(JSON.stringify(props.plantilla.parametros_default || {}));
                form.estatico = JSON.parse(JSON.stringify(props.plantilla.contenido_estatico || {}));
            } else {
                form.id = null;
                form.codigo = '';
                form.titulo = '';
                form.prefijo_cite = 'MEFP/UCPP/ UCFCM/NE N°';
                form.activo = true;
                form.parametros = {};
                form.estatico = {};
            }
        }
    }
);

const guardarPlantilla = async () => {
    if (!form.titulo.trim()) {
        toast.add({ severity: 'warn', summary: 'Campo requerido', detail: 'Debe ingresar el título de la plantilla.', life: 3500 });
        tabActiva.value = 'identificacion';
        return;
    }
    if (!form.prefijo_cite.trim()) {
        toast.add({ severity: 'warn', summary: 'Campo requerido', detail: 'Debe ingresar el prefijo de CITE oficial.', life: 3500 });
        tabActiva.value = 'identificacion';
        return;
    }

    try {
        guardando.value = true;
        const payload = {
            titulo: form.titulo.trim(),
            prefijo_cite: form.prefijo_cite.trim(),
            activo: form.activo,
            parametros_default: form.parametros,
            contenido_estatico: form.estatico
        };

        let res;
        if (form.id) {
            res = await plantillaDocumentoServices.actualizar(form.id, payload);
        } else {
            payload.codigo = form.codigo.trim();
            res = await plantillaDocumentoServices.guardar(payload);
        }

        toast.add({
            severity: 'success',
            summary: 'Plantilla Guardada',
            detail: res.data?.message || 'Configuración de la plantilla guardada exitosamente.',
            life: 4000
        });

        emit('saved', res.data?.plantilla || res.data);
        emit('update:visible', false);
    } catch (e) {
        console.error('Error al guardar plantilla', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: e.response?.data?.message || 'No se pudo guardar la plantilla.',
            life: 4500
        });
    } finally {
        guardando.value = false;
    }
};
</script>
