
import api from './auth.js';

// Consultar redes sociales activas
export async function obtenerRedesPublicas() {
    const respuesta = await api.get('/redes-sociales');
    return respuesta.data;
}

// Listar todas las redes sociales
export async function listarRedesSociales() {
    const respuesta = await api.get('/admin/redes-sociales');
    return respuesta.data;
}

// Registrar una nueva red social
export async function crearRedSocial(datos) {
    const respuesta = await api.post('/admin/redes-sociales', datos);
    return respuesta.data;
}

// Actualizar una red social
export async function actualizarRedSocial(id, datos) {
    const respuesta = await api.put(`/admin/redes-sociales/${id}`, datos);
    return respuesta.data;
}

// Eliminar una red social
export async function eliminarRedSocial(id) {
    const respuesta = await api.delete(`/admin/redes-sociales/${id}`);
    return respuesta.data;
}
