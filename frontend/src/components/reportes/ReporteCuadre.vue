<script setup>
import { computed } from 'vue';
import { formatMonedaCompacta } from '@/utils/cotizacionProcesos';

/**
 * Cuadre de montos del período (como una planilla de tesorería): cotizado − sin confirmar = confirmado;
 * confirmado − recaudado = por cobrar. Aparte, lo que no es cobro del precio: depósitos sin validar y garantías.
 */
const props = defineProps({
    resumen: { type: Object, required: true }
});

const emit = defineEmits(['ver']);
const bs = (v) => `Bs ${formatMonedaCompacta(v)}`;

const lineas = computed(() => {
    const r = props.resumen;
    return [
        { signo: '', concepto: 'Monto cotizado', valor: r.monto_cotizado, ver: { titulo: 'Cotizaciones del período', filtro: () => true } },
        { signo: '−', concepto: 'Sin confirmar (sin anticipo validado)', valor: r.monto_sin_confirmar, ver: { titulo: 'Sin anticipo validado', filtro: (e) => !e.con_anticipo } },
        { signo: '=', concepto: 'Confirmado', valor: r.monto_confirmado, total: true, ver: { titulo: 'Confirmadas (anticipo validado)', filtro: (e) => e.con_anticipo } },
        { signo: '−', concepto: 'Recaudado (pagos validados)', valor: r.recaudado_confirmado, ver: { titulo: 'Confirmadas con pagos validados', filtro: (e) => e.con_anticipo && e.monto_total_pagado > 0 } },
        { signo: '=', concepto: 'Por cobrar', valor: r.monto_por_cobrar, total: true, ver: { titulo: 'Confirmadas con saldo', filtro: (e) => e.con_anticipo && e.monto_total > e.monto_total_pagado } }
    ];
});

const aparte = computed(() => {
    const r = props.resumen;
    return [
        r.recaudado_sin_confirmar > 0 && { concepto: 'Anticipos incompletos ya validados (en recaudado, sin confirmar)', valor: r.recaudado_sin_confirmar },
        { concepto: 'Depósitos de arrendamiento pendientes de validar por UAF', valor: r.pendiente_validacion, ver: { titulo: 'Con depósitos pendientes de validar', filtro: (e) => e.pendiente_validacion > 0 } },
        { concepto: 'Garantías validadas (se devuelven; no son cobro del precio)', valor: r.garantia_validada, ver: { titulo: 'Con garantía validada', filtro: (e) => e.garantia_validada > 0 } }
    ].filter(Boolean);
});
</script>

<template>
    <div class="card !mb-0 h-full flex flex-col gap-3">
        <div>
            <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0">Cuadre del período</h3>
            <p class="text-sm text-surface-600 dark:text-surface-400 m-0">Del monto cotizado a lo que falta cobrar.</p>
        </div>
        <table class="w-full text-sm">
            <tbody>
                <tr
                    v-for="linea in lineas"
                    :key="linea.concepto"
                    class="cursor-pointer hover:bg-surface-50 dark:hover:bg-surface-800"
                    :class="linea.total ? 'border-t border-surface-300 dark:border-surface-600 font-bold text-surface-900 dark:text-surface-0' : 'text-surface-700 dark:text-surface-200'"
                    @click="emit('ver', linea.ver)"
                >
                    <td class="py-1.5 w-5 text-center font-bold text-surface-500">{{ linea.signo }}</td>
                    <td class="py-1.5">{{ linea.concepto }}</td>
                    <td class="py-1.5 text-right tabular-nums whitespace-nowrap">{{ bs(linea.valor) }}</td>
                </tr>
            </tbody>
        </table>
        <div class="border-t border-dashed border-surface-300 dark:border-surface-600 pt-2 flex flex-col gap-1">
            <span class="text-xs font-bold uppercase tracking-wider text-surface-600 dark:text-surface-400">Aparte</span>
            <div
                v-for="item in aparte"
                :key="item.concepto"
                class="flex justify-between gap-3 text-sm text-surface-700 dark:text-surface-200"
                :class="item.ver ? 'cursor-pointer hover:text-primary' : ''"
                @click="item.ver && emit('ver', item.ver)"
            >
                <span>{{ item.concepto }}</span>
                <span class="tabular-nums whitespace-nowrap font-semibold">{{ bs(item.valor) }}</span>
            </div>
        </div>
    </div>
</template>
