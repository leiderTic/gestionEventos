/**
 * trimInterceptor.js
 * Interceptor global de eventos focusout para eliminar espacios en blanco (trim)
 * de forma transparente al pulsar TAB o salir de cualquier campo de texto.
 * 
 * Ventajas:
 * 1. Funciona automáticamente en TODOS los formularios de la aplicación sin tocar cada template.
 * 2. Se activa exactamente al presionar TAB o hacer clic fuera del campo (focusout / blur).
 * 3. Ignora campos sensibles como contraseñas (type="password") y archivos.
 * 4. Permite excluir campos específicos agregando la clase 'no-trim' o data-no-trim.
 */

export function initGlobalTrimOnBlur() {
    if (typeof window === 'undefined') return;

    window.addEventListener(
        'focusout',
        (event) => {
            const target = event.target;
            if (!target) return;

            // Identificar si es input de texto o textarea
            const isInput =
                target.tagName === 'INPUT' &&
                !['password', 'file', 'checkbox', 'radio', 'button', 'submit', 'reset', 'range', 'hidden'].includes(target.type);
            const isTextarea = target.tagName === 'TEXTAREA';

            if (isInput || isTextarea) {
                // Verificar si tiene exclusión explícita
                if (target.classList.contains('no-trim') || target.dataset.noTrim !== undefined) {
                    return;
                }

                if (typeof target.value === 'string' && target.value.length > 0) {
                    const original = target.value;
                    const limpio = original.trim();

                    // Si tenía espacios sobrantes al inicio o al final
                    if (original !== limpio) {
                        target.value = limpio;
                        // Notificar a v-model de Vue / PrimeVue para actualizar el estado reactivo
                        target.dispatchEvent(new Event('input', { bubbles: true }));
                        target.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }
            }
        },
        true // useCapture = true para interceptar el evento inmediatamente al salir del foco
    );
}
