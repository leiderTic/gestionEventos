import { Api } from "./ApiService";

export default {
    listar: () => {
        return Api().get('plantillas-documentos');
    },
    mostrar: (id) => {
        return Api().get(`plantillas-documentos/${id}`);
    },
    guardar: (plantilla) => {
        return Api().post('plantillas-documentos', plantilla);
    },
    actualizar: (id, plantilla) => {
        return Api().put(`plantillas-documentos/${id}`, plantilla);
    },
    eliminar: (id) => {
        return Api().delete(`plantillas-documentos/${id}`);
    }
};
