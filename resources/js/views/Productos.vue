
<script setup>
import { ref, computed, onMounted } from 'vue';
import {
    Package,
    Plus,
    Search,
    Pencil,
    Trash2,
    X,
    LoaderCircle,
    ArrowLeft,
    ShoppingBag,
    CheckCircle2,
    AlertCircle,
    Images,
    Star,
    Upload
} from 'lucide-vue-next';

import {
    listarProductos,
    crearProducto,
    actualizarProducto,
    eliminarProducto,
    listarImagenes,
    subirImagen,
    eliminarImagen,
    establecerImagenPrincipal
} from '../Services/productos.js';

import { listarCategorias } from '../Services/categorias.js';

// VARIABLES
const productos = ref([]);
const categorias = ref([]);

const busqueda = ref('');
const filtroCategoria = ref('');
const filtroEstado = ref('');

const cargando = ref(true);
const guardando = ref(false);

const mensaje = ref('');
const error = ref('');
const errorFormulario = ref('');
const errores = ref({});

const modalAbierto = ref(false);
const modalEliminar = ref(false);
const editando = ref(false);

const productoSeleccionado = ref(null);

// FORMULARIO
const formulario = ref({
    categoria_id: '',
    nombre: '',
    descripcion: '',
    precio: '',
    cantidad: 0,
    condicion: 'nuevo',
    estado: 'disponible'
});

// CARGAR INFORMACIÓN
const cargarDatos = async () => {
    cargando.value = true;
    error.value = '';

    try {
        const [listaProductos, listaCategorias] =
            await Promise.all([
                listarProductos(),
                listarCategorias()
            ]);

        productos.value = listaProductos;
        categorias.value = listaCategorias;

    } catch (e) {
        error.value = 'No se pudo cargar la información.';
    } finally {
        cargando.value = false;
    }
};

// FILTRAR PRODUCTOS
const productosFiltrados = computed(() => {
    const texto = busqueda.value.toLowerCase().trim();

    return productos.value.filter(producto => {
        const coincideBusqueda =
            producto.nombre.toLowerCase().includes(texto) ||
            (producto.descripcion || '')
                .toLowerCase().includes(texto);

        const coincideCategoria =
            !filtroCategoria.value ||
            Number(producto.categoria_id) ===
            Number(filtroCategoria.value);

        const coincideEstado =
            !filtroEstado.value ||
            producto.estado === filtroEstado.value;

        return coincideBusqueda &&
            coincideCategoria &&
            coincideEstado;
    });
});

// CONTADORES
const totalDisponibles = computed(() =>
    productos.value.filter(
        p => p.estado === 'disponible'
    ).length
);

const totalAgotados = computed(() =>
    productos.value.filter(
        p => p.estado === 'agotado'
    ).length
);

const totalInactivos = computed(() =>
    productos.value.filter(
        p => p.estado === 'inactivo'
    ).length
);

// MOSTRAR IMAGEN PRINCIPAL
const imagenPrincipal = (producto) => {
    const imagenes = producto.imagenes || [];

    const imagen = imagenes.find(
        i => i.es_principal
    ) || imagenes[0];

    return imagen
        ? `/storage/${imagen.ruta_imagen}`
        : null;
};

// FORMATO DEL PRECIO
const formatoPrecio = (precio) => {
    return Number(precio).toLocaleString('es-HN', {
        style: 'currency',
        currency: 'HNL'
    });
};

// ABRIR FORMULARIO NUEVO
const abrirNuevo = () => {
    editando.value = false;
    productoSeleccionado.value = null;
    errores.value = {};
    errorFormulario.value = '';
    mensaje.value = '';

    formulario.value = {
        categoria_id: '',
        nombre: '',
        descripcion: '',
        precio: '',
        cantidad: 0,
        condicion: 'nuevo',
        estado: 'disponible'
    };

    modalAbierto.value = true;
};

