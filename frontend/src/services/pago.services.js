import { Api } from "./ApiService";

export default {
    registrarPago: async (cotizacionId, formData) => {
        const res = await Api().post(`cotizaciones/${cotizacionId}/registrar-pago`, formData, {
            headers: { "Content-Type": "multipart/form-data" }
        });
        if (typeof window !== "undefined") {
            window.dispatchEvent(new CustomEvent("cfchm:refrescar-notificaciones"));
        }
        return res;
    },
    
    listarPendientes: () => {
        return Api().get("administrativo/pagos-pendientes");
    },
    
    verificar: async (pagoId, datos) => {
        const res = await Api().put(`pagos/${pagoId}/verificar`, datos);
        if (typeof window !== "undefined") {
            window.dispatchEvent(new CustomEvent("cfchm:refrescar-notificaciones"));
        }
        return res;
    }
};
