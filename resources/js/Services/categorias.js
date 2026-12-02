
import api from './auth.js';

// Listar categorías
export const listarCategorias = async () => {
    const respuesta = await api.get('/categorias');
    return respuesta.data;
};

// Consultar una categoría
export const obtenerCategoria = async (id) => {
    const respuesta = await api.get(`/categorias/${id}`);
    return respuesta.data;
};

// Crear categoría
export const crearCategoria = async (datos) => {
    const respuesta = await api.post('/categorias', datos);
    return respuesta.data;
};

// Actualizar categoría
export const actualizarCategoria = async (id, datos) => {
    const respuesta = await api.put(`/categorias/${id}`, datos);
    return respuesta.data;
};

// Eliminar categoría
export const eliminarCategoria = async (id) => {
    const respuesta = await api.delete(`/categorias/${id}`);
    return respuesta.data;
};