// ABRIR FORMULARIO PARA EDITAR
const abrirEditar = (producto) => {
    editando.value = true;
    productoSeleccionado.value = producto;
    errores.value = {};
    errorFormulario.value = '';
    mensaje.value = '';

    formulario.value = {
        categoria_id: producto.categoria_id,
        nombre: producto.nombre,
        descripcion: producto.descripcion || '',
        precio: producto.precio,
        cantidad: producto.cantidad,
        condicion: producto.condicion,
        estado: producto.estado
    };

    modalAbierto.value = true;
};

// CERRAR FORMULARIO
const cerrarModal = () => {
    if (guardando.value) return;

    modalAbierto.value = false;
    errores.value = {};
    errorFormulario.value = '';
};

// GUARDAR PRODUCTO
const guardarProducto = async () => {
    errores.value = {};
    errorFormulario.value = '';
    mensaje.value = '';

    if (!formulario.value.nombre.trim()) {
        errorFormulario.value =
            'El nombre del producto es obligatorio.';
        return;
    }

    if (!formulario.value.categoria_id) {
        errorFormulario.value =
            'Debes seleccionar una categoría.';
        return;
    }

    if (
        formulario.value.precio === '' ||
        !Number.isFinite(Number(formulario.value.precio)) ||
        Number(formulario.value.precio) < 0
    ) {
        errorFormulario.value =
            'Ingresa un precio válido.';
        return;
    }

    if (
        formulario.value.cantidad === '' ||
        !Number.isInteger(Number(formulario.value.cantidad)) ||
        Number(formulario.value.cantidad) < 0
    ) {
        errorFormulario.value =
            'La cantidad debe ser un número entero positivo o cero.';
        return;
    }

    guardando.value = true;

    const datos = {
        categoria_id: Number(formulario.value.categoria_id),
        nombre: formulario.value.nombre.trim(),
        descripcion: formulario.value.descripcion.trim() || null,
        precio: Number(formulario.value.precio),
        cantidad: Number(formulario.value.cantidad),
        condicion: formulario.value.condicion,
        estado: formulario.value.estado
    };

    try {
        let respuesta;

        if (editando.value) {
            respuesta = await actualizarProducto(
                productoSeleccionado.value.id,
                datos
            );
        } else {
            respuesta = await crearProducto(datos);
        }

        mensaje.value = respuesta.mensaje;
        modalAbierto.value = false;

        await cargarDatos();

    } catch (e) {
        errores.value = e.response?.data?.errors || {};

        errorFormulario.value =
            e.response?.data?.mensaje ||
            e.response?.data?.message ||
            'No se pudo guardar el producto.';

    } finally {
        guardando.value = false;
    }
};

// CONFIRMAR ELIMINACIÓN
const confirmarEliminar = (producto) => {
    productoSeleccionado.value = producto;
    errorFormulario.value = '';
    mensaje.value = '';
    modalEliminar.value = true;
};

// ELIMINAR PRODUCTO
const borrarProducto = async () => {
    if (!productoSeleccionado.value) return;

    guardando.value = true;
    errorFormulario.value = '';

    try {
        const respuesta = await eliminarProducto(
            productoSeleccionado.value.id
        );

        mensaje.value = respuesta.mensaje;
        modalEliminar.value = false;

        await cargarDatos();

    } catch (e) {
        errorFormulario.value =
            e.response?.data?.mensaje ||
            e.response?.data?.message ||
            'No se pudo eliminar el producto.';

    } finally {
        guardando.value = false;
    }
};

const nombreEstado = (estado) => {
    const estados = {
        disponible: 'Disponible',
        agotado: 'Agotado',
        inactivo: 'Inactivo'
    };

    return estados[estado] || estado;
};

const claseEstado = (estado) => {
    const clases = {
        disponible: 'bg-green-100 text-green-700',
        agotado: 'bg-red-100 text-red-700',
        inactivo: 'bg-gray-100 text-gray-600'
    };

    return clases[estado] || clases.inactivo;
};

