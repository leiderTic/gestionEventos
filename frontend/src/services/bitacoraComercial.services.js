import { Api } from './ApiService';

export default {
    listarPorCotizacion: (cotizacionId) => {
        return Api().get(`cotizaciones/${cotizacionId}/bitacora-comercial`);
    },
    guardar: (cotizacionId, data) => {
        return Api().post(`cotizaciones/${cotizacionId}/bitacora-comercial`, data);
    }
};
