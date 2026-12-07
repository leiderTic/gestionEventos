<template>
    <div
        v-if="alcanzoEstado(cotizacion, ESTADO.EN_ESPERA)"
        data-seccion-en-espera
        class="mb-6 p-4 sm:p-5 rounded-xl bg-surface-50/60 dark:bg-surface-800/30 border border-surface-200 dark:border-surface-700 space-y-4"
    >
        <!-- CABECERA: nombre de la etapa desde el catálogo `estados` -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-surface-200 dark:border-surface-700">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i :class="[presentacionEstado(ESTADO.EN_ESPERA).icon, 'text-base']"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-sm font-bold text-surface-900 dark:text-surface-0 m-0">{{ etapa?.nombre }}</h3>
                        <Tag v-if="!enEstado(cotizacion, ESTADO.EN_ESPERA)" value="Enviado a UAF" severity="info" icon="pi pi-check-circle" class="text-xs font-bold" />
                    </div>
                    <p class="text-xs text-surface-600 dark:text-surface-400 m-0 mt-0.5">{{ etapa?.descripcion }}</p>
                </div>
            </div>
            <span v-if="canEditar" v-tooltip.bottom="pendientesEnvio.length ? `Falta: ${pendientesEnvio.join('; ')}.` : 'Todo listo para enviar a UAF'" class="inline-block shrink-0">
                <Button label="Enviar a UAF" icon="pi pi-send" severity="success" size="small" class="font-bold text-xs shadow-xs" :disabled="pendientesEnvio.length > 0" :loading="enviando" @click="enviarAUaf" />
            </span>
        </div>

        <!-- Lo que falta cubrir (desde resumen_financiero) -->
        <Message v-if="canEditar && faltantes.length" severity="warn" icon="pi pi-exclamation-triangle" class="m-0">
            Pagos obligatorios pendientes:
            <template v-for="(t, idx) in faltantes" :key="t.codigo">
                <span v-if="idx">, </span><strong>{{ t.nombre }} Bs {{ formatMoney(t.pendiente) }}</strong>
            </template>
            (límite {{ formatDateShort(faltantes[0].fecha_limite) }}).
        </Message>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">
            <!-- DEPÓSITOS DE LA ETAPA -->
            <div class="xl:col-span-2 p-3.5 rounded-xl bg-surface-0 dark:bg-surface-800 border border-surface-200 dark:border-surface-700 shadow-xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-surface-700 dark:text-surface-300 m-0">
                        <i class="pi pi-wallet text-primary mr-1.5"></i>Depósitos de esta etapa
                    </p>
                    <Button
                        v-if="canEditar && !facturaFirmada && faltantes.length"
                        label="Registrar depósito"
                        icon="pi pi-plus"
                        size="small"
                        class="!py-1.5 !px-3 text-xs font-bold"
                        @click="$emit('registrar-deposito')"
                    />
                </div>

                <div v-if="!depositos.length" class="flex flex-col items-center justify-center py-6 rounded-xl border-2 border-dashed border-surface-200 dark:border-surface-700 text-center gap-1.5">
                    <i class="pi pi-inbox text-2xl text-surface-400"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Aún no se registraron depósitos en esta etapa</span>
                </div>

                <div
                    v-for="pago in depositos"
                    :key="pago.id"
                    class="flex flex-col sm:flex-row sm:items-center gap-3 p-3 rounded-lg border border-surface-200 dark:border-surface-700 bg-surface-50/60 dark:bg-surface-900/40"
                >
                    <Image v-if="pago.boucher_path" :src="getStorageUrl(pago.boucher_path)" preview imageClass="w-14 h-14 object-cover rounded-md border border-surface-200 dark:border-surface-700" class="shrink-0" />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-bold text-surface-900 dark:text-surface-0">{{ pago.tipo_pago?.nombre }} · cuota {{ pago.nro_cuota }}</span>
                            <Tag :value="presentacionEstadoPago(pago).label" :severity="presentacionEstadoPago(pago).severity" :icon="presentacionEstadoPago(pago).icon" class="text-xs px-2 py-0.5" />
                        </div>
                        <p class="text-sm text-surface-600 dark:text-surface-400 m-0 mt-0.5">
                            {{ pago.banco?.nombre || 'Banco' }} · N° {{ pago.nro_comprobante }} · {{ formatDateShort(pago.fecha_deposito) }} ·
                            <b class="text-surface-900 dark:text-surface-0">Bs {{ formatMoney(pago.monto_pagado) }}</b>
                        </p>
                        <p v-if="pagoEn(pago, ESTADO_PAGO.VERIFICADO) && pago.verificado_por" class="text-xs text-emerald-700 dark:text-emerald-400 m-0 mt-0.5">
                            <i class="pi pi-verified text-xs mr-1"></i>Validado por {{ pago.verificado_por?.name || 'UAF' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <template v-if="puedeValidar">
                            <Button v-if="pagoEn(pago, ESTADO_PAGO.PENDIENTE)" label="Validar" icon="pi pi-verified" severity="success" size="small" class="!py-1.5 !px-2.5 text-xs font-semibold" :loading="procesandoId === pago.id" @click="cambiarValidacion(pago, ESTADO_PAGO.VERIFICADO)" />
                            <Button v-else-if="pagoEn(pago, ESTADO_PAGO.VERIFICADO)" label="Desvalidar" icon="pi pi-undo" severity="warn" outlined size="small" class="!py-1.5 !px-2.5 text-xs font-semibold" :loading="procesandoId === pago.id" @click="cambiarValidacion(pago, ESTADO_PAGO.PENDIENTE)" />
                        </template>
                        <Button
                            v-if="canEditar && !facturaFirmada && pagoEn(pago, ESTADO_PAGO.PENDIENTE) && Number(pago.user_id) === Number(authStore.user?.id)"
                            icon="pi pi-trash"
                            severity="danger"
                            text
                            size="small"
                            v-tooltip.left="'Anular depósito'"
                            :loading="procesandoId === pago.id"
                            @click="anular(pago)"
                        />
                    </div>
                </div>
            </div>

            <!-- NOTA DE EMISIÓN DE FACTURA DE LA ETAPA: pendiente → pendiente de firma → firmada -->
            <div
                class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-800 border shadow-xs flex flex-col justify-between gap-3"
                :class="docFactura ? 'border-amber-200 dark:border-amber-800/60' : 'border-dashed border-surface-300 dark:border-surface-700'"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div :class="['w-8 h-8 rounded-lg flex items-center justify-center shrink-0', facturaFirmada ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400']">
                            <i :class="['text-base', facturaFirmada ? 'pi pi-lock' : 'pi pi-receipt']" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">Emisión de Factura</p>
                            <p class="text-xs text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                {{ docFactura ? `CITE: ${docFactura.cite} · ${formatDateShort(docFactura.fecha)}` : 'De los depósitos de esta etapa' }}
                            </p>
                        </div>
                    </div>
                    <Tag v-if="facturaFirmada" value="Firmado" severity="success" icon="pi pi-check-circle" class="text-xs px-2 py-0.5 shrink-0" />
                    <Tag v-else-if="docFactura" value="Pendiente Firma" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                    <Tag v-else value="Pendiente" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                </div>

                <div v-if="facturaFirmada" class="relative rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                    <iframe :src="getStorageUrl(docFactura.pdf_firmado_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'" class="w-full h-[150px] border-0 pointer-events-none select-none bg-white" loading="lazy" />
                    <div class="absolute inset-0 cursor-pointer" title="Click para ampliar" @click="verFirmado" />
                </div>
                <div v-else-if="docFactura" class="relative rounded-xl overflow-hidden border-2 border-amber-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                    <iframe v-if="miniaturaUrl" :src="miniaturaUrl + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'" class="w-full h-[150px] border-0 pointer-events-none select-none bg-white" loading="lazy" />
                    <div v-else class="flex flex-col items-center justify-center w-full h-[150px] p-3 text-center gap-2">
                        <i :class="cargandoMiniatura ? 'pi pi-spin pi-spinner' : 'pi pi-file-pdf'" class="text-2xl text-amber-500"></i>
                        <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">{{ cargandoMiniatura ? 'Generando vista previa...' : 'Pendiente de firma' }}</span>
                    </div>
                    <div class="absolute inset-0 cursor-pointer" title="Click para ver sin firmar" @click="verSinFirmar" />
                </div>
                <div v-else class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-dashed border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-800/40 p-3 text-center gap-1.5">
                    <i class="pi pi-receipt text-2xl text-amber-500"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">{{ depositosPorFacturar ? 'Nota pendiente de registro' : 'Registre primero los depósitos' }}</span>
                </div>

                <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                    <template v-if="facturaFirmada">
                        <Button label="Ver Firmado" icon="pi pi-verified" severity="success" class="!py-1.5 !px-3 text-xs font-semibold flex-1" @click="verFirmado" />
                        <Button label="Original" icon="pi pi-eye" severity="secondary" outlined :loading="cargandoPdf" class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0" @click="verSinFirmar" />
                    </template>
                    <template v-else-if="docFactura">
                        <Button label="Ver / Imprimir" icon="pi pi-print" severity="secondary" outlined :loading="cargandoPdf" class="!py-1.5 !px-2.5 text-xs font-semibold flex-1" @click="verSinFirmar" />
                        <Button v-if="canEditar" label="Subir Firmado" icon="pi pi-upload" severity="success" outlined class="!py-1.5 !px-2.5 text-xs font-semibold flex-1" @click="$emit('abrir-subir-firmado', { tipo: 'emision-factura', doc: docFactura })" />
                        <Button v-if="canEditar" icon="pi pi-pencil" severity="secondary" text class="!py-1.5 !px-2 text-xs shrink-0" title="Editar nota" @click="$emit('abrir-emision-factura')" />
                    </template>
                    <template v-else>
                        <Button v-if="canEditar" label="Generar Nota" icon="pi pi-file-edit" severity="primary" class="!py-1.5 !px-3 text-xs font-bold flex-1" :disabled="!depositosPorFacturar" @click="$emit('abrir-emision-factura')" />
                        <span v-else class="text-xs font-semibold text-surface-600 dark:text-surface-400 py-1.5"><i class="pi pi-lock text-xs mr-1"></i>La registra el ejecutivo comercial del expediente.</span>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { useEstadosStore } from '@/stores/estados';
import { useAvisar } from '@/composables/useAvisar';
import { useConfirmar } from '@/composables/useConfirmar';
import { enEstado, alcanzoEstado, presentacionEstado, documentoDeEtapa, pagosDeEtapa, pagoEn, presentacionEstadoPago, ESTADO, ESTADO_PAGO } from '@/utils/cotizacionProcesos';
import pagoServices from '@/services/pago.services';
import documentoServices from '@/services/documento.services';

// Etapa "En espera": Comercial completa saldo y garantía (obligatorios desde el Acta), emite la Nota de Emisión de
// Factura de esos depósitos y envía el expediente a UAF (Liquidación), donde UAF valida estos mismos depósitos.
const props = defineProps({
    cotizacion: { type: Object, required: true },
    canEditar: { type: Boolean, default: false },
    puedeValidar: { type: Boolean, default: false }
});
const emit = defineEmits(['updated', 'ver-pdf', 'registrar-deposito', 'abrir-emision-factura', 'abrir-subir-firmado']);

const authStore = useAuthStore();
const estadosStore = useEstadosStore();
const avisar = useAvisar();
const confirmar = useConfirmar();

const etapa = computed(() => estadosStore.porCodigo[ESTADO.EN_ESPERA]);
const depositos = computed(() => [...pagosDeEtapa(props.cotizacion, ESTADO.EN_ESPERA)].sort((a, b) => a.id - b.id));
const depositosPorFacturar = computed(() => depositos.value.some((p) => !pagoEn(p, ESTADO_PAGO.RECHAZADO)));
const docFactura = computed(() => documentoDeEtapa(props.cotizacion, 'EMISION_FACTURA', ESTADO.EN_ESPERA));
const facturaFirmada = computed(() => !!(docFactura.value && (docFactura.value.bloqueado || docFactura.value.pdf_firmado_path)));
const faltantes = computed(() => (props.cotizacion?.resumen_financiero?.tipos || []).filter((t) => t.pendiente > 0.01));

// Lo mismo que exige el backend para pasar a Liquidación
const pendientesEnvio = computed(() => [
    ...faltantes.value.map((t) => `${t.nombre} Bs ${formatMoney(t.pendiente)}`),
    ...(facturaFirmada.value ? [] : ['Nota de Emisión de Factura firmada'])
]);

const enviando = ref(false);
const procesandoId = ref(null);

const enviarAUaf = async () => {
    const ok = await confirmar({
        titulo: '¿Enviar el expediente a UAF?',
        mensaje: `Pasará a ${estadosStore.porCodigo[ESTADO.LIQUIDACION]?.nombre} para que UAF valide los depósitos y cargue su C31 y Factura.`,
        aceptar: 'Sí, enviar a UAF',
        severity: 'success',
        icono: 'pi pi-send'
    });
    if (!ok) return;
    try {
        enviando.value = true;
        const res = await pagoServices.enviarALiquidacion(props.cotizacion.id);
        emit('updated');
        avisar({ titulo: 'Enviado a UAF', mensaje: res.data?.message || 'Expediente enviado a UAF.' });
    } catch (e) {
        avisar({ titulo: 'No se pudo enviar', mensaje: e.response?.data?.message || 'No se pudo enviar el expediente a UAF.', severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        enviando.value = false;
    }
};

const anular = async (pago) => {
    const ok = await confirmar({
        titulo: '¿Anular el depósito?',
        mensaje: `Comprobante N° ${pago.nro_comprobante} por Bs ${formatMoney(pago.monto_pagado)}.`,
        detalle: 'Se elimina el registro y su comprobante.',
        aceptar: 'Sí, anular',
        severity: 'danger',
        icono: 'pi pi-trash'
    });
    if (!ok) return;
    try {
        procesandoId.value = pago.id;
        await pagoServices.eliminar(props.cotizacion.id, pago.id);
        emit('updated');
    } catch (e) {
        avisar({ titulo: 'No se pudo anular', mensaje: e.response?.data?.message || 'No se pudo anular el depósito.', severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        procesandoId.value = null;
    }
};

const cambiarValidacion = async (pago, estado) => {
    const validar = estado === ESTADO_PAGO.VERIFICADO;
    const ok = await confirmar({
        titulo: validar ? '¿Validar el boucher?' : '¿Revertir la validación?',
        mensaje: `${pago.tipo_pago?.nombre} · comprobante N° ${pago.nro_comprobante} por Bs ${formatMoney(pago.monto_pagado)}.`,
        detalle: validar ? 'Se registrará tu usuario y la fecha de validación en UAF.' : 'Deberá validarse nuevamente antes de devolver el expediente a Comercial.',
        aceptar: validar ? 'Sí, validar boucher' : 'Sí, desvalidar',
        severity: validar ? 'success' : 'warn',
        icono: validar ? 'pi pi-verified' : 'pi pi-undo'
    });
    if (!ok) return;
    try {
        procesandoId.value = pago.id;
        await pagoServices.verificar(pago.id, { estado });
        emit('updated');
    } catch (e) {
        avisar({ titulo: 'No se pudo actualizar', mensaje: e.response?.data?.message || 'No se pudo actualizar el boucher.', severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        procesandoId.value = null;
    }
};

// PDF de la nota: miniatura y vista del original sin firmar
const miniaturaUrl = ref(null);
const cargandoMiniatura = ref(false);
const cargandoPdf = ref(false);
const pdfSinFirmar = async () => new Blob([(await documentoServices.getDocumentoPdf(props.cotizacion.id, docFactura.value.id)).data], { type: 'application/pdf' });

watch(
    () => [docFactura.value?.id, docFactura.value?.updated_at, facturaFirmada.value],
    async () => {
        if (!docFactura.value?.id || facturaFirmada.value) return;
        try {
            cargandoMiniatura.value = true;
            const blob = await pdfSinFirmar();
            if (miniaturaUrl.value) URL.revokeObjectURL(miniaturaUrl.value);
            miniaturaUrl.value = URL.createObjectURL(blob);
        } catch (e) {
            console.warn('No se pudo cargar la miniatura de la nota de factura:', e);
        } finally {
            cargandoMiniatura.value = false;
        }
    },
    { immediate: true }
);
onUnmounted(() => {
    if (miniaturaUrl.value) URL.revokeObjectURL(miniaturaUrl.value);
});

const verFirmado = () => emit('ver-pdf', { titulo: 'Emisión de Factura (FIRMADO)', subtitulo: `CITE: ${docFactura.value.cite || 'S/N'}`, path: docFactura.value.pdf_firmado_path });
const verSinFirmar = async () => {
    try {
        cargandoPdf.value = true;
        emit('ver-pdf', { titulo: 'Nota Interna - Emisión de Factura', subtitulo: `CITE: ${docFactura.value.cite || 'S/N'} (sin firmar)`, path: URL.createObjectURL(await pdfSinFirmar()) });
    } catch (e) {
        avisar({ titulo: 'Error', mensaje: 'No se pudo generar el PDF de la nota.', severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        cargandoPdf.value = false;
    }
};

const getStorageUrl = (path) => {
    if (!path) return '';
    if (path.startsWith('http') || path.startsWith('blob:')) return path;
    const defaultOrigin = typeof window !== 'undefined' && window.location ? `http://${window.location.hostname}:8081` : 'http://localhost:8081';
    const baseUrl = import.meta.env.VITE_API_URL ? import.meta.env.VITE_API_URL.replace(/\/api\/?$/, '') : defaultOrigin;
    return `${baseUrl}/storage/${path.replace(/^\/+/, '')}`;
};
const formatMoney = (v) => Number(v || 0).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const formatDateShort = (fecha) => {
    if (!fecha) return '-';
    const d = new Date(String(fecha).slice(0, 10) + 'T12:00:00');
    return isNaN(d) ? fecha : d.toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' });
};
</script>
