import { Api } from "./ApiService";


export default {
    login: (credenciales) => {
        return Api().post('/v1/auth/login', credenciales);
    },
    registro: (datos) => {
        return Api().post('/v1/auth/register', datos);
    },
    perfil: () => {
        return Api().get('/v1/auth/profile');
    },
    actualizarPerfil: (datos) => {
        return Api().put('/v1/auth/profile', datos);
    },
    actualizarPassword: (datos) => {
        return Api().put('/v1/auth/password', datos);
    },
    salir: () => {
        return Api().post('/v1/auth/logout');
    }
}

