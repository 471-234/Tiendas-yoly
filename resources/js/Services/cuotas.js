import api from './auth.js';

// LISTAR CUOTAS
export const listarCuotas = async () => {
    const respuesta = await api.get('/cuotas');
    return respuesta.data;
};

// CONSULTAR CUOTA
export const obtenerCuota = async (id) => {
    const respuesta = await api.get(`/cuotas/${id}`);
    return respuesta.data;
};

// CREAR CUOTA
export const crearCuota = async (datos) => {
    const respuesta = await api.post('/cuotas', datos);
    return respuesta.data;
};

// ACTUALIZAR CUOTA
export const actualizarCuota = async (id, datos) => {
    const respuesta = await api.put(`/cuotas/${id}`, datos);
    return respuesta.data;
};

// ELIMINAR CUOTA
export const eliminarCuota = async (id) => {
    const respuesta = await api.delete(`/cuotas/${id}`);
    return respuesta.data;
};