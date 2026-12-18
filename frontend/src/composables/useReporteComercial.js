import { ref, reactive, watch } from 'vue';
import reporteServices from '@/services/reporte.services';
import { useAvisar } from '@/composables/useAvisar';

// Estado compartido por las hojas de Reportes: los filtros se conservan al pasar de una hoja a otra
const filtros = reactive({ gestion: new Date().getFullYear(), tecnico_id: null, evento_id: null });
const reporte = ref(null);
const cargando = ref(false);
let clave = null;
let observando = false;
// Hasta la primera respuesta la gestión es la propuesta (año actual); luego se ajusta a la que sugiere el backend
let inicial = true;

/** Datos del reporte de desempeño comercial para los filtros vigentes (una sola consulta para todas las hojas). */
export function useReporteComercial() {
    const avisar = useAvisar();

    async function cargar() {
        const params = Object.fromEntries(Object.entries(filtros).filter(([, v]) => v !== null && v !== undefined));
        const nueva = JSON.stringify(params);
        if (nueva === clave && reporte.value) return;
        cargando.value = true;
        try {
            const { data } = await reporteServices.comercial(params);
            reporte.value = data;
            clave = nueva;
            if (inicial) {
                inicial = false;
                // Si el año actual no tiene eventos, se abre la gestión más reciente que sí tenga (el watch vuelve a cargar)
                if (filtros.gestion !== data.filtros.gestion_sugerida) filtros.gestion = data.filtros.gestion_sugerida;
            }
        } catch (e) {
            avisar({ titulo: 'No se pudo cargar el reporte', mensaje: e.response?.data?.message || 'Intente nuevamente.', severity: 'error', icono: 'pi pi-times-circle' });
        } finally {
            cargando.value = false;
        }
    }

    if (!observando) {
        watch(filtros, cargar);
        observando = true;
    }

    // Color fijo de cada técnico: su posición en la lista completa de técnicos del filtro
    const indiceTecnico = (id) => Math.max(0, (reporte.value?.filtros.tecnicos || []).findIndex((t) => t.id === id));

    return { filtros, reporte, cargando, cargar, indiceTecnico };
}
