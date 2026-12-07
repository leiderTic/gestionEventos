import { defineStore } from 'pinia';
import estadoServices from '@/services/estado.services';

/**
 * Catálogo de estados del expediente (tabla `estados`), cargado una vez por sesión.
 */
export const useEstadosStore = defineStore('estados', {
    state: () => ({
        lista: [],
        cargado: false
    }),

    getters: {
        porCodigo: (state) => Object.fromEntries(state.lista.map((e) => [e.codigo, e])),
        total: (state) => state.lista.length
    },

    actions: {
        async cargar() {
            if (this.cargado) return;
            const { data } = await estadoServices.listar();
            this.lista = Array.isArray(data) ? data : [];
            this.cargado = true;
        }
    }
});
