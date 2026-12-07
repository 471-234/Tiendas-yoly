import api from './auth.js';

// CONSULTAR PEDIDO POR CÓDIGO
export const consultarSeguimiento = async (codigo) => {
    const respuesta = await api.get(
        `/pedidos/seguimiento/${encodeURIComponent(codigo.trim().toUpperCase())}`
    );

    return respuesta.data;
};

// LISTAR PEDIDOS
export const listarPedidos = async () => {
    const respuesta = await api.get('/pedidos');

    return respuesta.data;
};

// CONSULTAR UN PEDIDO
export const obtenerPedido = async (id) => {
    const respuesta = await api.get(`/pedidos/${id}`);

    return respuesta.data;
};

// CONSULTAR PAGOS, CUOTAS Y SALDOS
export const obtenerFinanzasPedido = async (id) => {
    const respuesta = await api.get(`/pedidos/${id}/finanzas`);

    return respuesta.data;
};

// CONSULTAR AGENDA ADMINISTRATIVA
export const obtenerAgenda = async () => {
    const respuesta = await api.get('/agenda');

    return respuesta.data;
};

// CONSULTAR CALENDARIO
export const obtenerCalendario = async (desde, hasta) => {
    const respuesta = await api.get('/calendario', {
        params: {
            desde,
            hasta
        }
    });

    return respuesta.data;
};

// REGISTRAR NUEVO PEDIDO
export const crearPedido = async (datos) => {
    const respuesta = await api.post('/pedidos', datos);

    return respuesta.data;
};