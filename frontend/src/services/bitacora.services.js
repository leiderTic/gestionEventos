import { Api } from "./ApiService";

export default {
    listar: (params = {}) => {
        return Api().get('bitacora', { params });
    },
    listarSesiones: (params = {}) => {
        return Api().get('bitacora/sesiones', { params });
    }
};
