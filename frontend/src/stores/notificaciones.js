import { defineStore } from "pinia";
import notificacionServices from "@/services/notificacion.services";

export const useNotificacionesStore = defineStore("notificaciones", {
    state: () => ({
        total: 0,
        notificaciones: [],
        loading: false,
        ultimaActualizacion: null
    }),

    actions: {
        async cargarPendientes() {
            try {
                this.loading = true;
                const res = await notificacionServices.obtenerPendientes();
                this.total = res.data?.total || 0;
                this.notificaciones = res.data?.notificaciones || [];
                this.ultimaActualizacion = new Date();
                return res.data;
            } catch (e) {
                console.error("Error al cargar notificaciones:", e);
            } finally {
                this.loading = false;
            }
        }
    }
});
