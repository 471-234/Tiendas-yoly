
<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';

import {
    ArrowLeft,
    Plus,
    Pencil,
    Trash2,
    Search,
    Instagram,
    Facebook,
    MessageCircle,
    Link2,
    X,
    Share2,
    LoaderCircle
} from 'lucide-vue-next';

import {
    listarRedesSociales,
    crearRedSocial,
    actualizarRedSocial,
    eliminarRedSocial
} from '../Services/redesSociales.js';

// Variables principales
const redes = ref([]);
const busqueda = ref('');
const cargando = ref(false);
const guardando = ref(false);
const eliminando = ref(null);
const modalAbierto = ref(false);
const editando = ref(null);

const mensaje = ref('');
const error = ref('');
const errorFormulario = ref('');

const formulario = ref({
    nombre: '',
    enlace: '',
    estado: true,
    orden: 1
});

// Contadores
const totalRedes = computed(() => redes.value.length);

const redesActivas = computed(() =>
    redes.value.filter(red => red.estado).length
);

const redesInactivas = computed(() =>
    redes.value.filter(red => !red.estado).length
);

// Buscar redes sociales
const redesFiltradas = computed(() => {
    const texto = busqueda.value.toLowerCase().trim();

    return redes.value.filter(red =>
        red.nombre.toLowerCase().includes(texto) ||
        red.enlace.toLowerCase().includes(texto)
    );
});

// Seleccionar icono según la red social
function obtenerIcono(nombre) {
    switch (nombre.toLowerCase().trim()) {
        case 'whatsapp':
            return MessageCircle;

        case 'instagram':
            return Instagram;

        case 'facebook':
            return Facebook;

        default:
            return Link2;
    }
}

// Seleccionar color del icono
function obtenerColor(nombre) {
    switch (nombre.toLowerCase().trim()) {
        case 'whatsapp':
            return 'text-green-600 bg-green-50';

        case 'instagram':
            return 'text-pink-600 bg-pink-50';

        case 'facebook':
            return 'text-blue-600 bg-blue-50';

        default:
            return 'text-purple-600 bg-purple-50';
    }
}

// Validar enlaces seguros
function enlaceSeguro(enlace) {
    try {
        return new URL(enlace).protocol === 'https:';
    } catch {
        return false;
    }
}

// Obtener mensajes de error de Laravel
function obtenerError(e, alternativo) {
    const errores = e.response?.data?.errors;

    if (errores) {
        return Object.values(errores).flat().join(' ');
    }

    return e.response?.data?.message || alternativo;
}

// Cargar redes sociales
async function cargarRedes() {
    cargando.value = true;
    error.value = '';

    try {
        redes.value = await listarRedesSociales();
    } catch (e) {
        error.value = obtenerError(
            e,
            'No se pudieron cargar las redes sociales.'
        );
    } finally {
        cargando.value = false;
    }
}

// Abrir formulario para registrar
function abrirNuevo() {
    editando.value = null;
    errorFormulario.value = '';

    const ultimoOrden = Math.max(
        0,
        ...redes.value.map(red => Number(red.orden))
    );

    formulario.value = {
        nombre: '',
        enlace: '',
        estado: true,
        orden: Math.min(ultimoOrden + 1, 9999)
    };

    modalAbierto.value = true;
}

// Abrir formulario para editar
function abrirEditar(red) {
    editando.value = red.id;
    errorFormulario.value = '';

    formulario.value = {
        nombre: red.nombre,
        enlace: red.enlace,
        estado: Boolean(red.estado),
        orden: Number(red.orden)
    };

    modalAbierto.value = true;
}

// Cerrar formulario
function cerrarModal() {
    if (guardando.value) return;

    modalAbierto.value = false;
    errorFormulario.value = '';
}

