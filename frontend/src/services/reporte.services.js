import { Api } from './ApiService';

export default {
    // Desempeño comercial por técnico: { gestion, tecnico_id, evento_id } (opcionales)
    comercial: (params = {}) => Api().get('reportes/comercial', { params })
};
