import { Api } from './ApiService';

export default {
    /**
     * Obtiene datos prellenados de la cotización y plantilla para el Formulario de Verificación de Habilitación
     */
    getFormularioVerificacion: (cotizacionId) => {
        return Api().get(`cotizaciones/${cotizacionId}/verificacion-habilitacion/formulario`);
    },

    /**
     * Guarda el Formulario de Verificación de Habilitación en verificaciones_habilitacion y cotizacion_documentos
     */
    guardarVerificacion: (cotizacionId, datos) => {
        return Api().post(`cotizaciones/${cotizacionId}/verificacion-habilitacion`, datos);
    },

    /**
     * Formulario del Acta de Reunión Operativa: plantilla, información general de la cotización y valores guardados o precargados
     */
    getFormularioActa: (cotizacionId) => {
        return Api().get(`cotizaciones/${cotizacionId}/acta-reunion-operativa/formulario`);
    },

    /**
     * Guarda el Acta de Reunión Operativa (documento de la cotización y su contenido) antes de su firma
     */
    guardarActa: (cotizacionId, datos) => {
        return Api().post(`cotizaciones/${cotizacionId}/acta-reunion-operativa`, datos);
    },

    /**
     * Sube o actualiza los documentos base en PDF (Solicitud de Arrendamiento y Verificación de Habilitación)
     */
    subirDocumentosBase: (cotizacionId, formData) => {
        return Api().post(`cotizaciones/${cotizacionId}/documentos-base`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
    },

    /**
     * Obtiene los datos precargados y valores por defecto para un tipo de documento ('respuesta-arrendamiento' | 'respuesta-servicios-adicionales')
     */
    getFormularioPorTipo: (cotizacionId, tipo) => {
        return Api().get(`cotizaciones/${cotizacionId}/documentos/${tipo}/formulario`);
    },

    /**
     * Guarda los datos y persiste el PDF oficial por tipo de documento
     */
    guardarPorTipo: (cotizacionId, tipo, datos) => {
        return Api().post(`cotizaciones/${cotizacionId}/documentos/${tipo}`, datos);
    },

    /**
     * Sube el PDF escaneado firmado de un documento emitido y bloquea su edición posterior
     */
    subirFirmadoPorTipo: (cotizacionId, tipo, formData) => {
        return Api().post(`cotizaciones/${cotizacionId}/documentos/${tipo}/subir-firmado`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
    },

    /**
     * Obtiene el PDF almacenado de un documento emitido
     */
    // Word de un documento guardado (plantillas con formato_salida docx), desde su contenido congelado
    getDocumentoWord: (cotizacionId, documentoId) => {
        return Api().get(`cotizaciones/${cotizacionId}/documentos/${documentoId}/docx`, {
            responseType: 'blob'
        });
    },

    getDocumentoPdf: (cotizacionId, documentoId) => {
        return Api().get(`cotizaciones/${cotizacionId}/documentos/${documentoId}/pdf`, {
            responseType: 'blob'
        });
    }
    ,
    getDocumentosLegales(cotizacionId) {
        return Api().get(`/cotizaciones/${cotizacionId}/documentos-legales`);
    },

    subirDocumentoLegal(cotizacionId, formData) {
        return Api().post(`/cotizaciones/${cotizacionId}/documentos-legales`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
    },

    eliminarDocumentoLegal(cotizacionId, docLegalId) {
        return Api().delete(`/cotizaciones/${cotizacionId}/documentos-legales/${docLegalId}`);
    },
    getFormularioEmisionFactura(cotizacionId) {
        return Api().get(`/cotizaciones/${cotizacionId}/emision-factura/formulario`);
    },

    guardarEmisionFactura(cotizacionId, data) {
        return Api().post(`/cotizaciones/${cotizacionId}/emision-factura`, data);
    },

    // Informe de Inicio (se entrega en Word)
    getFormularioInformeInicio(cotizacionId) {
        return Api().get(`/cotizaciones/${cotizacionId}/informe-inicio/formulario`);
    },

    guardarInformeInicio(cotizacionId, data) {
        return Api().post(`/cotizaciones/${cotizacionId}/informe-inicio`, data);
    },

    // Revisión legal: Comercial envía el expediente; Legal sube el Contrato Administrativo de Arrendamiento
    enviarALegal(cotizacionId) {
        return Api().post(`/cotizaciones/${cotizacionId}/enviar-legal`);
    },

    devolverDeLegalAComercial(cotizacionId) {
        return Api().post(`/cotizaciones/${cotizacionId}/legal-devolver-comercial`);
    },

    subirContratoArrendamiento(cotizacionId, formData) {
        return Api().post(`/cotizaciones/${cotizacionId}/contrato-arrendamiento`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
    },

    // Montaje y desmontaje: documentos en orden (pasos), formularios Word y actas en PDF
    getMontajeDesmontaje(cotizacionId) {
        return Api().get(`/cotizaciones/${cotizacionId}/montaje-desmontaje`);
    },

    // documento: 'logistica-evento' | 'nota-seguridad' | 'registro-vehiculos'
    getFormularioMontaje(cotizacionId, documento) {
        return Api().get(`/cotizaciones/${cotizacionId}/${documento}/formulario`);
    },

    guardarDocumentoMontaje(cotizacionId, documento, data) {
        return Api().post(`/cotizaciones/${cotizacionId}/${documento}`, data);
    },

    // tipo: 'entrega' | 'devolucion'
    subirActaAmbientes(cotizacionId, tipo, formData) {
        return Api().post(`/cotizaciones/${cotizacionId}/acta-ambientes/${tipo}`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
    },
};
