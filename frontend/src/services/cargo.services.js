import { Api } from './ApiService';

export default {
    listar: () => {
        return Api().get('cargos');
    },
    /** Titulares vigentes de los cargos de firma y el usuario actual como remitente. */
    firmantes: () => {
        return Api().get('firmantes');
    }
};