// GESTIÓN DE IMÁGENES
const modalImagenes = ref(false);
const productoImagenes = ref(null);
const imagenes = ref([]);
const archivoImagen = ref(null);
const entradaImagen = ref(null);
const esPrincipal = ref(false);
const cargandoImagenes = ref(false);
const procesandoImagen = ref(false);
const errorImagen = ref('');
const mensajeImagen = ref('');
const imagenAEliminar = ref(null);

const cargarImagenes = async () => {
    cargandoImagenes.value = true;
    try {
        imagenes.value = await listarImagenes(productoImagenes.value.id);
    } catch (e) {
        errorImagen.value = 'No se pudieron cargar las imágenes.';
    } finally {
        cargandoImagenes.value = false;
    }
};

const abrirImagenes = async (producto) => {
    productoImagenes.value = producto;
    imagenes.value = [];
    archivoImagen.value = null;
    esPrincipal.value = false;
    imagenAEliminar.value = null;
    errorImagen.value = '';
    mensajeImagen.value = '';
    modalImagenes.value = true;
    await cargarImagenes();
};

const cerrarImagenes = () => {
    if (procesandoImagen.value || cargandoImagenes.value) return;
    modalImagenes.value = false;
};

const seleccionarArchivo = (evento) => {
    archivoImagen.value = evento.target.files[0] || null;
    errorImagen.value = '';
};

const ejecutarCambioImagen = async (accion, mensajeAlternativo) => {
    if (procesandoImagen.value || cargandoImagenes.value) return;
    procesandoImagen.value = true;
    errorImagen.value = '';
    mensajeImagen.value = '';
    try {
        const respuesta = await accion();
        mensajeImagen.value = respuesta.mensaje || mensajeAlternativo;
        await cargarImagenes();
        await cargarDatos();
    } catch (e) {
        errorImagen.value = e.response?.data?.errors?.imagen?.[0]
            || e.response?.data?.mensaje
            || e.response?.data?.message
            || 'No se pudo completar la operación.';
    } finally {
        procesandoImagen.value = false;
    }
};

const guardarImagen = async () => {
    const archivo = archivoImagen.value;
    if (!archivo) {
        errorImagen.value = 'Selecciona una imagen.';
        return;
    }
    if (!/\.(jpe?g|png|webp)$/i.test(archivo.name) || archivo.size > 5 * 1024 * 1024) {
        errorImagen.value = 'Selecciona una imagen JPG, JPEG, PNG o WEBP de máximo 5 MB.';
        return;
    }
    await ejecutarCambioImagen(async () => {
        const respuesta = await subirImagen(productoImagenes.value.id, archivo,
            esPrincipal.value || imagenes.value.length === 0);
        archivoImagen.value = null;
        esPrincipal.value = false;
        if (entradaImagen.value) entradaImagen.value.value = '';
        return respuesta;
    }, 'Imagen registrada correctamente.');
};

const hacerPrincipal = (imagen) => ejecutarCambioImagen(
    () => establecerImagenPrincipal(imagen.id), 'Imagen principal actualizada.');

const borrarImagen = async () => {
    const imagen = imagenAEliminar.value;
    if (!imagen) return;
    await ejecutarCambioImagen(async () => {
        const respuesta = await eliminarImagen(imagen.id);
        imagenAEliminar.value = null;
        return respuesta;
    }, 'Imagen eliminada correctamente.');
};

onMounted(cargarDatos);
</script>

