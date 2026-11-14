import { Api } from './ApiService';

export default {
    listarPorCotizacion: (cotizacionId) => {
        return Api().get(`cotizaciones/${cotizacionId}/crms`);
    },
    guardar: (cotizacionId, data) => {
        return Api().post(`cotizaciones/${cotizacionId}/crms`, data);
    }
};
