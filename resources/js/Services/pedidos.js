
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

// CONSULTAR RESUMEN DE PEDIDOS POR ESTADO
export const obtenerResumenPedidos = async () => {
    const respuesta = await api.get('/pedidos/resumen');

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

// ASIGNAR O ACTUALIZAR FECHA DE ENTREGA
export const actualizarFechaEntrega = async (id, fecha) => {
    const respuesta = await api.put(
        `/pedidos/${id}/fecha-entrega`,
        {
            fecha_entrega_prevista: fecha
        }
    );

    return respuesta.data;
};

// CONSULTAR FECHA DE ENTREGA
export const consultarFechaEntrega = async (id) => {
    const respuesta = await api.get(
        `/pedidos/${id}/fecha-entrega`
    );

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

// REGISTRAR NUEVO PEDIDO NORMAL O PERSONALIZADO
export const crearPedido = async (datos) => {

    const esFormulario = datos instanceof FormData;

    const respuesta = await api.post('/pedidos', datos, {
        headers: {
            Accept: 'application/json',
            'Content-Type': esFormulario
                ? 'multipart/form-data'
                : 'application/json'
        }
    });

    return respuesta.data;
};

// OBTENER FOTOGRAFÍA DE REFERENCIA
export const obtenerReferenciaImagen = async (pedidoId, detalleId) => {

    const respuesta = await api.get(
        `/pedidos/${pedidoId}/detalles/${detalleId}/referencia`,
        {
            responseType: 'blob'
        }
    );

    return respuesta.data;
};

// REGISTRAR COTIZACIÓN (ADMIN)
export const cotizarPedido = async (id, datos) => {
    const respuesta = await api.put(
        `/pedidos/${id}/cotizar`,
        datos
    );

    return respuesta.data;
};

// ACEPTAR COTIZACIÓN (CLIENTE)
export const aceptarCotizacion = async (id) => {
    const respuesta = await api.put(
        `/pedidos/${id}/cotizacion/aceptar`
    );

    return respuesta.data;
};

// RECHAZAR COTIZACIÓN (CLIENTE)
export const rechazarCotizacion = async (id) => {
    const respuesta = await api.put(
        `/pedidos/${id}/cotizacion/rechazar`
    );

    return respuesta.data;
};

// CANCELAR PEDIDO (ADMIN Y CLIENTE)
export const cancelarPedido = async (id, motivo) => {
    const respuesta = await api.put(
        `/pedidos/${id}/cancelar`,
        {
            motivo_cancelacion: motivo.trim()
        }
    );

    return respuesta.data;
};

// CONSULTAR TÉRMINOS DEL ANTICIPO PERSONALIZADO
export const consultarTerminosAnticipo = async (id) => {

    const respuesta = await api.get(
        `/pedidos/${id}/terminos-anticipo`
    );

    return respuesta.data;
};

// ACEPTAR TÉRMINOS DEL ANTICIPO PERSONALIZADO
export const aceptarTerminosAnticipo = async (id, version) => {

    const respuesta = await api.post(
        `/pedidos/${id}/terminos-anticipo`,
        {
            aceptado: true,
            version_terminos: version
        }
    );

    return respuesta.data;
};

// ======================================
// ACTUALIZAR ESTADO DEL PEDIDO
// ======================================

export async function actualizarEstadoPedido(id, estado) {

    const respuesta = await api.put(
        `/pedidos/${id}`,
        {
            estado: estado
        }
    );

    return respuesta.data;
}