// Guardar o actualizar red social
async function guardar() {
    if (guardando.value) return;

    errorFormulario.value = '';
    mensaje.value = '';

    const datos = {
        nombre: formulario.value.nombre.trim(),
        enlace: formulario.value.enlace.trim(),
        estado: formulario.value.estado,
        orden: Number(formulario.value.orden)
    };

    if (!datos.nombre || !datos.enlace) {
        errorFormulario.value =
            'Completá los campos obligatorios.';
        return;
    }

    if (!enlaceSeguro(datos.enlace)) {
        errorFormulario.value =
            'Ingresá un enlace válido que comience con https://';
        return;
    }

    if (
        !Number.isInteger(datos.orden) ||
        datos.orden < 0 ||
        datos.orden > 9999
    ) {
        errorFormulario.value =
            'El orden debe ser un número entero entre 0 y 9999.';
        return;
    }

    guardando.value = true;

    try {
        let respuesta;

        if (editando.value !== null) {
            respuesta = await actualizarRedSocial(
                editando.value,
                datos
            );
        } else {
            respuesta = await crearRedSocial(datos);
        }

        mensaje.value =
            respuesta.message || 'Cambios guardados correctamente.';

        modalAbierto.value = false;

        await cargarRedes();

    } catch (e) {
        errorFormulario.value = obtenerError(
            e,
            'No se pudo guardar la red social.'
        );
    } finally {
        guardando.value = false;
    }
}

// Eliminar red social
async function eliminar(red) {
    if (eliminando.value !== null) return;

    const confirmar = window.confirm(
        `¿Deseás eliminar ${red.nombre}?`
    );

    if (!confirmar) return;

    eliminando.value = red.id;
    error.value = '';
    mensaje.value = '';

    try {
        const respuesta = await eliminarRedSocial(red.id);

        mensaje.value =
            respuesta.message || 'Red social eliminada correctamente.';

        await cargarRedes();

    } catch (e) {
        error.value = obtenerError(
            e,
            'No se pudo eliminar la red social.'
        );
    } finally {
        eliminando.value = null;
    }
}

onMounted(cargarRedes);
</script>

