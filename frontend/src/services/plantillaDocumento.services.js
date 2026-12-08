import { Api } from "./ApiService";

export default {
    listar: () => {
        return Api().get('plantillas-documentos');
    },
    guardar: (plantilla) => {
        return Api().post('plantillas-documentos', plantilla);
    },
    actualizar: (id, plantilla) => {
        return Api().put(`plantillas-documentos/${id}`, plantilla);
    },
    htmlAPdf: (payload) => {
        return Api().post('plantillas-documentos/html-a-pdf', payload, {
            responseType: 'blob'
        });
    },
    // Plantillas con formato_salida = docx: contenido del canvas sin paginar + hoja de la plantilla
    htmlADocx: (payload) => {
        return Api().post('plantillas-documentos/html-a-docx', payload, {
            responseType: 'blob'
        });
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
