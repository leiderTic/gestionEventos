<script setup>
import { ref, onMounted, computed } from 'vue';
import plantillaDocumentoServices from '@/services/plantillaDocumento.services';
import ModalPlantillaDocumentoForm from '@/components/plantillas/ModalPlantillaDocumentoForm.vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

const toast = useToast();
const confirm = useConfirm();

const plantillas = ref([]);
const loading = ref(false);
const filtroTexto = ref('');

const modalVisible = ref(false);
const plantillaSeleccionada = ref(null);

const plantillasFiltradas = computed(() => {
    const q = filtroTexto.value.trim().toLowerCase();
    if (!q) return plantillas.value;
    return plantillas.value.filter((p) =>
        p.titulo?.toLowerCase().includes(q) ||
        p.codigo?.toLowerCase().includes(q) ||
        p.prefijo_cite?.toLowerCase().includes(q)
    );
});

onMounted(() => {
    cargarPlantillas();
});

async function cargarPlantillas() {
    loading.value = true;
    try {
        const res = await plantillaDocumentoServices.listar();
        plantillas.value = res.data || [];
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudieron cargar las plantillas de documentos.',
            life: 4000
        });
    } finally {
        loading.value = false;
    }
}

function abrirEditarPlantilla(plantilla) {
    plantillaSeleccionada.value = plantilla;
    modalVisible.value = true;
}

function abrirCrearPlantilla() {
    plantillaSeleccionada.value = null;
    modalVisible.value = true;
}

function getCuentaPago(plantilla) {
    const params = plantilla.parametros_default || {};
    return {
        banco: params.cuenta_anticipo_banco || params.cuenta_pago_banco || 'Banco Unión S.A.',
        numero: params.cuenta_anticipo_numero || params.cuenta_pago_numero || '10000041434220',
        titular: params.cuenta_anticipo_titular || params.cuenta_pago_titular || 'MEFP-UCPP-RECURSOS PROPIOS'
    };
}

function getCuentaGarantia(plantilla) {
    const params = plantilla.parametros_default || {};
    return {
        banco: params.cuenta_garantia_banco || 'Banco Unión S.A.',
        numero: params.cuenta_garantia_numero || '10000041433686',
        titular: params.cuenta_garantia_titular || 'MEFP-UCPP-FONDO ROTATIVO'
    };
}
</script>

