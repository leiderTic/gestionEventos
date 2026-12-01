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
    },
    previewPdf: (id, payload) => {
        return Api().post(`plantillas-documentos/${id}/preview-pdf`, payload, {
            responseType: 'blob'
        });
    },
    htmlAPdf: (payload) => {
        return Api().post('plantillas-documentos/html-a-pdf', payload, {
            responseType: 'blob'
        });
    },
    obtenerGaleriaImagenes: () => {
        return Api().get('plantillas-documentos/galeria-imagenes');
    },
    subirImagen: (file, tipo = 'logo') => {
        const formData = new FormData();
        formData.append('imagen', file);
        formData.append('tipo', tipo);
        return Api().post('plantillas-documentos/upload-imagen', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        });
    }
};
