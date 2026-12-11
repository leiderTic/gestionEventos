import { Api } from "./ApiService";

export default {
    listar: () => {
        return Api().get('servicios');
    },
    mostrar: (id) => {
        return Api().get(`servicios/${id}`);
    },
    guardar: (servicio) => {
        return Api().post('servicios', servicio);
    },
    actualizar: (id, servicio) => {
        return Api().put(`servicios/${id}`, servicio);
    },
    eliminar: (id) => {
        return Api().delete(`servicios/${id}`);
    },
    // fases (opcional): las de la cotización; el backend las valida y con ellas arma la ventana de ocupación
    consultarOcupacion: (fechaIni, fechaFin, cotizacionId = null, fases = null) => {
        return Api().get('servicios/ocupacion', {
            params: { fecha_ini: fechaIni, fecha_fin: fechaFin, cotizacion_id: cotizacionId, ...(fases ? { fases } : {}) }
        });
    }
};