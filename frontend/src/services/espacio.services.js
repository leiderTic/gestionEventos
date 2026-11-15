import { Api } from "./ApiService";

export default {
    listar: () => {
        return Api().get('espacios');
    },
    guardar: (espacio) => {
        return Api().post('espacios', espacio);
    },
    mostrar: (id) => {
        return Api().get(`espacios/${id}`);
    },
    actualizar: (id, espacio) => {
        return Api().put(`espacios/${id}`, espacio);
    },
    actualizarTarifas: (id, tarifas) => {
        return Api().put(`espacios/${id}/tarifas`, { tarifas });
    },
    eliminar: (id) => {
        return Api().delete(`espacios/${id}`);
    },
    verificarDisponibilidad: (fechaIni, fechaFin, cotizacionId = null) => {
        return Api().get('espacios/disponibilidad', {
            params: { fecha_ini: fechaIni, fecha_fin: fechaFin, cotizacion_id: cotizacionId }
        });
    },
    calendario: (params = {}) => {
        return Api().get('espacios/calendario', { params });
    }
}