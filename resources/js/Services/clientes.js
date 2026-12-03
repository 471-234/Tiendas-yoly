import api from './auth.js';

// LISTAR TODOS LOS CLIENTES
export const listarClientes = async () => {
    const respuesta = await api.get('/clientes');

    return respuesta.data;
};

// CONSULTAR UN CLIENTE
export const obtenerCliente = async (id) => {
    const respuesta = await api.get(`/clientes/${id}`);

    return respuesta.data;
};

// ACTUALIZAR CLIENTE
export const actualizarCliente = async (id, datos) => {
    const respuesta = await api.put(
        `/clientes/${id}`,
        datos
    );

    return respuesta.data;
};

// ELIMINAR CLIENTE
export const eliminarCliente = async (id) => {
    const respuesta = await api.delete(`/clientes/${id}`);

    return respuesta.data;
};

// CONSULTAR MI PERFIL
export const obtenerMiPerfil = async () => {
    const respuesta = await api.get('/mi-perfil');
    return respuesta.data;
};

// ACTUALIZAR MI PERFIL
export const actualizarMiPerfil = async (datos) => {
    const respuesta = await api.put('/mi-perfil', datos);
    return respuesta.data;
};