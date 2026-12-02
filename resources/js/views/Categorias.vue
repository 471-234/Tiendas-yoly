
<script setup>
import { ref, computed, onMounted } from 'vue';
import {
    Tags, Plus, Search, Pencil, Trash2,
    X, LoaderCircle, CheckCircle2, AlertCircle
} from 'lucide-vue-next';

import {
    listarCategorias,
    crearCategoria,
    actualizarCategoria,
    eliminarCategoria
} from '../Services/categorias.js';

const categorias = ref([]);
const busqueda = ref('');
const filtroEstado = ref('todos');
const cargando = ref(true);
const guardando = ref(false);
const error = ref('');
const mensaje = ref('');
const errorFormulario = ref('');
const errores = ref({});

const modalAbierto = ref(false);
const modalEliminar = ref(false);
const editando = ref(false);
const categoriaSeleccionada = ref(null);

const formulario = ref({
    nombre: '',
    descripcion: '',
    estado: true
});

// Cargar categorías desde Laravel
const cargarCategorias = async () => {
    cargando.value = true;
    error.value = '';

    try {
        categorias.value = await listarCategorias();
    } catch (err) {
        error.value = 'No se pudieron cargar las categorías.';
    } finally {
        cargando.value = false;
    }
};

// Buscar y filtrar categorías
const categoriasFiltradas = computed(() => {
    const texto = busqueda.value.toLowerCase().trim();

    return categorias.value.filter(categoria => {
        const coincideBusqueda =
            categoria.nombre.toLowerCase().includes(texto) ||
            (categoria.descripcion || '').toLowerCase().includes(texto);

        const coincideEstado =
            filtroEstado.value === 'todos' ||
            (filtroEstado.value === 'activas' && categoria.estado) ||
            (filtroEstado.value === 'inactivas' && !categoria.estado);

        return coincideBusqueda && coincideEstado;
    });
});

// Contadores
const totalActivas = computed(() =>
    categorias.value.filter(c => c.estado).length
);

const totalInactivas = computed(() =>
    categorias.value.filter(c => !c.estado).length
);

// Abrir formulario de registro
const abrirNuevo = () => {
    editando.value = false;
    categoriaSeleccionada.value = null;
    errores.value = {};
    errorFormulario.value = '';
    mensaje.value = '';

    formulario.value = {
        nombre: '',
        descripcion: '',
        estado: true
    };

    modalAbierto.value = true;
};

// Abrir formulario de edición
const abrirEditar = (categoria) => {
    editando.value = true;
    categoriaSeleccionada.value = categoria;
    errores.value = {};
    errorFormulario.value = '';
    mensaje.value = '';

    formulario.value = {
        nombre: categoria.nombre,
        descripcion: categoria.descripcion || '',
        estado: Boolean(categoria.estado)
    };

    modalAbierto.value = true;
};

// Cerrar formulario
const cerrarModal = () => {
    if (guardando.value) return;

    modalAbierto.value = false;
    errores.value = {};
    errorFormulario.value = '';
};

// Guardar categoría
const guardarCategoria = async () => {
    if (guardando.value) return;

    errores.value = {};
    errorFormulario.value = '';
    mensaje.value = '';

    if (!formulario.value.nombre.trim()) {
        errores.value.nombre = ['El nombre es obligatorio.'];
        return;
    }

    guardando.value = true;

    try {
        const datos = {
            nombre: formulario.value.nombre.trim(),
            descripcion: formulario.value.descripcion.trim() || null,
            estado: formulario.value.estado
        };

        let respuesta;

        if (editando.value) {
            respuesta = await actualizarCategoria(
                categoriaSeleccionada.value.id,
                datos
            );
        } else {
            respuesta = await crearCategoria(datos);
        }

        mensaje.value = respuesta.mensaje ||
            'Categoría guardada correctamente.';

        modalAbierto.value = false;

        await cargarCategorias();

    } catch (err) {
        if (err.response?.status === 422) {
            errores.value = err.response.data.errors || {};
        }

        errorFormulario.value =
            err.response?.data?.mensaje ||
            err.response?.data?.message ||
            'No se pudo guardar la categoría.';

    } finally {
        guardando.value = false;
    }
};

// Confirmar eliminación
const confirmarEliminar = (categoria) => {
    categoriaSeleccionada.value = categoria;
    errorFormulario.value = '';
    mensaje.value = '';
    modalEliminar.value = true;
};

