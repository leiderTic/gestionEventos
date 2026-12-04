import { Api } from './ApiService';

export default {
    listar: () => {
        return Api().get('tipo-interacciones-comerciales');
    }
};
