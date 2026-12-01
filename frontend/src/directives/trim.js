/**
 * trim.js - Directiva personalizada de Vue 3 (v-trim)
 * 
 * Limpia automáticamente los espacios en blanco al inicio y al final (trim)
 * en el momento exacto en que el usuario sale del campo (evento blur o tecla TAB).
 * 
 * Uso en templates:
 * <InputText v-model="form.nombre" v-trim />
 * <Textarea v-model="form.descripcion" v-trim />
 */

export default {
    mounted(el) {
        const input = el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' ? el : el.querySelector('input, textarea');
        if (!input) return;

        // No aplicar sobre contraseñas o campos de tipo archivo
        if (input.type === 'password' || input.type === 'file') return;

        const handleBlur = () => {
            if (typeof input.value === 'string' && input.value.length > 0) {
                const trimmed = input.value.trim();
                if (input.value !== trimmed) {
                    input.value = trimmed;
                    // Notificar a Vue / v-model de la actualización del valor
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        };

        input.addEventListener('blur', handleBlur);
        el._trimHandler = handleBlur;
        el._trimInput = input;
    },
    unmounted(el) {
        if (el._trimInput && el._trimHandler) {
            el._trimInput.removeEventListener('blur', el._trimHandler);
        }
    }
};
