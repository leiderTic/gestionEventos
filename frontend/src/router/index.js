import AppLayout from '../layout/AppLayout.vue'
import { createRouter, createWebHistory } from 'vue-router';
import Login from '../views/auth/Login.vue'
import Dashboard from '../views/admin/dashboard/Dashboard.vue'
import NotFound from '../views/errors/NotFound.vue'
import CotizacionNuevo from '@/views/admin/cotizacion/CotizacionNuevo.vue';
import Cotizacion from '@/views/admin/cotizacion/Cotizacion.vue';
import CotizacionDetalle from '@/views/admin/cotizacion/CotizacionDetalle.vue';
import UsuarioList from '@/views/admin/usuarios/UsuarioList.vue';
import EspacioList from '@/views/admin/espacios/EspacioList.vue';
import ServicioList from '@/views/admin/servicios/ServicioList.vue';
import PlantillaDocumentoStudio from '@/views/admin/plantillas/PlantillaDocumentoStudio.vue';
import CalendarioEspacios from '@/views/admin/espacios/CalendarioEspacios.vue';
import BandejaUaf from '@/views/admin/financiera/BandejaUaf.vue';
import BandejaLegal from '@/views/admin/juridica/BandejaLegal.vue';
import UsuarioPerfil from '@/views/admin/perfil/UsuarioPerfil.vue';
import ClienteList from '@/views/admin/clientes/ClienteList.vue';
import InstitucionList from '@/views/admin/clientes/InstitucionList.vue';
import BitacoraList from '@/views/admin/bitacora/BitacoraList.vue';
import ReporteCartera from '@/views/admin/reportes/ReporteCartera.vue';
import ReporteAvance from '@/views/admin/reportes/ReporteAvance.vue';
import ReporteAnticipo from '@/views/admin/reportes/ReporteAnticipo.vue';
import ReporteRecaudacion from '@/views/admin/reportes/ReporteRecaudacion.vue';
import { useAuthStore } from '@/stores/auth';
import { useEstadosStore } from '@/stores/estados';

const routes = [
    {
        path: '/',
        redirect: { name: 'login' }
    },
    {
        path: '/login',
        name: 'login',
        component: Login,
        meta: {
            requiresIfAuth: true
        }
    },
    {
        path: '/admin',
        component: AppLayout,
        meta: {
            requiresAuth: true
        },
        children: [
            {
                path: 'dashboard',
                name: 'dashboard',
                component: Dashboard
            },
            {
                path: 'cotizacion/nueva',
                name: 'cotizacionNueva',
                component: CotizacionNuevo,
                meta: {
                    permission: 'cotizaciones.crear'
                }
            },
            {
                path: 'cotizacion/mias',
                name: 'misCotizaciones',
                component: Cotizacion,
                meta: {
                    scope: 'propias',
                    permission: ['cotizaciones.ver_propias', 'cotizaciones.crear']
                }
            },
            {
                path: 'cotizacion',
                name: 'cotizacion',
                component: Cotizacion,
                meta: {
                    scope: 'bandeja'
                }
            },
            {
                path: 'cotizacion/:id',
                name: 'cotizacionDetalle',
                component: CotizacionDetalle
            },
            {
                path: 'clientes',
                name: 'clientes',
                component: ClienteList
            },
            {
                path: 'instituciones',
                name: 'instituciones',
                component: InstitucionList
            },
            {
                path: 'financiera',
                name: 'bandejaUaf',
                component: BandejaUaf,
                meta: {
                    permission: ['uaf.ver_con_boucher', 'uaf.subir_c21_factura']
                }
            },
            {
                path: 'legal',
                name: 'bandejaLegal',
                component: BandejaLegal,
                meta: {
                    permission: ['legal.ver_pagadas', 'legal.revisar', 'contratos.gestionar']
                }
            },
            {
                path: 'espacios',
                name: 'espacios',
                component: EspacioList,
                meta: {
                    permission: 'catalogos.gestionar'
                }
            },
            {
                path: 'calendario',
                name: 'calendarioEspacios',
                component: CalendarioEspacios
            },
            {
                path: 'servicios',
                name: 'servicios',
                component: ServicioList,
                meta: {
                    permission: 'catalogos.gestionar'
                }
            },
            {
                path: 'plantillas-documentos',
                name: 'plantillasDocumentos',
                component: PlantillaDocumentoStudio,
                meta: {
                    permission: 'catalogos.gestionar'
                }
            },
            {
                path: 'usuarios',
                name: 'usuarios',
                component: UsuarioList,
                meta: {
                    permission: 'usuarios.gestionar'
                }
            },
            {
                path: 'roles',
                redirect: { name: 'usuarios' }
            },
            {
                path: 'bitacora',
                name: 'bitacora',
                component: BitacoraList,
                meta: {
                    permission: 'usuarios.gestionar'
                }
            },
            // Reportes: una hoja por pregunta sobre el desempeño de los técnicos comerciales
            { path: 'reportes', redirect: { name: 'reporteCartera' } },
            { path: 'reportes/cartera', name: 'reporteCartera', component: ReporteCartera, meta: { permission: 'reportes.ver' } },
            { path: 'reportes/avance', name: 'reporteAvance', component: ReporteAvance, meta: { permission: 'reportes.ver' } },
            { path: 'reportes/anticipo', name: 'reporteAnticipo', component: ReporteAnticipo, meta: { permission: 'reportes.ver' } },
            { path: 'reportes/recaudacion', name: 'reporteRecaudacion', component: ReporteRecaudacion, meta: { permission: 'reportes.ver' } },
            {
                path: 'perfil',
                name: 'perfil',
                component: UsuarioPerfil
            }
        ]
    },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: NotFound
    }
]

const router = createRouter({
    history: createWebHistory(),
    routes
})

// guardia de rutas
router.beforeEach(async (to, from) => {
    const authStore = useAuthStore();
    const token = authStore.token || localStorage.getItem('access_token');

    const requiresAuth = to.matched.some(record => record.meta.requiresAuth);
    const requiresIfAuth = to.matched.some(record => record.meta.requiresIfAuth);

    if (requiresAuth) {
        if (!token) {
            return { name: 'login' };
        }

        // Si hay token pero falta el perfil en memoria, sincronizar con backend
        if (!authStore.user) {
            try {
                await authStore.fetchMe();
            } catch (e) {
                authStore.logout();
                return { name: 'login' };
            }
        }

        // Catálogo de estados del expediente (una vez por sesión)
        try {
            await useEstadosStore().cargar();
        } catch (e) {
            console.error('No se pudo cargar el catálogo de estados:', e);
        }

        // Validación de permisos en la ruta actual o ancestros
        const matchedPermission = to.matched.find(record => record.meta.permission)?.meta.permission;
        if (matchedPermission && !authStore.can(matchedPermission)) {
            return { name: 'dashboard' };
        }

        return true;
    }

    if (requiresIfAuth && token) {
        return { name: 'dashboard' };
    }

    return true;
})

export default router