<template>
    <div class="card p-0 overflow-hidden shadow-sm border border-surface-200 dark:border-surface-700 rounded-xl">
        <ConfirmDialog />

        <!-- Encabezado y barra superior -->
        <div class="p-5 bg-white dark:bg-surface-900 border-b border-surface-200 dark:border-surface-700 flex flex-col gap-4">
            <div class="flex flex-col md:flex-row justify-between md:items-center gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-primary/10 text-primary dark:bg-primary/20 dark:text-primary-300 flex items-center justify-center text-xl border border-primary/20">
                        <i class="pi pi-file-edit"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-surface-900 dark:text-surface-0 m-0">Plantillas Institucionales de Documentos</h1>
                        <p class="text-xs text-surface-500 mt-0.5 m-0">
                            Configuración maestra de notas oficiales, correlativos CITE, cuentas bancarias fiscales y textos normativos.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Button label="Recargar" icon="pi pi-refresh" severity="secondary" outlined size="small" :loading="loading" @click="cargarPlantillas" />
                    <Button label="Nueva Plantilla" icon="pi pi-plus" size="small" @click="abrirCrearPlantilla" />
                </div>
            </div>

            <!-- Buscador -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-6">
                    <IconField>
                        <InputIcon class="pi pi-search" />
                        <InputText v-model="filtroTexto" placeholder="Buscar por título, código o prefijo CITE..." class="w-full text-sm" />
                    </IconField>
                </div>
            </div>
        </div>

        <!-- Estado de carga -->
        <div v-if="loading" class="p-12 flex flex-col items-center justify-center gap-3 text-surface-500">
            <i class="pi pi-spin pi-spinner text-3xl text-primary"></i>
            <span class="text-sm font-semibold">Cargando plantillas de documentos...</span>
        </div>

        <!-- Grid de Plantillas -->
        <div v-else class="p-6 bg-surface-50/50 dark:bg-surface-950/30">
            <div v-if="plantillasFiltradas.length === 0" class="py-12 text-center text-surface-500 space-y-2">
                <i class="pi pi-inbox text-4xl text-surface-400"></i>
                <p class="text-sm font-medium m-0">No se encontraron plantillas registradas.</p>
            </div>

            <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div
                    v-for="p in plantillasFiltradas"
                    :key="p.id"
                    class="bg-surface-0 dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-800 shadow-xs hover:shadow-md transition-all flex flex-col justify-between overflow-hidden"
                >
                    <!-- Header de la tarjeta -->
                    <div class="p-5 border-b border-surface-100 dark:border-surface-800 bg-surface-50/40 dark:bg-surface-900/40 flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary dark:bg-primary/20 dark:text-primary-300 flex items-center justify-center text-lg flex-shrink-0 border border-primary/20">
                                <i :class="p.codigo?.includes('SERVICIOS') ? 'pi pi-server' : 'pi pi-building'"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0 truncate">
                                        {{ p.titulo }}
                                    </h3>
                                    <span :class="[
                                        'text-xs font-bold px-2 py-0.5 rounded-full',
                                        p.activo ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-surface-200 text-surface-600 dark:bg-surface-800 dark:text-surface-400'
                                    ]">
                                        {{ p.activo ? 'Activa' : 'Inactiva' }}
                                    </span>
                                </div>
                                <p class="text-xs text-surface-500 m-0 mt-1 font-semibold">
                                    Código: <span class="text-surface-700 dark:text-surface-300">{{ p.codigo }}</span>
                                </p>
                            </div>
                        </div>

                        <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-surface-100 dark:bg-surface-800 text-surface-700 dark:text-surface-300 flex items-center gap-1 flex-shrink-0">
                            <i class="pi pi-file text-xs"></i>
                            {{ p.documentos_count ?? 0 }} emitidos
                        </span>
                    </div>

                    <!-- Cuerpo con datos clave -->
                    <div class="p-5 space-y-4 text-xs">
                        <!-- Prefijo CITE -->
                        <div class="p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 flex items-center justify-between">
                            <div>
                                <span class="text-surface-500 dark:text-surface-400 font-bold uppercase tracking-wider block text-[11px]">
                                    Prefijo CITE Oficial
                                </span>
                                <span class="text-sm font-bold text-surface-900 dark:text-surface-0">
                                    {{ p.prefijo_cite || 'S/N' }}
                                </span>
                            </div>
                            <span class="text-xs text-surface-500 font-medium">Ej: {{ p.prefijo_cite }} 001/{{ new Date().getFullYear() }}</span>
                        </div>

                        <!-- Cuentas bancarias -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Recursos Propios -->
                            <div class="p-3 rounded-xl bg-blue-50/50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/60">
                                <span class="text-blue-900 dark:text-blue-300 font-bold uppercase tracking-wider block text-[11px] mb-1">
                                    {{ p.codigo?.includes('SERVICIOS') ? 'Pago Servicios' : 'Anticipo (20%) / Saldo' }}
                                </span>
                                <p class="text-xs font-bold text-surface-900 dark:text-surface-100 m-0 truncate">
                                    {{ getCuentaPago(p).banco }}
                                </p>
                                <p class="text-xs font-semibold text-blue-700 dark:text-blue-300 m-0 mt-0.5">
                                    Cta: {{ getCuentaPago(p).numero }}
                                </p>
                                <p class="text-[11px] text-surface-500 m-0 mt-0.5 truncate">
                                    {{ getCuentaPago(p).titular }}
                                </p>
                            </div>

                            <!-- Fondo Rotativo -->
                            <div class="p-3 rounded-xl bg-teal-50/50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-900/60">
                                <span class="text-teal-900 dark:text-teal-300 font-bold uppercase tracking-wider block text-[11px] mb-1">
                                    Garantía ({{ p.parametros_default?.porcentaje_garantia ?? 20 }}%)
                                </span>
                                <p class="text-xs font-bold text-surface-900 dark:text-surface-100 m-0 truncate">
                                    {{ getCuentaGarantia(p).banco }}
                                </p>
                                <p class="text-xs font-semibold text-teal-700 dark:text-teal-300 m-0 mt-0.5">
                                    Cta: {{ getCuentaGarantia(p).numero }}
                                </p>
                                <p class="text-[11px] text-surface-500 m-0 mt-0.5 truncate">
                                    {{ getCuentaGarantia(p).titular }}
                                </p>
                            </div>
                        </div>

                        <!-- Contacto & Firmas -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-surface-600 dark:text-surface-400">
                            <div class="flex items-center gap-2 truncate">
                                <i class="pi pi-phone text-surface-400"></i>
                                <span>{{ p.parametros_default?.telefono || 'Sin teléfono' }}</span>
                            </div>
                            <div class="flex items-center gap-2 truncate">
                                <i class="pi pi-envelope text-surface-400"></i>
                                <span class="truncate">{{ p.parametros_default?.correo_electronico || 'Sin correo' }}</span>
                            </div>
                            <div class="flex items-center gap-2 truncate">
                                <i class="pi pi-tag text-surface-400"></i>
                                <span>Moscas: <b>{{ p.parametros_default?.moscas || 'S/N' }}</b></span>
                            </div>
                            <div class="flex items-center gap-2 truncate">
                                <i class="pi pi-clock text-surface-400"></i>
                                <span>Plazo: <b>{{ p.parametros_default?.plazo_anticipo || 'S/N' }}</b></span>
                            </div>
                        </div>
                    </div>

                    <!-- Footer con acciones -->
                    <div class="p-4 bg-surface-50/60 dark:bg-surface-900/80 border-t border-surface-100 dark:border-surface-800 flex items-center justify-between gap-3">
                        <span class="text-[11px] text-surface-500 font-medium">
                            Última modif.: {{ p.updated_at ? new Date(p.updated_at).toLocaleDateString() : 'N/D' }}
                        </span>

                        <Button
                            label="Configurar Plantilla"
                            icon="pi pi-pencil"
                            size="small"
                            severity="primary"
                            class="!font-bold !text-xs"
                            @click="abrirEditarPlantilla(p)"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Edición de Plantilla -->
        <ModalPlantillaDocumentoForm
            v-model:visible="modalVisible"
            :plantilla="plantillaSeleccionada"
            @saved="cargarPlantillas"
        />
    </div>
</template>
