import { Api } from "./ApiService";

export default {
    obtenerPendientes: () => {
        return Api().get("notificaciones/pendientes");
    }
};
