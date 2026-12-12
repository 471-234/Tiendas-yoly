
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
            datos.cantidad_original = Number(productoSeleccionado.value.cantidad);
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
    <div class="yoly-page min-h-screen bg-[#FFF8FC] p-4 sm:p-6 lg:p-10">

        <!-- ENCABEZADO -->
        <RouterLink
            to="/inicio"
            class="volver-panel inline-flex items-center gap-2 text-pink-600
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
        <div class="yoly-stats grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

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

                        <td data-label="Categoría" class="p-4 text-gray-600">
                            {{ producto.categoria?.nombre || 'Sin categoría' }}
                        </td>

                        <td data-label="Precio" class="p-4 font-semibold text-pink-600">
                            {{ formatoPrecio(producto.precio) }}
                        </td>

                        <td data-label="Cantidad" class="p-4">
                            {{ producto.cantidad }}
                            <span v-if="producto.estado === 'disponible' && producto.cantidad > 0 && producto.cantidad <= 3"
                                class="block text-xs text-amber-800 font-medium">Pocas existencias</span>
                        </td>

                        <td data-label="Condición" class="p-4 text-gray-600">
                            {{
                                producto.condicion === 'nuevo'
                                    ? 'Nuevo'
                                    : 'Segunda mano'
                            }}
                        </td>

                        <td data-label="Estado" class="p-4">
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
                class="yoly-layer fixed inset-0 z-50 bg-black/40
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
                class="yoly-layer fixed inset-0 z-50 bg-black/40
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
            <div v-if="modalImagenes" class="yoly-layer fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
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

<style scoped>

