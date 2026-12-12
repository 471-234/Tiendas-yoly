
import { createRouter, createWebHistory } from 'vue-router';

import Login from '../views/Login.vue';
import Dashboard from '../views/Dashboard.vue';
import Catalogo from '../views/Catalogo.vue';
import Registro from '../views/Registro.vue';
import Categorias from '../views/Categorias.vue';
import Productos from '../views/Productos.vue';
import Clientes from '../views/Clientes.vue';
import Seguimiento from '../views/Seguimiento.vue';
import Pedidos from '../views/Pedidos.vue';
import Agenda from '../views/Agenda.vue';
import Calendario from '../views/Calendario.vue';
import Perfil from '../views/Perfil.vue';
import MisPedidos from '../views/MisPedidos.vue';
import RedesSociales from '../views/RedesSociales.vue';
import PerfilAdmin from '../views/PerfilAdmin.vue';



import {
    estaAutenticado,
    esAdministrador,
    obtenerUsuario,
    limpiarSesion,
} from '../Services/auth.js';

const routes = [
    {
        path: '/',
        redirect: '/tienda',
    },
    {
        path: '/login',
        name: 'login',
        component: Login,
    },
    {
        path: '/registro',
        name: 'registro',
        component: Registro,
    },
    

    {
        path: '/inicio',
        name: 'dashboard',
        component: Dashboard,
        meta: {
            requiereAuth: true,
            requiereAdmin: true,
        },
    },
    {
        path: '/categorias',
        name: 'categorias',
        component: Categorias,
        meta: {
            requiereAuth: true,
            requiereAdmin: true,
        },
    },
    {
        path: '/tienda',
        name: 'tienda',
        component: Catalogo,
    },
    
    {
        path: '/productos',
        name: 'productos',
        component: Productos,
        meta: {
            requiereAuth: true,
            requiereAdmin: true
        }
    },


    {
        path: '/clientes',
        name: 'clientes',
        component: Clientes,
        meta: {
            requiereAuth: true,
            requiereAdmin: true
        }
    },

    {
        path: '/seguimiento',
        name: 'seguimiento',
        component: Seguimiento
    },

    {
        path: '/pedidos',
        name: 'pedidos',
        component: Pedidos,
        meta: {
            requiereAuth: true,
            requiereAdmin: true
        }
    },

    {
    path: '/agenda',
    name: 'agenda',
    component: Agenda,
    meta: {
        requiereAuth: true,
        requiereAdmin: true
    }
    },

    {
        path: '/calendario',
        name: 'calendario',
        component: Calendario,
        meta: {
            requiereAuth: true,
            requiereAdmin: true
        }
    },


    {
        path: '/mi-perfil',
        name: 'perfil',
        component: Perfil,
        meta: {
            requiereAuth: true,
            requiereCliente: true,
        },
    },

    {  
        path: '/mis-pedidos',
        name: 'mis-pedidos',
        component: MisPedidos,
        meta: {
            requiereAuth: true,
            requiereCliente: true,
        },
    },

    {
        path: '/redes-sociales',
        name: 'redes-sociales',
        component: RedesSociales,
        meta: {
            requiereAuth: true,
            requiereAdmin: true
        }
    },

    {
        path: '/perfil-admin',
        name: 'perfil-admin',
        component: PerfilAdmin,
        meta: {
            requiereAuth: true,
            requiereAdmin: true,
        },
    },


];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {

    if (to.meta.requiereAuth) {

        if (!estaAutenticado()) {
            return { name: 'login' };
        }

        try {
            await obtenerUsuario();
        } catch (error) {
            if (error.response?.status === 401) {
                limpiarSesion();
                return { name: 'login' };
            }

            return false;
        }

        if (to.meta.requiereAdmin && !esAdministrador()) {
            return { name: 'tienda' };
        }

           if (to.meta.requiereCliente && esAdministrador()) {
            return { name: 'dashboard' };
        }
    }

    return true;
});

export default router;
