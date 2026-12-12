import api from './auth.js';

// LISTAR PAGOS
export async function listarPagos() {
    const respuesta = await api.get('/pagos');
    return respuesta.data;
}

// CONSULTAR UN PAGO
export async function obtenerPago(id) {
    const respuesta = await api.get(`/pagos/${id}`);
    return respuesta.data;
}

// REGISTRAR PAGO
export async function registrarPago(datos) {
    const formulario = new FormData();

    formulario.append('pedido_id', datos.pedido_id);
    formulario.append('monto', datos.monto);
    formulario.append('metodo_pago', datos.metodo_pago);
    formulario.append('fecha_pago', datos.fecha_pago);

    if (datos.cuota_id) {
        formulario.append('cuota_id', datos.cuota_id);
    }

    if (datos.referencia) {
        formulario.append('referencia', datos.referencia);
    }

    if (datos.comprobante_archivo) {
        formulario.append(
            'comprobante_archivo',
            datos.comprobante_archivo
        );
    }

    const respuesta = await api.post('/pagos', formulario);

    return respuesta.data;
}

// CONFIRMAR PAGO (ADMIN)
export async function confirmarPago(id) {
    const respuesta = await api.put(`/pagos/${id}/confirmar`);
    return respuesta.data;
}

// RECHAZAR PAGO (ADMIN)
export async function rechazarPago(id, motivo) {
    const respuesta = await api.put(`/pagos/${id}/rechazar`, {
        motivo_rechazo: motivo.trim()
    });

    return respuesta.data;
}