<template>
    <div class="min-h-screen bg-pink-50 p-4 md:p-8">

        <div class="max-w-6xl mx-auto">

            <!-- Volver al panel -->
            <RouterLink
                to="/inicio"
                class="inline-flex items-center gap-2
                       text-pink-600 hover:text-pink-800 mb-6"
            >
                <ArrowLeft :size="20" />
                Volver al inicio
            </RouterLink>

            <!-- Encabezado -->
            <div class="flex flex-col sm:flex-row
                        sm:items-center justify-between gap-4 mb-6">

                <div>
                    <h1 class="text-3xl font-bold text-gray-800
                               flex items-center gap-3">
                        <Share2 class="text-pink-600" />
                        Redes sociales
                    </h1>

                    <p class="text-gray-500 mt-2">
                        Administrá los medios de contacto de tu tienda.
                    </p>
                </div>

                <button
                    @click="abrirNuevo"
                    class="flex items-center justify-center gap-2
                           bg-pink-600 hover:bg-pink-700
                           text-white px-5 py-3 rounded-xl"
                >
                    <Plus :size="20" />
                    Nueva red social
                </button>
            </div>

            <!-- Contadores -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">

                <div class="bg-white rounded-xl p-5 shadow-sm">
                    <p class="text-gray-500">Total de redes</p>
                    <p class="text-3xl font-bold text-pink-600 mt-2">
                        {{ totalRedes }}
                    </p>
                </div>

                <div class="bg-white rounded-xl p-5 shadow-sm">
                    <p class="text-gray-500">Redes activas</p>
                    <p class="text-3xl font-bold text-green-600 mt-2">
                        {{ redesActivas }}
                    </p>
                </div>

                <div class="bg-white rounded-xl p-5 shadow-sm">
                    <p class="text-gray-500">Redes inactivas</p>
                    <p class="text-3xl font-bold text-gray-500 mt-2">
                        {{ redesInactivas }}
                    </p>
                </div>

            </div>

            <!-- Mensajes -->
            <div
                v-if="mensaje"
                role="status"
                class="bg-green-100 text-green-700
                       p-4 rounded-xl mb-4"
            >
                {{ mensaje }}
            </div>

            <div
                v-if="error"
                role="alert"
                class="bg-red-100 text-red-700
                       p-4 rounded-xl mb-4"
            >
                {{ error }}
            </div>

            <!-- Buscador -->
            <div class="relative mb-6">
                <Search
                    :size="20"
                    class="absolute left-4 top-3.5 text-gray-400"
                />

                <input
                    v-model="busqueda"
                    type="text"
                    aria-label="Buscar redes sociales"
                    placeholder="Buscar red social..."
                    class="w-full bg-white border border-gray-200
                           rounded-xl pl-12 pr-4 py-3
                           focus:outline-none focus:border-pink-500"
                />
            </div>

            <!-- Cargando -->
            <div
                v-if="cargando"
                class="flex justify-center items-center
                       gap-2 py-12 text-pink-600"
            >
                <LoaderCircle class="animate-spin" />
                Cargando redes sociales...
            </div>

            <!-- Sin registros -->
            <div
                v-else-if="redesFiltradas.length === 0 && !error"
                class="bg-white rounded-xl text-center p-10"
            >
                <Share2
                    :size="40"
                    class="mx-auto text-gray-300 mb-4"
                />

                <p class="text-gray-500">
                    No se encontraron redes sociales.
                </p>
            </div>

            <!-- Listado -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div
                    v-for="red in redesFiltradas"
                    :key="red.id"
                    class="bg-white rounded-xl p-5 shadow-sm
                           border border-pink-100"
                >
                    <div class="flex items-center gap-4">

                        <div
                            :class="obtenerColor(red.nombre)"
                            class="p-3 rounded-xl shrink-0"
                        >
                            <component
                                :is="obtenerIcono(red.nombre)"
                                :size="26"
                            />
                        </div>

                        <div class="flex-1 min-w-0">

                            <h3 class="font-bold text-gray-800 break-words">
                                {{ red.nombre }}
                            </h3>

                            <a
                                v-if="enlaceSeguro(red.enlace)"
                                :href="red.enlace"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-sm text-pink-600
                                       hover:underline block truncate"
                            >
                                {{ red.enlace }}
                            </a>

                            <p v-else class="text-sm text-gray-500">
                                Enlace no válido
                            </p>

                        </div>

                        <span
                            :class="red.estado
                                ? 'bg-green-100 text-green-700'
                                : 'bg-gray-100 text-gray-600'"
                            class="text-xs px-3 py-1 rounded-full"
                        >
                            {{ red.estado ? 'Activa' : 'Inactiva' }}
                        </span>

                    </div>

                    <div class="border-t border-gray-100 mt-4 pt-4
                                flex items-center justify-between">

                        <span class="text-sm text-gray-500">
                            Orden: {{ red.orden }}
                        </span>

                        <div class="flex gap-2">

                            <button
                                @click="abrirEditar(red)"
                                class="p-2 rounded-lg text-pink-600
                                       hover:bg-pink-100"
                                title="Editar"
                                aria-label="Editar red social"
                            >
                                <Pencil :size="19" />
                            </button>

                            <button
                                @click="eliminar(red)"
                                :disabled="eliminando !== null"
                                class="p-2 rounded-lg text-red-600
                                       hover:bg-red-100 disabled:opacity-50"
                                title="Eliminar"
                                aria-label="Eliminar red social"
                            >
                                <LoaderCircle
                                    v-if="eliminando === red.id"
                                    :size="19"
                                    class="animate-spin"
                                />

                                <Trash2 v-else :size="19" />
                            </button>

                        </div>

                    </div>
                </div>

            </div>

        </div>

        <!-- Modal -->
        <Teleport to="body">

            <div
                v-if="modalAbierto"
                class="fixed inset-0 z-50 bg-black/40
                       flex items-center justify-center p-4"
                @click.self="cerrarModal"
            >

                <div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="titulo-red"
                    class="bg-white rounded-2xl w-full max-w-lg
                           p-6 shadow-xl max-h-[90vh] overflow-y-auto"
                >

                    <div class="flex justify-between items-center mb-5">

                        <h2
                            id="titulo-red"
                            class="text-xl font-bold text-gray-800"
                        >
                            {{ editando !== null
                                ? 'Editar red social'
                                : 'Nueva red social' }}
                        </h2>

                        <button
                            @click="cerrarModal"
                            :disabled="guardando"
                            aria-label="Cerrar"
                            class="text-gray-400 hover:text-gray-700"
                        >
                            <X :size="24" />
                        </button>

                    </div>

                    <div
                        v-if="errorFormulario"
                        role="alert"
                        class="bg-red-100 text-red-700
                               rounded-lg p-3 mb-4 text-sm"
                    >
                        {{ errorFormulario }}
                    </div>

                    <form @submit.prevent="guardar" class="space-y-4">

                        <!-- Nombre -->
                        <div>
                            <label
                                for="nombre-red"
                                class="block text-sm font-medium
                                       text-gray-700 mb-1"
                            >
                                Nombre de la red social *
                            </label>

                            <input
                                id="nombre-red"
                                v-model="formulario.nombre"
                                type="text"
                                maxlength="100"
                                required
                                placeholder="Ej. WhatsApp, Instagram, TikTok"
                                class="w-full border border-gray-300
                                       rounded-lg px-4 py-3
                                       focus:outline-none focus:border-pink-500"
                            />
                        </div>

                        <!-- Enlace -->
                        <div>
                            <label
                                for="enlace-red"
                                class="block text-sm font-medium
                                       text-gray-700 mb-1"
                            >
                                Enlace de contacto *
                            </label>

                            <input
                                id="enlace-red"
                                v-model="formulario.enlace"
                                type="url"
                                maxlength="500"
                                required
                                placeholder="https://..."
                                class="w-full border border-gray-300
                                       rounded-lg px-4 py-3
                                       focus:outline-none focus:border-pink-500"
                            />

                            <p class="text-xs text-gray-500 mt-2">
                                Ejemplo: https://www.instagram.com/usuario/
                            </p>

                            <p class="text-xs text-gray-500 mt-1">
                                WhatsApp: https://wa.me/504 seguido
                                del número de teléfono.
                            </p>
                        </div>

                        <!-- Orden -->
                        <div>
                            <label
                                for="orden-red"
                                class="block text-sm font-medium
                                       text-gray-700 mb-1"
                            >
                                Orden de visualización
                            </label>

                            <input
                                id="orden-red"
                                v-model.number="formulario.orden"
                                type="number"
                                min="0"
                                max="9999"
                                step="1"
                                required
                                class="w-full border border-gray-300
                                       rounded-lg px-4 py-3"
                            />

                            <p class="text-xs text-gray-500 mt-1">
                                Los números menores aparecen primero.
                            </p>
                        </div>

                        <!-- Estado -->
                        <div class="bg-pink-50 p-4 rounded-lg">

                            <label class="flex items-center gap-3">

                                <input
                                    v-model="formulario.estado"
                                    type="checkbox"
                                    class="w-5 h-5 accent-pink-600"
                                />

                                <span class="text-sm font-medium text-gray-700">
                                    Mostrar esta red social en la tienda
                                </span>

                            </label>

                            <p class="text-xs text-gray-500 mt-2">
                                Si la desactivás, dejará de aparecer
                                públicamente sin eliminar el registro.
                            </p>

                        </div>

                        <!-- Botones -->
                        <div class="flex justify-end gap-3 pt-3">

                            <button
                                type="button"
                                @click="cerrarModal"
                                :disabled="guardando"
                                class="px-4 py-2 rounded-lg
                                       bg-gray-100 text-gray-700
                                       disabled:opacity-50"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                :disabled="guardando"
                                class="flex items-center gap-2
                                       px-5 py-2 rounded-lg
                                       bg-pink-600 text-white
                                       hover:bg-pink-700
                                       disabled:opacity-50"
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

        </Teleport>

    </div>
</template>