<template>
    <div class="min-h-screen bg-[#FFF8FC] p-4 sm:p-6 lg:p-10">

        <!-- ENCABEZADO -->
        <RouterLink
            to="/inicio"
            class="inline-flex items-center gap-2 text-pink-600
                   hover:text-pink-800 mb-6"
        >
            <ArrowLeft :size="18" />
            Volver al panel
        </RouterLink>

        <div class="flex flex-col sm:flex-row sm:items-center
                    justify-between gap-4 mb-6">

            <div>
                <h1 class="text-3xl font-bold text-gray-800">
                    Productos
                </h1>

                <p class="text-gray-500 mt-1">
                    Administra el inventario de Tienda Yoly.
                </p>
            </div>

            <button
                @click="abrirNuevo"
                class="flex items-center justify-center gap-2
                       bg-pink-600 hover:bg-pink-700 text-white
                       px-5 py-3 rounded-xl"
            >
                <Plus :size="20" />
                Nuevo producto
            </button>
        </div>

        <!-- TARJETAS DE RESUMEN -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

            <div class="bg-white border border-pink-100
                        rounded-2xl p-5 shadow-sm">
                <Package class="text-pink-600 mb-3" />
                <p class="text-sm text-gray-500">Total de productos</p>
                <p class="text-3xl font-bold text-gray-800">
                    {{ productos.length }}
                </p>
            </div>

            <div class="bg-white border border-green-100
                        rounded-2xl p-5 shadow-sm">
                <CheckCircle2 class="text-green-600 mb-3" />
                <p class="text-sm text-gray-500">Disponibles</p>
                <p class="text-3xl font-bold text-green-600">
                    {{ totalDisponibles }}
                </p>
            </div>

            <div class="bg-white border border-red-100
                        rounded-2xl p-5 shadow-sm">
                <AlertCircle class="text-red-500 mb-3" />
                <p class="text-sm text-gray-500">Agotados</p>
                <p class="text-3xl font-bold text-red-500">
                    {{ totalAgotados }}
                </p>
            </div>

            <div class="bg-white border border-gray-100
                        rounded-2xl p-5 shadow-sm">
                <Package class="text-gray-500 mb-3" />
                <p class="text-sm text-gray-500">Inactivos</p>
                <p class="text-3xl font-bold text-gray-600">
                    {{ totalInactivos }}
                </p>
            </div>
        </div>

        <!-- MENSAJE EXITOSO -->
        <div
            v-if="mensaje"
            class="bg-green-50 text-green-700 rounded-xl
                   p-4 mb-5 flex items-center gap-2"
        >
            <CheckCircle2 :size="20" />
            {{ mensaje }}
        </div>

        <!-- BUSCADOR Y FILTROS -->
        <div class="bg-white rounded-2xl border border-pink-100
                    p-4 mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">

            <div class="relative">
                <Search
                    :size="20"
                    class="absolute left-3 top-3 text-gray-400"
                />

                <input
                    v-model="busqueda"
                    type="text"
                    placeholder="Buscar producto..."
                    class="w-full border border-gray-200
                           rounded-xl pl-10 pr-4 py-3 outline-none
                           focus:border-pink-400"
                />
            </div>

            <select
                v-model="filtroCategoria"
                class="border border-gray-200 rounded-xl p-3"
            >
                <option value="">Todas las categorías</option>

                <option
                    v-for="categoria in categorias"
                    :key="categoria.id"
                    :value="categoria.id"
                >
                    {{ categoria.nombre }}
                </option>
            </select>

            <select
                v-model="filtroEstado"
                class="border border-gray-200 rounded-xl p-3"
            >
                <option value="">Todos los estados</option>
                <option value="disponible">Disponibles</option>
                <option value="agotado">Agotados</option>
                <option value="inactivo">Inactivos</option>
            </select>
        </div>

        <!-- CARGANDO -->
        <div
            v-if="cargando"
            class="flex justify-center items-center gap-3
                   py-16 text-pink-600"
        >
            <LoaderCircle class="animate-spin" />
            Cargando productos...
        </div>

        <!-- ERROR -->
        <div
            v-else-if="error"
            class="bg-red-50 text-red-600 rounded-xl p-4"
        >
            {{ error }}

            <button
                @click="cargarDatos"
                class="underline ml-2"
            >
                Reintentar
            </button>
        </div>

        <!-- TABLA -->
        <div
            v-else
            class="bg-white border border-pink-100
                   rounded-2xl shadow-sm overflow-x-auto"
        >
            <table class="w-full text-left whitespace-nowrap">

                <thead class="bg-pink-50 text-gray-600 text-sm">
                    <tr>
                        <th class="p-4">Producto</th>
                        <th class="p-4">Categoría</th>
                        <th class="p-4">Precio</th>
                        <th class="p-4">Cantidad</th>
                        <th class="p-4">Condición</th>
                        <th class="p-4">Estado</th>
                        <th class="p-4">Acciones</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">

                    <tr
                        v-for="producto in productosFiltrados"
                        :key="producto.id"
                        class="hover:bg-pink-50/40"
                    >
                        <td class="p-4">
                            <div class="flex items-center gap-3">

                                <img
                                    v-if="imagenPrincipal(producto)"
                                    :src="imagenPrincipal(producto)"
                                    :alt="producto.nombre"
                                    class="w-14 h-14 rounded-xl
                                           object-cover"
                                />

                                <div
                                    v-else
                                    class="w-14 h-14 bg-pink-100
                                           rounded-xl flex items-center
                                           justify-center"
                                >
                                    <ShoppingBag class="text-pink-400" />
                                </div>

                                <span class="font-medium text-gray-800">
                                    {{ producto.nombre }}
                                </span>
                            </div>
                        </td>

                        <td class="p-4 text-gray-600">
                            {{ producto.categoria?.nombre || 'Sin categoría' }}
                        </td>

                        <td class="p-4 font-semibold text-pink-600">
                            {{ formatoPrecio(producto.precio) }}
                        </td>

                        <td class="p-4">
                            {{ producto.cantidad }}
                        </td>

                        <td class="p-4 text-gray-600">
                            {{
                                producto.condicion === 'nuevo'
                                    ? 'Nuevo'
                                    : 'Segunda mano'
                            }}
                        </td>

                        <td class="p-4">
                            <span
                                :class="claseEstado(producto.estado)"
                                class="px-3 py-1 rounded-full text-xs
                                       font-medium"
                            >
                                {{ nombreEstado(producto.estado) }}
                            </span>
                        </td>

                        <td class="p-4">
                            <div class="flex items-center gap-2">

                                <button
                                    @click="abrirImagenes(producto)"
                                    title="Gestionar imágenes"
                                    aria-label="Gestionar imágenes"
                                    class="p-2 rounded-lg bg-pink-50 text-pink-600 hover:bg-pink-100"
                                >
                                    <Images :size="18" />
                                </button>

                                <button
                                    @click="abrirEditar(producto)"
                                    title="Editar producto"
                                    class="p-2 rounded-lg bg-purple-50
                                           text-purple-600
                                           hover:bg-purple-100"
                                >
                                    <Pencil :size="18" />
                                </button>

                                <button
                                    @click="confirmarEliminar(producto)"
                                    title="Eliminar producto"
                                    class="p-2 rounded-lg bg-red-50
                                           text-red-600 hover:bg-red-100"
                                >
                                    <Trash2 :size="18" />
                                </button>

                            </div>
                        </td>
                    </tr>

                    <tr v-if="productosFiltrados.length === 0">
                        <td colspan="7" class="text-center py-14 text-gray-500">
                            No se encontraron productos.
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="p-4 border-t border-gray-100
                        text-sm text-gray-500">
                Mostrando {{ productosFiltrados.length }}
                de {{ productos.length }} productos.
            </div>
        </div>

        <!-- MODAL REGISTRAR Y EDITAR -->
        <Teleport to="body">

            <div
                v-if="modalAbierto"
                class="fixed inset-0 z-50 bg-black/40
                       flex items-center justify-center p-4"
            >
                <div class="bg-white rounded-2xl w-full max-w-2xl
                            max-h-[90vh] overflow-y-auto shadow-xl">

                    <div class="flex justify-between items-start
                                p-6 border-b border-gray-100">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-800">
                                {{
                                    editando
                                        ? 'Editar producto'
                                        : 'Nuevo producto'
                                }}
                            </h2>

                            <p class="text-sm text-gray-500 mt-1">
                                Completa la información del producto.
                            </p>
                        </div>

                        <button
                            @click="cerrarModal"
                            class="text-gray-500 hover:text-gray-800"
                        >
                            <X />
                        </button>
                    </div>

                    <form
                        @submit.prevent="guardarProducto"
                        class="p-6 space-y-5"
                    >

                        <div
                            v-if="errorFormulario"
                            class="bg-red-50 text-red-600
                                   p-3 rounded-xl text-sm"
                        >
                            {{ errorFormulario }}
                        </div>

                        <!-- NOMBRE -->
                        <div>
                            <label class="block font-medium text-gray-700 mb-2">
                                Nombre *
                            </label>

                            <input
                                v-model="formulario.nombre"
                                type="text"
                                required
                                maxlength="255"
                                placeholder="Nombre del producto"
                                class="w-full border border-gray-200
                                       rounded-xl p-3 outline-none
                                       focus:border-pink-400"
                            />

                            <p
                                v-if="errores.nombre"
                                class="text-red-500 text-sm mt-1"
                            >
                                {{ errores.nombre[0] }}
                            </p>
                        </div>

                        <!-- CATEGORÍA -->
                        <div>
                            <label class="block font-medium text-gray-700 mb-2">
                                Categoría *
                            </label>

                            <select
                                v-model="formulario.categoria_id"
                                required
                                class="w-full border border-gray-200
                                       rounded-xl p-3"
                            >
                                <option value="">
                                    Selecciona una categoría
                                </option>

                                <option
                                    v-for="categoria in categorias"
                                    :key="categoria.id"
                                    :value="categoria.id"
                                >
                                    {{ categoria.nombre }}
                                    {{ !categoria.estado ? '(Inactiva)' : '' }}
                                </option>
                            </select>

                            <p
                                v-if="errores.categoria_id"
                                class="text-red-500 text-sm mt-1"
                            >
                                {{ errores.categoria_id[0] }}
                            </p>
                        </div>

                        <!-- DESCRIPCIÓN -->
                        <div>
                            <label class="block font-medium text-gray-700 mb-2">
                                Descripción
                            </label>

                            <textarea
                                v-model="formulario.descripcion"
                                rows="3"
                                placeholder="Descripción del producto..."
                                class="w-full border border-gray-200
                                       rounded-xl p-3 outline-none
                                       focus:border-pink-400"
                            ></textarea>
                        </div>

                        <!-- PRECIO Y CANTIDAD -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                            <div>
                                <label class="block font-medium text-gray-700 mb-2">
                                    Precio (L) *
                                </label>

                                <input
                                    v-model="formulario.precio"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    required
                                    placeholder="0.00"
                                    class="w-full border border-gray-200
                                           rounded-xl p-3"
                                />

                                <p
                                    v-if="errores.precio"
                                    class="text-red-500 text-sm mt-1"
                                >
                                    {{ errores.precio[0] }}
                                </p>
                            </div>

                            <div>
                                <label class="block font-medium text-gray-700 mb-2">
                                    Cantidad *
                                </label>

                                <input
                                    v-model="formulario.cantidad"
                                    type="number"
                                    min="0"
                                    step="1"
                                    required
                                    class="w-full border border-gray-200
                                           rounded-xl p-3"
                                />

                                <p
                                    v-if="errores.cantidad"
                                    class="text-red-500 text-sm mt-1"
                                >
                                    {{ errores.cantidad[0] }}
                                </p>
                            </div>
                        </div>

                        <!-- CONDICIÓN Y ESTADO -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                            <div>
                                <label class="block font-medium text-gray-700 mb-2">
                                    Condición *
                                </label>

                                <select
                                    v-model="formulario.condicion"
                                    class="w-full border border-gray-200
                                           rounded-xl p-3"
                                >
                                    <option value="nuevo">Nuevo</option>
                                    <option value="segunda_mano">
                                        Segunda mano
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-medium text-gray-700 mb-2">
                                    Estado
                                </label>

                                <select
                                    v-model="formulario.estado"
                                    class="w-full border border-gray-200
                                           rounded-xl p-3"
                                >
                                    <option value="disponible">Disponible</option>
                                    <option value="agotado">Agotado</option>
                                    <option value="inactivo">Inactivo</option>
                                </select>
                            </div>
                        </div>

                        <div
                            v-if="Number(formulario.cantidad) === 0"
                            class="bg-amber-50 text-amber-700
                                   p-3 rounded-xl text-sm"
                        >
                            Si la cantidad es cero, el sistema
                            marcará el producto como agotado.
                        </div>

                        <!-- BOTONES -->
                        <div class="flex justify-end gap-3 pt-4
                                    border-t border-gray-100">

                            <button
                                type="button"
                                @click="cerrarModal"
                                :disabled="guardando"
                                class="border border-gray-200
                                       rounded-xl px-5 py-3"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                :disabled="guardando"
                                class="bg-pink-600 hover:bg-pink-700
                                       text-white rounded-xl px-5 py-3
                                       flex items-center gap-2
                                       disabled:opacity-50"
                            >
                                <LoaderCircle
                                    v-if="guardando"
                                    :size="18"
                                    class="animate-spin"
                                />

                                {{
                                    guardando
                                        ? 'Guardando...'
                                        : 'Guardar producto'
                                }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL ELIMINAR -->
            <div
                v-if="modalEliminar"
                class="fixed inset-0 z-50 bg-black/40
                       flex items-center justify-center p-4"
            >
                <div class="bg-white rounded-2xl w-full
                            max-w-md p-6 shadow-xl">

                    <div class="bg-red-100 text-red-600
                                rounded-full w-12 h-12 flex
                                items-center justify-center mb-4">
                        <Trash2 />
                    </div>

                    <h2 class="text-xl font-bold text-gray-800">
                        Eliminar producto
                    </h2>

                    <p class="text-gray-500 mt-3">
                        ¿Estás segura de eliminar el producto
                        <strong>
                            {{ productoSeleccionado?.nombre }}
                        </strong>?
                        Esta acción no se puede deshacer.
                    </p>

                    <div
                        v-if="errorFormulario"
                        class="bg-red-50 text-red-600 p-3
                               rounded-xl mt-4 text-sm"
                    >
                        {{ errorFormulario }}
                    </div>

                    <div class="flex justify-end gap-3 mt-6">

                        <button
                            @click="modalEliminar = false"
                            :disabled="guardando"
                            class="border border-gray-200
                                   rounded-xl px-4 py-2"
                        >
                            Cancelar
                        </button>

                        <button
                            @click="borrarProducto"
                            :disabled="guardando"
                            class="bg-red-600 hover:bg-red-700
                                   text-white rounded-xl px-4 py-2
                                   disabled:opacity-50"
                        >
                            {{ guardando ? 'Eliminando...' : 'Eliminar' }}
                        </button>
                    </div>
                </div>
            </div>
            <!-- MODAL GESTIÓN DE IMÁGENES -->
            <div v-if="modalImagenes" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
                <section role="dialog" aria-modal="true" aria-labelledby="titulo-imagenes"
                    class="bg-white rounded-2xl w-full max-w-3xl max-h-[90vh] overflow-y-auto shadow-xl">
                    <header class="flex justify-between items-start p-6 border-b border-pink-100">
                        <div>
                            <h2 id="titulo-imagenes" class="text-2xl font-bold text-gray-800">Gestionar imágenes</h2>
                            <p class="text-gray-500 mt-1">{{ productoImagenes?.nombre }}</p>
                        </div>
                        <button @click="cerrarImagenes" :disabled="procesandoImagen || cargandoImagenes" aria-label="Cerrar" class="text-gray-500 disabled:opacity-50"><X /></button>
                    </header>
                    <div class="p-6 space-y-5">
                        <div v-if="errorImagen" role="alert" class="bg-red-50 text-red-700 p-3 rounded-xl">{{ errorImagen }}</div>
                        <div v-if="mensajeImagen" role="status" class="bg-green-50 text-green-700 p-3 rounded-xl">{{ mensajeImagen }}</div>
                        <form @submit.prevent="guardarImagen" class="border-2 border-dashed border-pink-200 rounded-xl p-4 space-y-3">
                            <label for="archivo-producto" class="block font-semibold text-gray-700">Seleccionar imagen</label>
                            <input id="archivo-producto" ref="entradaImagen" type="file" accept=".jpg,.jpeg,.png,.webp" @change="seleccionarArchivo"
                                :disabled="procesandoImagen || cargandoImagenes" class="w-full text-sm file:mr-3 file:border-0 file:rounded-lg file:bg-pink-100 file:text-pink-700 file:p-2" />
                            <p class="text-xs text-gray-500">JPG, JPEG, PNG o WEBP. Máximo 5 MB.</p>
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" v-model="esPrincipal" :disabled="procesandoImagen || cargandoImagenes" class="accent-pink-600" />
                                Establecer como imagen principal
                            </label>
                            <button type="submit" :disabled="!archivoImagen || procesandoImagen || cargandoImagenes"
                                class="flex items-center gap-2 bg-pink-600 text-white rounded-xl px-4 py-2 disabled:opacity-50">
                                <Upload :size="18" /> Subir imagen
                            </button>
                        </form>
                        <h3 class="font-semibold text-gray-800">Imágenes registradas</h3>
                        <div v-if="cargandoImagenes || procesandoImagen" class="flex gap-2 items-center text-pink-600"><LoaderCircle class="animate-spin" :size="18" /> Procesando...</div>
                        <p v-if="!cargandoImagenes && !imagenes.length" class="text-gray-500">No hay imágenes registradas.</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <article v-for="imagen in imagenes" :key="imagen.id" class="border border-pink-100 rounded-xl overflow-hidden">
                                <img :src="`/storage/${imagen.ruta_imagen}`" :alt="productoImagenes?.nombre || 'Imagen del producto'" class="w-full h-40 object-contain bg-pink-50" />
                                <div class="p-3 space-y-2">
                                    <p v-if="imagen.es_principal" class="flex gap-1 items-center text-green-700 text-sm"><Star :size="16" /> Imagen principal</p>
                                    <button v-else @click="hacerPrincipal(imagen)" :disabled="procesandoImagen || cargandoImagenes || !!imagenAEliminar" class="text-pink-600 text-sm font-medium disabled:opacity-50">Hacer principal</button>
                                    <button @click="imagenAEliminar = imagen" :disabled="procesandoImagen || cargandoImagenes || !!imagenAEliminar" class="flex items-center gap-2 text-red-600 text-sm disabled:opacity-50"><Trash2 :size="16" /> Eliminar</button>
                                </div>
                            </article>
                        </div>
                        <div v-if="imagenAEliminar" class="bg-red-50 rounded-xl p-4 space-y-3">
                            <p class="text-red-800">¿Deseas eliminar esta imagen? Esta acción no se puede deshacer.</p>
                            <div class="flex gap-3 justify-end">
                                <button @click="imagenAEliminar = null" :disabled="procesandoImagen" class="px-3 py-2 border rounded-lg">Cancelar</button>
                                <button @click="borrarImagen" :disabled="procesandoImagen" class="px-3 py-2 bg-red-600 text-white rounded-lg disabled:opacity-50">Confirmar eliminación</button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </Teleport>
    </div>
</template>
