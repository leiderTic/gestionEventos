import { useConfirm } from 'primevue/useconfirm';

/**
 * Confirmación institucional con el ConfirmDialog global de PrimeVue (AppLayout).
 * Devuelve una promesa: `if (!(await confirmar({...}))) return;`
 *
 * @param {object} opciones
 * @param {string} opciones.titulo      Encabezado del diálogo.
 * @param {string} opciones.mensaje     Texto principal.
 * @param {string} [opciones.detalle]   Texto secundario (consecuencias de la acción).
 * @param {string} [opciones.aceptar]   Etiqueta del botón de acción.
 * @param {string} [opciones.severity]  Severidad del botón de acción (success, warn, danger, primary).
 * @param {string} [opciones.icono]     Ícono PrimeIcons del diálogo.
 */
export function useConfirmar() {
    const confirm = useConfirm();

    return ({ titulo, mensaje, detalle = '', aceptar = 'Confirmar', severity = 'primary', icono = 'pi pi-question-circle' }) =>
        new Promise((resolve) => {
            confirm.require({
                header: titulo,
                message: mensaje,
                detalle,
                icon: icono,
                severity,
                acceptProps: { label: aceptar, severity, icon: 'pi pi-check' },
                rejectProps: { label: 'Cancelar', severity: 'secondary', outlined: true },
                accept: () => resolve(true),
                reject: () => resolve(false),
                onHide: () => resolve(false)
            });
        });
}
