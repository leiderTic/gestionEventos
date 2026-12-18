<script setup>
import ReporteHoja from '@/components/reportes/ReporteHoja.vue';
import ReporteIndicadores from '@/components/reportes/ReporteIndicadores.vue';
import ReporteCurvaAvance from '@/components/reportes/ReporteCurvaAvance.vue';
import ReporteMatrizEtapas from '@/components/reportes/ReporteMatrizEtapas.vue';
import { ESTADO } from '@/utils/cotizacionProcesos';

// Hitos del flujo que el jefe sigue: envío a UAF, Acta y cierre (nombres desde el catálogo de estados)
const HITOS = [
    { codigo: ESTADO.VERIFICACION_UAF, icono: 'pi pi-send' },
    { codigo: ESTADO.REUNION_OPERATIVA, icono: 'pi pi-users' },
    { codigo: ESTADO.CONCLUIDO, icono: 'pi pi-flag' }
];

const tarjetas = (r) => {
    const total = r.resumen.cotizaciones;
    return HITOS.map(({ codigo, icono }) => {
        const estado = r.estados.find((e) => e.codigo === codigo);
        const cantidad = r.embudo.find((e) => e.codigo === codigo)?.cantidad || 0;
        return {
            titulo: `Llegaron a ${estado.nombre}`,
            valor: cantidad,
            icono,
            detalle: `${total ? Math.round((cantidad * 100) / total) : 0} % de ${total} cotizaciones`,
            ver: { titulo: `Llegaron a ${estado.nombre}`, filtro: (e) => e.estado_orden >= estado.orden }
        };
    });
};
</script>

<template>
    <ReporteHoja pregunta="¿Hasta qué etapa llegan los expedientes?" descripcion="Cuánto avanzan las cotizaciones de cada técnico comercial en el flujo.">
        <template #default="{ reporte, ver }">
            <ReporteIndicadores :tarjetas="tarjetas(reporte)" @ver="ver" />
            <ReporteCurvaAvance :tecnicos="reporte.tecnicos" :estados="reporte.estados" @ver="ver" />
            <ReporteMatrizEtapas :tecnicos="reporte.tecnicos" :estados="reporte.estados" @ver="ver" />
        </template>
    </ReporteHoja>
</template>
