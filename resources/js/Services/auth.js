
import axios from 'axios';
import { ref } from 'vue';

export const usuario = ref(
    JSON.parse(localStorage.getItem('usuario') || 'null')
);

export const token = ref(
    localStorage.getItem('token')
);

const api = axios.create({
    baseURL: '/api',
    headers: {
        Accept: 'application/json',
    },
});

// Agregar token a las solicitudes protegidas
api.interceptors.request.use((config) => {
    if (token.value) {
        config.headers.Authorization = `Bearer ${token.value}`;
    }

    return config;
});

// Registrar un cliente
export async function registrar(datos) {
    const respuesta = await api.post('/registro', datos);
    return respuesta.data;
}

// Iniciar sesión
export async function iniciarSesion(datos) {
    const respuesta = await api.post('/login', datos);

    token.value = respuesta.data.token;
    usuario.value = respuesta.data.usuario;

    localStorage.setItem('token', token.value);
    localStorage.setItem('usuario', JSON.stringify(usuario.value));

    return respuesta.data;
}

// Limpiar la sesión local
export function limpiarSesion() {
    localStorage.removeItem('token');
    localStorage.removeItem('usuario');

    token.value = null;
    usuario.value = null;
}

// Cerrar sesión
export async function cerrarSesion() {
    try {
        await api.post('/logout');
    } catch (error) {
        if (error.response?.status !== 401) {
            throw error;
        }
    }

    limpiarSesion();
}

// Obtener usuario autenticado
export async function obtenerUsuario() {
    const respuesta = await api.get('/user');

    usuario.value = respuesta.data;

    localStorage.setItem(
        'usuario',
        JSON.stringify(usuario.value)
    );

    return usuario.value;
}

// Verificar si existe una sesión
export function estaAutenticado() {
    return !!token.value;
}

// Verificar si el usuario es administrador
export function esAdministrador() {
    return usuario.value?.role === 'admin';
}

export default api;
