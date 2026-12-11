import { Api } from './ApiService';

export default {
    listar: (params = {}) => {
        return Api().get('cotizaciones', { params });
    },
    mostrar: (id) => {
        return Api().get(`cotizaciones/${id}`);
    },
    guardar: (datos) => {
        if (datos instanceof FormData) {
            return Api().post('cotizaciones', datos, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
        }
        return Api().post('cotizaciones', datos);
    },
    // Catálogo de fases de ocupación (premontaje, montaje, desmontaje, postmontaje)
    fasesOcupacion: () => {
        return Api().get('fases-ocupacion');
    },
    actualizar: (id, datos) => {
        return Api().put(`cotizaciones/${id}`, datos);
    },
    eliminar: (id) => {
        return Api().delete(`cotizaciones/${id}`);
    },
    preview: (datos) => {
        return Api().post('cotizaciones/preview', datos, { responseType: 'blob' });
    },
    imprimir: (id) => {
        return Api().get(`cotizaciones/${id}/imprimir`, { responseType: 'blob' });
    },
    subirRespaldo: (id, formData) => {
        return Api().post(`cotizaciones/${id}/subir-respaldo`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
    },
    getRespaldos: (id) => {
        return Api().get(`cotizaciones/${id}/respaldos`);
    },
    getFichaReservaPdf: (id) => {
        return Api().get(`cotizaciones/${id}/ficha-reserva-pdf`, { responseType: 'blob' });
    },
    confirmarReserva: (id, datos = {}) => {
        const config = datos instanceof FormData ? { headers: { 'Content-Type': 'multipart/form-data' } } : {};
        return Api().post(`cotizaciones/${id}/confirmar-reserva`, datos, config);
    },
    finalizarPaso1: (id) => {
        return Api().post(`cotizaciones/${id}/finalizar-paso-1`);
    },
    subirDocumentosBase: (id, formData) => {
        return Api().post(`cotizaciones/${id}/documentos-base`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
    }
};
