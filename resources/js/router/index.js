
import { createRouter, createWebHistory } from 'vue-router';

import Login from '../views/Login.vue';
import Dashboard from '../views/Dashboard.vue';
import Catalogo from '../views/Catalogo.vue';
import Registro from '../views/Registro.vue';
import Categorias from '../views/Categorias.vue';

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
    }

    return true;
});

export default router;
