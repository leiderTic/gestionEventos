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
    // eventos: [{ evento_id, requiere_evaluacion }] (tipos en que se ofrece); tarifas: [{ evento_id, temporada_id, precio_dia }]
    actualizarTarifas: (id, eventos, tarifas) => {
        return Api().put(`espacios/${id}/tarifas`, { eventos, tarifas });
    },
    eliminar: (id) => {
        return Api().delete(`espacios/${id}`);
    },
    // fases (opcional): las de la cotización; el backend las valida y con ellas arma la ventana de ocupación
    verificarDisponibilidad: (fechaIni, fechaFin, cotizacionId = null, fases = null) => {
        return Api().get('espacios/disponibilidad', {
            params: { fecha_ini: fechaIni, fecha_fin: fechaFin, cotizacion_id: cotizacionId, ...(fases ? { fases } : {}) }
        });
    },
    calendario: (params = {}) => {
        return Api().get('espacios/calendario', { params });
    }
}