// Eliminar categoría
const borrarCategoria = async () => {
    if (guardando.value) return;

    guardando.value = true;
    errorFormulario.value = '';

    try {
        const respuesta = await eliminarCategoria(
            categoriaSeleccionada.value.id
        );

        mensaje.value = respuesta.mensaje ||
            'Categoría eliminada correctamente.';

        modalEliminar.value = false;

        await cargarCategorias();

    } catch (err) {
        errorFormulario.value =
            err.response?.data?.mensaje ||
            err.response?.data?.message ||
            'No se pudo eliminar la categoría.';

    } finally {
        guardando.value = false;
    }
};

onMounted(cargarCategorias);
</script>

<template>
    <section class="space-y-6">

        <!-- Encabezado -->
        <div class="flex flex-col sm:flex-row sm:items-center
                    sm:justify-between gap-4">

            <div>
                <h2 class="text-2xl sm:text-3xl font-bold text-gray-800">
                    Categorías
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Organiza y administra las categorías de tus productos.
                </p>
            </div>

            <button
                @click="abrirNuevo"
                class="flex items-center justify-center gap-2
                       bg-pink-500 hover:bg-pink-600 text-white
                       px-5 py-3 rounded-xl font-medium transition"
            >
                <Plus :size="20" />
                Nueva categoría
            </button>
        </div>

        <!-- Tarjetas de resumen -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

            <article class="bg-white p-5 rounded-2xl border border-pink-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="bg-pink-100 p-3 rounded-xl">
                        <Tags :size="23" class="text-pink-600" />
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Total categorías</p>
                        <p class="text-2xl font-bold text-gray-800">
                            {{ categorias.length }}
                        </p>
                    </div>
                </div>
            </article>

            <article class="bg-white p-5 rounded-2xl border border-green-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="bg-green-100 p-3 rounded-xl">
                        <CheckCircle2 :size="23" class="text-green-600" />
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Activas</p>
                        <p class="text-2xl font-bold text-gray-800">
                            {{ totalActivas }}
                        </p>
                    </div>
                </div>
            </article>

            <article class="bg-white p-5 rounded-2xl border border-purple-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="bg-purple-100 p-3 rounded-xl">
                        <AlertCircle :size="23" class="text-purple-600" />
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Inactivas</p>
                        <p class="text-2xl font-bold text-gray-800">
                            {{ totalInactivas }}
                        </p>
                    </div>
                </div>
            </article>
        </div>

        <!-- Mensaje de éxito -->
        <div v-if="mensaje"
            role="status"
            class="flex items-center justify-between gap-3
                   bg-green-50 border border-green-200
                   text-green-700 p-4 rounded-xl">

            <div class="flex items-center gap-2">
                <CheckCircle2 :size="20" />
                {{ mensaje }}
            </div>

            <button @click="mensaje = ''" aria-label="Cerrar mensaje">
                <X :size="18" />
            </button>
        </div>

        <!-- Buscador y filtro -->
        <div class="bg-white rounded-2xl p-4 border border-pink-100
                    flex flex-col sm:flex-row gap-3">

            <div class="flex items-center gap-2 border border-gray-200
                        rounded-xl px-3 flex-1">

                <Search :size="20" class="text-pink-400" />

                <input
                    v-model="busqueda"
                    type="search"
                    placeholder="Buscar categoría..."
                    class="w-full py-3 outline-none text-sm"
                />
            </div>

            <select
                v-model="filtroEstado"
                aria-label="Filtrar por estado"
                class="border border-gray-200 rounded-xl
                       px-4 py-3 text-sm text-gray-600 outline-none"
            >
                <option value="todos">Todos los estados</option>
                <option value="activas">Activas</option>
                <option value="inactivas">Inactivas</option>
            </select>
        </div>

        <!-- Cargando -->
        <div v-if="cargando"
            class="bg-white rounded-2xl p-12 text-center text-gray-500">

            <LoaderCircle :size="30"
                class="animate-spin mx-auto text-pink-500 mb-3" />

            Cargando categorías...
        </div>

        <!-- Error de consulta -->
        <div v-else-if="error"
            class="bg-red-50 p-6 rounded-xl text-center text-red-600">

            <p>{{ error }}</p>

            <button
                @click="cargarCategorias"
                class="mt-3 px-4 py-2 bg-pink-500 text-white rounded-lg"
            >
                Intentar nuevamente
            </button>
        </div>

        <!-- Tabla de categorías -->
        <div v-else
            class="bg-white rounded-2xl border border-pink-100
                   shadow-sm overflow-hidden">

            <div class="overflow-x-auto">

                <table class="w-full text-sm text-left">

                    <thead class="bg-pink-50 text-gray-600">
                        <tr>
                            <th class="px-5 py-4">ID</th>
                            <th class="px-5 py-4">Nombre</th>
                            <th class="px-5 py-4">Descripción</th>
                            <th class="px-5 py-4">Productos</th>
                            <th class="px-5 py-4">Estado</th>
                            <th class="px-5 py-4 text-center">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="categoria in categoriasFiltradas"
                            :key="categoria.id"
                            class="border-b border-gray-100 hover:bg-pink-50/40"
                        >
                            <td class="px-5 py-4 text-gray-500">
                                {{ categoria.id }}
                            </td>

                            <td class="px-5 py-4 font-semibold text-gray-800">
                                {{ categoria.nombre }}
                            </td>

                            <td class="px-5 py-4 text-gray-500">
                                {{ categoria.descripcion || 'Sin descripción' }}
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                {{ categoria.productos?.length || 0 }}
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="px-3 py-1 rounded-full text-xs font-medium"
                                    :class="categoria.estado
                                        ? 'bg-green-100 text-green-700'
                                        : 'bg-gray-100 text-gray-600'"
                                >
                                    {{ categoria.estado ? 'Activa' : 'Inactiva' }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    <button
                                        @click="abrirEditar(categoria)"
                                        class="p-2 bg-purple-50 text-purple-600
                                               hover:bg-purple-100 rounded-lg"
                                        title="Editar categoría"
                                        aria-label="Editar categoría"
                                    >
                                        <Pencil :size="18" />
                                    </button>

                                    <button
                                        @click="confirmarEliminar(categoria)"
                                        class="p-2 bg-red-50 text-red-500
                                               hover:bg-red-100 rounded-lg"
                                        title="Eliminar categoría"
                                        aria-label="Eliminar categoría"
                                    >
                                        <Trash2 :size="18" />
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="categoriasFiltradas.length === 0">
                            <td colspan="6" class="text-center py-12 text-gray-400">
                                <Tags :size="35" class="mx-auto mb-3 text-pink-300" />
                                No se encontraron categorías.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="p-4 text-xs text-gray-500">
                Mostrando {{ categoriasFiltradas.length }}
                de {{ categorias.length }} categorías.
            </div>
        </div>

        <!-- Modal de registro y edición -->
        <Teleport to="body">

            <div
                v-if="modalAbierto"
                @click.self="cerrarModal"
                class="fixed inset-0 z-[60] bg-black/40
                       flex items-center justify-center p-4"
            >
                <div role="dialog" aria-modal="true"
                    aria-label="Formulario de categoría"
                    class="bg-white rounded-2xl shadow-xl
                           w-full max-w-lg max-h-[90vh] overflow-y-auto">

                    <div class="flex items-center justify-between
                                p-5 border-b border-pink-100">

                        <div>
                            <h3 class="text-xl font-bold text-gray-800">
                                {{ editando ? 'Editar categoría' : 'Nueva categoría' }}
                            </h3>

                            <p class="text-xs text-gray-500 mt-1">
                                Completa la información de la categoría.
                            </p>
                        </div>

                        <button
                            @click="cerrarModal"
                            :disabled="guardando"
                            aria-label="Cerrar formulario"
                            class="p-2 rounded-lg hover:bg-pink-50"
                        >
                            <X :size="23" class="text-gray-500" />
                        </button>
                    </div>

                    <form @submit.prevent="guardarCategoria"
                        class="p-6 space-y-5">

                        <div v-if="errorFormulario"
                            role="alert"
                            class="bg-red-50 text-red-600 text-sm p-3 rounded-lg">
                            {{ errorFormulario }}
                        </div>

                        <!-- Nombre -->
                        <div>
                            <label for="nombre-categoria"
                                class="block text-sm font-medium text-gray-700 mb-2">
                                Nombre *
                            </label>

                            <input
                                id="nombre-categoria"
                                v-model="formulario.nombre"
                                type="text"
                                required
                                maxlength="255"
                                placeholder="Ej. Ropa para dama"
                                class="w-full border border-gray-200 rounded-xl
                                       px-4 py-3 outline-none focus:border-pink-400"
                            />

                            <p v-if="errores.nombre"
                                class="text-xs text-red-500 mt-1">
                                {{ errores.nombre[0] }}
                            </p>
                        </div>

                        <!-- Descripción -->
                        <div>
                            <label for="descripcion-categoria"
                                class="block text-sm font-medium text-gray-700 mb-2">
                                Descripción
                            </label>

                            <textarea
                                id="descripcion-categoria"
                                v-model="formulario.descripcion"
                                rows="4"
                                placeholder="Descripción de la categoría..."
                                class="w-full border border-gray-200 rounded-xl
                                       px-4 py-3 outline-none focus:border-pink-400"
                            ></textarea>

                            <p v-if="errores.descripcion"
                                class="text-xs text-red-500 mt-1">
                                {{ errores.descripcion[0] }}
                            </p>
                        </div>

                        <!-- Estado -->
                        <div class="bg-pink-50 p-4 rounded-xl">

                            <label class="flex items-center gap-3 cursor-pointer">

                                <input
                                    v-model="formulario.estado"
                                    type="checkbox"
                                    class="w-5 h-5 accent-pink-500"
                                />

                                <div>
                                    <p class="font-medium text-gray-700 text-sm">
                                        Categoría activa
                                    </p>

                                    <p class="text-xs text-gray-500">
                                        Permite mostrarla en el catálogo público.
                                    </p>
                                </div>
                            </label>

                            <p v-if="errores.estado"
                                class="text-xs text-red-500 mt-1">
                                {{ errores.estado[0] }}
                            </p>
                        </div>

                        <!-- Botones -->
                        <div class="flex justify-end gap-3 pt-3">

                            <button
                                type="button"
                                @click="cerrarModal"
                                :disabled="guardando"
                                class="px-5 py-3 rounded-xl border
                                       border-gray-200 text-gray-600"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                :disabled="guardando"
                                class="flex items-center gap-2 px-5 py-3
                                       rounded-xl bg-pink-500 hover:bg-pink-600
                                       text-white font-medium disabled:opacity-50"
                            >
                                <LoaderCircle
                                    v-if="guardando"
                                    :size="18"
                                    class="animate-spin"
                                />

                                {{ guardando ? 'Guardando...' : 'Guardar' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal de eliminación -->
            <div v-if="modalEliminar"
                class="fixed inset-0 z-[60] bg-black/40
                       flex items-center justify-center p-4">

                <div role="dialog" aria-modal="true"
                    aria-label="Confirmar eliminación"
                    class="bg-white w-full max-w-md rounded-2xl p-6 shadow-xl">

                    <div class="bg-red-100 w-14 h-14 rounded-full
                                flex items-center justify-center mx-auto mb-4">

                        <Trash2 :size="26" class="text-red-500" />
                    </div>

                    <h3 class="text-xl font-bold text-gray-800 text-center">
                        ¿Eliminar categoría?
                    </h3>

                    <p class="text-sm text-gray-500 text-center mt-3">
                        Estás a punto de eliminar la categoría
                        <strong>{{ categoriaSeleccionada?.nombre }}</strong>.
                        Esta acción no se puede deshacer.
                    </p>

                    <div v-if="errorFormulario"
                        role="alert"
                        class="bg-red-50 text-red-600 text-sm p-3 rounded-lg mt-4">
                        {{ errorFormulario }}
                    </div>

                    <div class="flex gap-3 mt-6">

                        <button
                            @click="modalEliminar = false"
                            :disabled="guardando"
                            class="flex-1 border border-gray-200
                                   rounded-xl py-3 text-gray-600"
                        >
                            Cancelar
                        </button>

                        <button
                            @click="borrarCategoria"
                            :disabled="guardando"
                            class="flex-1 bg-red-500 hover:bg-red-600
                                   text-white rounded-xl py-3 disabled:opacity-50"
                        >
                            {{ guardando ? 'Eliminando...' : 'Eliminar' }}
                        </button>
                    </div>
                </div>
            </div>

        </Teleport>
    </section>
</template>
