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
    
    // Anula un depósito pendiente de la etapa de cobro actual (antes de firmar su nota de factura)
    eliminar: (cotizacionId, pagoId) => Api().delete(`cotizaciones/${cotizacionId}/pagos/${pagoId}`),

    // En espera → Liquidación
    enviarALiquidacion: (cotizacionId) => Api().post(`cotizaciones/${cotizacionId}/enviar-liquidacion`),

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