.yoly-page {width:100%;max-width:96rem;margin:auto;min-height:100vh;padding:clamp(1rem,3vw,2.6rem);background:#fff6fa;color:#502338}
.yoly-page :is(h1,h2),.yoly-layer :is(h2,h3){font-family:Georgia,serif;color:#542038;line-height:1.15;font-weight:700}
.yoly-page h1,.yoly-page h2.text-2xl {font-size:clamp(1.9rem,4vw,2.9rem)}
.yoly-page h2,.yoly-layer :is(h2,h3.text-xl){font-size:clamp(1.3rem,2.5vw,1.7rem)}
:is(.yoly-page,.yoly-layer) .text-gray-500{color:#76596a}
.yoly-page .bg-white.rounded-2xl{border:1px solid #edd4df;border-radius:1.2rem;box-shadow:0 4px 14px #72163d08;min-width:0}
.yoly-page :is(a,button):is(.text-pink-600,.text-pink-700){color:#941047;font-weight:600}
:is(.yoly-page,.yoly-layer) button:is(.bg-pink-500,.bg-pink-600){background:#99134d;color:white;font-weight:650;border-radius:.85rem}
:is(.yoly-page,.yoly-layer) button:is(.bg-pink-500,.bg-pink-600):enabled:hover{background:#79103f}
:is(.yoly-page,.yoly-layer) :focus-visible{outline:2px solid #ac2161;outline-offset:2px}

.yoly-page .yoly-stats>.bg-white{background:#fbe2ed;padding:1.15rem;color:#84214a}
.yoly-page .yoly-stats>:nth-child(2){background:#def5eb;color:#116345;border-color:#c5e6da}
.yoly-page .yoly-stats>:nth-child(3){background:#efe8fd;color:#65369d;border-color:#e0d4f6}
.yoly-page .yoly-stats>.border-red-100{background:#ffe6e5;color:#ac2739;border-color:#f7cece}
.yoly-page .yoly-stats>:nth-child(4){background:#efe8fd;color:#634488}
.yoly-stats :is(p,svg){color:inherit}
@media(max-width:639px){
.yoly-page .yoly-stats{gap:.65rem}
.yoly-page .yoly-stats>.bg-white{padding:.9rem}
.yoly-stats:not(.grid-cols-2)>div{display:flex;align-items:center;gap:.7rem}
.yoly-stats:not(.grid-cols-2)>div>*{margin:0}
.yoly-stats:not(.grid-cols-2)>div>.text-3xl{order:3;margin-left:auto;font-size:1.5rem}
}

.yoly-page .bg-white.p-4{background:#fcebf3}
:is(.yoly-page,.yoly-layer) :is(input:not([type=checkbox]):not([type=file]),textarea,select){background:white;border:1px solid #dfbfce;color:#512136;border-radius:.85rem;min-width:0;max-width:100%}
.yoly-page .overflow-x-auto{max-width:100%;overscroll-behavior-x:contain}
.yoly-page table{width:100%;min-width:44rem;color:#492639}
.yoly-page thead tr,.yoly-page thead th{background:#f1e9fc;color:#582444}
.yoly-page tbody tr:nth-child(even){background:#fff8fb}
.yoly-page tbody tr:hover{background:#fcebf3}
.yoly-page td:last-child button{min-width:2.5rem;min-height:2.5rem;display:inline-grid;place-items:center;border-radius:.8rem}
.yoly-layer{background:#34132b69;backdrop-filter:blur(3px)}
.yoly-layer>.bg-white{background:#fff7fb;color:#502338;border:1px solid #efd4e1;border-radius:1.3rem;max-height:90dvh;overflow-y:auto;overscroll-behavior:contain;scrollbar-color:#dca6bf transparent;overflow-wrap:anywhere}
.yoly-layer>.bg-white>.border-b:first-child{position:sticky;top:0;z-index:2;background:#fbe7f1;border-color:#eac8da}
.yoly-layer label{color:#552238}
.yoly-layer input[type=checkbox]{accent-color:#99134d}
@media(max-width:639px){
.yoly-layer{padding:.65rem}
.yoly-layer :is(.p-6,.p-5){padding:1rem}
.yoly-layer .justify-end.gap-3{flex-wrap:wrap}
.yoly-page :is(th,td){padding:.8rem}
}

.yoly-layer .border-dashed{background:#f3ecff;border-color:#d8b5db}
.yoly-layer input[type=file]{max-width:100%;color:#642346}
.yoly-layer input::file-selector-button{background:#fbdcea;color:#881342;border-radius:.75rem;padding:.7rem;cursor:pointer;font-weight:600}
.yoly-layer article{background:white}

.yoly-page a.volver-panel.text-pink-600{min-height:44px;text-decoration:none;transition:color .15s ease}
.yoly-page a.volver-panel.text-pink-600:hover{color:#c31964;text-decoration:none}
.yoly-page a.volver-panel.text-pink-600:active{color:#641034}
@media(max-width:1023px){
.yoly-page table,.yoly-page tbody{display:block;min-width:0;width:100%;white-space:normal}
.yoly-page thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
.yoly-page tbody{background:#fcebf3;padding:.65rem}
.yoly-page table tbody tr{display:grid;grid-template-columns:minmax(0,1fr);gap:.65rem;background:white;padding:1rem;border-radius:1rem;border:1px solid #ebcedc}
.yoly-page tbody tr+tr{margin-top:.8rem}
.yoly-page tbody td{padding:0;overflow-wrap:anywhere;min-width:0}
.yoly-page td:first-child:not([colspan]){font-size:1.1rem;font-weight:700;color:#542038;border-bottom:1px solid #f6e2eb;padding-bottom:.75rem}
.yoly-page td:first-child .w-14{flex-shrink:0}
.yoly-page td:first-child span.font-medium{font-weight:700;color:#542038}
.yoly-page td[data-label]::before{content:attr(data-label);display:inline-block;font-weight:500;color:#78596a;margin-right:.65rem;font-size:.855rem}
.yoly-page td:last-child:not([colspan])>div{justify-content:flex-end;border-top:1px solid #f6e2eb;padding-top:.65rem;flex-wrap:wrap}
.yoly-page tbody td:last-child button{min-width:44px;min-height:44px}
}
</style>
