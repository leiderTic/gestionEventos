import { Api } from './ApiService';

export default {
    subirDocumento: (cotizacionId, formData) => {
        return Api().post(`cotizaciones/${cotizacionId}/uaf-documentos`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
    },
    devolverAComercial: (cotizacionId) => {
        return Api().post(`cotizaciones/${cotizacionId}/uaf-devolver-comercial`);
    }
};
