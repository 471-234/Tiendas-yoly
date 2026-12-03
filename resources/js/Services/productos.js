
import api from './auth.js';

// CONSULTAR TODOS LOS PRODUCTOS
export const listarProductos = async () => {
    const respuesta = await api.get('/productos');
    return respuesta.data;
};

// CONSULTAR UN PRODUCTO ESPECÍFICO
export const obtenerProducto = async (id) => {
    const respuesta = await api.get(`/productos/${id}`);
    return respuesta.data;
};

// REGISTRAR UN PRODUCTO
export const crearProducto = async (datos) => {
    const respuesta = await api.post('/productos', datos);
    return respuesta.data;
};

// ACTUALIZAR UN PRODUCTO
export const actualizarProducto = async (id, datos) => {
    const respuesta = await api.put(`/productos/${id}`, datos);
    return respuesta.data;
};

// ELIMINAR UN PRODUCTO
export const eliminarProducto = async (id) => {
    const respuesta = await api.delete(`/productos/${id}`);
    return respuesta.data;
};

// CONSULTAR IMÁGENES DE UN PRODUCTO
export const listarImagenes = async (productoId) => {
    const respuesta = await api.get(
        `/productos/${productoId}/imagenes`
    );

    return respuesta.data;
};

// SUBIR UNA IMAGEN
export const subirImagen = async (
    productoId,
    archivo,
    esPrincipal = false
) => {
    const datos = new FormData();

    datos.append('producto_id', productoId);
    datos.append('imagen', archivo);
    datos.append('es_principal', esPrincipal ? '1' : '0');

    const respuesta = await api.post('/imagenes', datos);

    return respuesta.data;
};

// ELIMINAR UNA IMAGEN
export const eliminarImagen = async (id) => {
    const respuesta = await api.delete(`/imagenes/${id}`);
    return respuesta.data;
};

// ESTABLECER IMAGEN PRINCIPAL
export const establecerImagenPrincipal = async (id) => {
    const respuesta = await api.put(
        `/imagenes/${id}/principal`
    );

    return respuesta.data;
};
