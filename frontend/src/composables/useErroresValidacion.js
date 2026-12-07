import { ref, computed, nextTick } from 'vue';
import { useAvisar } from '@/composables/useAvisar';

// Valor de una ruta con puntos del payload ('facturas_detalle.0.nit'), como las claves de errores de Laravel
const valorEn = (objeto, ruta) => ruta.split('.').reduce((actual, parte) => (actual == null ? undefined : actual[parte]), objeto);
const huella = (valor) => JSON.stringify(valor ?? null);

/**
 * Errores de validación del backend (única fuente de las reglas) pintados en el formulario.
 * Ante un 422 con `errors`, cada campo rechazado se marca en rojo con el mensaje del servidor debajo y el error
 * desaparece apenas el usuario cambia ese valor. Lo que no tiene campo en pantalla y cualquier otro error
 * se muestran en el diálogo global (useAvisar), no en un toast.
 *
 * @param {() => object} obtenerValores Payload que se envía al guardar (mismas claves que valida el backend).
 *
 * En la plantilla: `:invalid="!!errores.cite"` y
 * `<small v-if="errores.cite" data-error-campo="cite" class="...">{{ errores.cite }}</small>`.
 */
export function useErroresValidacion(obtenerValores) {
    const avisar = useAvisar();
    // clave -> { mensaje, huella del valor rechazado }
    const recibidos = ref({});

    const errores = computed(() => {
        if (!Object.keys(recibidos.value).length) return {};
        const valores = obtenerValores();
        return Object.fromEntries(
            Object.entries(recibidos.value)
                .filter(([clave, error]) => huella(valorEn(valores, clave)) === error.huella)
                .map(([clave, error]) => [clave, error.mensaje])
        );
    });

    const reiniciar = () => {
        recibidos.value = {};
    };

    /** Muestra el error de un guardado: en los campos si es de validación, si no en el diálogo. */
    const manejarError = async (error, mensajePorDefecto) => {
        const lista = error?.response?.status === 422 ? error.response.data?.errors : null;
        if (!lista) {
            reiniciar();
            avisar({ titulo: 'No se pudo guardar', mensaje: error?.response?.data?.message || mensajePorDefecto, severity: 'danger', icono: 'pi pi-times-circle' });
            return;
        }

        const valores = obtenerValores();
        recibidos.value = Object.fromEntries(
            Object.entries(lista).map(([clave, mensajes]) => [clave, { mensaje: mensajes[0], huella: huella(valorEn(valores, clave)) }])
        );

        await nextTick();
        const marcas = [...document.querySelectorAll('[data-error-campo]')];
        marcas[0]?.scrollIntoView({ behavior: 'smooth', block: 'center' });

        const conCampo = new Set(marcas.map((el) => el.dataset.errorCampo));
        const sinCampo = Object.entries(lista).filter(([clave]) => !conCampo.has(clave)).map(([, mensajes]) => mensajes[0]);
        if (sinCampo.length) {
            avisar({ titulo: 'Revise el documento', mensaje: [...new Set(sinCampo)].join(' '), severity: 'warn', icono: 'pi pi-exclamation-triangle' });
        }
    };

    return { errores, reiniciar, manejarError };
}
