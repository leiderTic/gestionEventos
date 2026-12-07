import { reactive } from 'vue';

// Duración del aviso de éxito antes de cerrarse solo (los de error o advertencia esperan a que el usuario los cierre)
export const CIERRE_AUTOMATICO_MS = 4000;

/**
 * Estado del aviso único de la aplicación, que dibuja `components/AvisoGlobal.vue` (montado una sola vez en AppLayout).
 * No es una confirmación: tiene un solo botón y no pregunta nada.
 */
export const estadoAviso = reactive({
    visible: false,
    titulo: '',
    mensaje: '',
    detalle: '',
    severity: 'success',
    icono: 'pi pi-check-circle',
    cierreAutomatico: false
});

let resolverActual = null;
let temporizador = null;

export function cerrarAviso() {
    clearTimeout(temporizador);
    estadoAviso.visible = false;
    resolverActual?.();
    resolverActual = null;
}

/**
 * Aviso institucional de un solo botón: confirma que un registro se guardó (se cierra solo a los pocos segundos)
 * o informa un error (queda abierto hasta que el usuario lo cierra). Devuelve una promesa que se resuelve al cerrarlo.
 *
 * @param {object} opciones
 * @param {string} opciones.titulo      Encabezado del diálogo.
 * @param {string} opciones.mensaje     Texto principal.
 * @param {string} [opciones.detalle]   Texto secundario.
 * @param {string} [opciones.severity]  success (por defecto), info, warn o danger.
 * @param {string} [opciones.icono]     Ícono PrimeIcons del diálogo.
 */
export function useAvisar() {
    return ({ titulo, mensaje, detalle = '', severity = 'success', icono = 'pi pi-check-circle' }) =>
        new Promise((resolve) => {
            cerrarAviso();
            Object.assign(estadoAviso, { titulo, mensaje, detalle, severity, icono, cierreAutomatico: severity === 'success', visible: true });
            resolverActual = resolve;
            if (estadoAviso.cierreAutomatico) temporizador = setTimeout(cerrarAviso, CIERRE_AUTOMATICO_MS);
        });
}
