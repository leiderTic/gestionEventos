<script setup>
import ReporteHoja from '@/components/reportes/ReporteHoja.vue';
import ReporteIndicadores from '@/components/reportes/ReporteIndicadores.vue';
import ReporteBarrasTecnico from '@/components/reportes/ReporteBarrasTecnico.vue';
import ReporteTablaTecnicos from '@/components/reportes/ReporteTablaTecnicos.vue';
import ReporteCuadre from '@/components/reportes/ReporteCuadre.vue';
import { formatDecimal } from '@/composables/useColoresGrafico';
import { formatMonedaCompacta } from '@/utils/cotizacionProcesos';

const bs = (v) => `Bs ${formatMonedaCompacta(v)}`;
const porcentaje = (v) => `${formatDecimal(v)} %`;
const delTecnico = (t) => (e) => e.user_id === t.id;

const tarjetas = (r) => [
    { titulo: 'Monto cotizado', valor: bs(r.monto_cotizado), icono: 'pi pi-calculator', detalle: `${r.cotizaciones} cotizaciones del período`, ver: { titulo: 'Cotizaciones del período', filtro: () => true } },
    { titulo: 'Confirmado', valor: bs(r.monto_confirmado), icono: 'pi pi-check-circle', detalle: `${r.con_anticipo} con anticipo validado por UAF`, ver: { titulo: 'Confirmadas (anticipo validado)', filtro: (e) => e.con_anticipo } },
    { titulo: 'Recaudado', valor: bs(r.monto_recaudado), icono: 'pi pi-wallet', detalle: `${porcentaje(r.porcentaje_cobrado)} de lo confirmado · sin garantía`, ver: { titulo: 'Con pagos validados', filtro: (e) => e.monto_total_pagado > 0 } },
    { titulo: 'Por cobrar', valor: bs(r.monto_por_cobrar), icono: 'pi pi-hourglass', detalle: 'Saldo de las confirmadas', ver: { titulo: 'Confirmadas con saldo', filtro: (e) => e.con_anticipo && e.monto_total > e.monto_total_pagado } }
];

// Los tres tramos suman el monto cotizado de cada técnico
const seriesComposicion = [
    { campo: 'monto_recaudado', label: 'Recaudado', color: 'primario', titulo: (t) => `${t.nombre} · con pagos validados`, filtro: (t) => (e) => e.user_id === t.id && e.monto_total_pagado > 0 },
    { campo: 'monto_por_cobrar', label: 'Por cobrar', color: 'primarioSuave', titulo: (t) => `${t.nombre} · confirmadas con saldo`, filtro: (t) => (e) => e.user_id === t.id && e.con_anticipo && e.monto_total > e.monto_total_pagado },
    { campo: 'saldo_sin_confirmar', label: 'Sin confirmar', color: 'neutro', titulo: (t) => `${t.nombre} · sin anticipo validado`, filtro: (t) => (e) => e.user_id === t.id && !e.con_anticipo }
];

const seriesCobrado = [{ campo: 'porcentaje_cobrado', label: '% cobrado', color: 'primario', titulo: (t) => `${t.nombre} · confirmadas`, filtro: (t) => (e) => e.user_id === t.id && e.con_anticipo }];

const columnas = [
    { campo: 'monto_cotizado', titulo: 'Cotizado', formato: bs },
    { campo: 'monto_sin_confirmar', titulo: 'Sin confirmar', formato: bs },
    { campo: 'monto_confirmado', titulo: 'Confirmado', formato: bs },
    { campo: 'monto_recaudado', titulo: 'Recaudado', formato: bs },
    { campo: 'monto_por_cobrar', titulo: 'Por cobrar', formato: bs },
    { campo: 'porcentaje_cobrado', titulo: '% cobrado', barra: true, formato: porcentaje },
    { campo: 'pendiente_validacion', titulo: 'Por validar UAF', formato: bs },
    { campo: 'garantia_validada', titulo: 'Garantías', formato: bs }
];
</script>

<template>
    <ReporteHoja
        pregunta="¿Cuánto se cotiza y cuánto se recauda?"
        descripcion="Montos de cada técnico comercial, de lo ofrecido a lo cobrado. Los pagos cuentan en la gestión del evento, no en la fecha del depósito."
    >
        <template #default="{ reporte, ver }">
            <ReporteIndicadores :tarjetas="tarjetas(reporte.resumen)" @ver="ver" />
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
                <div class="xl:col-span-2">
                    <ReporteBarrasTecnico
                        titulo="De lo cotizado a lo cobrado"
                        descripcion="Cada barra es el monto cotizado del técnico: lo recaudado, lo que falta cobrar de las confirmadas y lo que aún no se confirma."
                        :tecnicos="reporte.tecnicos"
                        :series="seriesComposicion"
                        :formato="bs"
                        apilado
                        @ver="ver"
                    />
                </div>
                <ReporteCuadre :resumen="reporte.resumen" @ver="ver" />
            </div>
            <ReporteBarrasTecnico titulo="% cobrado de lo confirmado" descripcion="Parte del precio de las cotizaciones confirmadas que ya se cobró." :tecnicos="reporte.tecnicos" :series="seriesCobrado" :formato="porcentaje" :maximo="100" alto="h-[14rem]" @ver="ver" />
            <ReporteTablaTecnicos titulo="Montos por técnico" :tecnicos="reporte.tecnicos" :columnas="columnas" :totales="reporte.resumen" orden="monto_cotizado" @ver="ver" />
        </template>
    </ReporteHoja>
</template>
