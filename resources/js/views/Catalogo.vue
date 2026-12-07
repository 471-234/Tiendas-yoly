<script setup>
import CarritoCompras from '../components/CarritoCompras.vue';
import PedidoPersonalizado from '../components/PedidoPersonalizado.vue';
import { ref, computed, onMounted, nextTick, onBeforeUnmount } from 'vue';
import axios from 'axios';
import { obtenerRedesPublicas } from '../Services/redesSociales.js';
import { usuario, token, cerrarSesion, obtenerUsuario, limpiarSesion } from '../Services/auth.js';
import {
    Store, Search, ShoppingBag, Menu, X,
    UserRound, ChevronRight, LogIn, LogOut,
    UserRoundPlus, LayoutDashboard, PackageSearch,
    Instagram, Facebook, MessageCircle, Link2, Heart, Music2, Send, Pin, Truck
} from 'lucide-vue-next';

const carrito = ref([]);
const carritoAbierto = ref(false);
const personalizadoAbierto = ref(false);

const cantidadCarrito = computed(() =>
    carrito.value.reduce(
        (total, item) => total + item.unidades,
        0
    )
);

const agregarCarrito = (producto) => {

    if (
        !producto || usuario.value?.role === 'admin' ||
        producto.estado !== 'disponible' ||
        !(Number(producto.cantidad) > 0)
    ) {
        return;
    }

    const existente = carrito.value.find(
        item => item.id === producto.id
    );

    if (existente) {

        if (existente.unidades < Number(producto.cantidad)) {
            existente.unidades++;
        }

    } else {

        carrito.value.push({
            ...producto,
            unidades: 1
        });
    }

        console.log('Producto agregado:', producto);
        console.log('Productos en el carrito:', carrito.value);

        cerrarModal();
        carritoAbierto.value = true;
};

const cambiarCantidad = (id, cambio) => {

    const item = carrito.value.find(
        producto => producto.id === id
    );

    if (!item) return;

    const nuevaCantidad = item.unidades + cambio;

    if (
        nuevaCantidad >= 1 &&
        nuevaCantidad <= Number(item.cantidad)
    ) {
        item.unidades = nuevaCantidad;
    }
};

const eliminarCarrito = (id) => {
    carrito.value = carrito.value.filter(
        item => item.id !== id
    );
};

const completarCompra = () => {
    carrito.value = [];
};

const cuentaAbierta = ref(false);
const cerrandoSesion = ref(false);
const errorCuenta = ref('');

const salir = async () => {
    cerrandoSesion.value = true;
    errorCuenta.value = '';
    try {
        await cerrarSesion();
        cuentaAbierta.value = false;
    } catch (err) {
        errorCuenta.value = 'No se pudo cerrar sesión. Intenta nuevamente.';
    } finally {
        cerrandoSesion.value = false;
    }
};

const verificarSesion = async () => {
    if (!token.value) return;
    try {
        await obtenerUsuario();
    } catch (err) {
        if (err.response?.status === 401) limpiarSesion();
        else errorCuenta.value = 'No se pudo verificar la sesión.';
    }
};

const busqueda = ref('');
const categoriaActiva = ref('Todos');
const categorias = ref([]);
const productos = ref([]);
const cargando = ref(true);
const error = ref('');
const menuAbierto = ref(false);
const modalAbierto = ref(false);
const productoSeleccionado = ref(null);
const cargandoDetalle = ref(false);
const errorDetalle = ref('');
const imagenSeleccionada = ref(null);
let solicitudDetalle = 0;

const verProducto = async (producto) => {
    const solicitud = ++solicitudDetalle;
    modalAbierto.value = true;
    cargandoDetalle.value = true;
    errorDetalle.value = '';
    productoSeleccionado.value = null;
    imagenSeleccionada.value = null;
    try {
        const respuesta = await axios.get(`/api/productos/${producto.id}`);
        if (solicitud !== solicitudDetalle) return;
        productoSeleccionado.value = respuesta.data;
        imagenSeleccionada.value = obtenerImagen(productoSeleccionado.value);
    } catch (err) {
        if (solicitud !== solicitudDetalle) return;
        console.error(err);
        errorDetalle.value = 'No se pudo consultar el producto.';
    } finally {
        if (solicitud === solicitudDetalle) cargandoDetalle.value = false;
    }
};

const cerrarModal = () => {
    solicitudDetalle++;
    modalAbierto.value = false;
    productoSeleccionado.value = null;
    imagenSeleccionada.value = null;
};

const cargarCatalogo = async () => {
    cargando.value = true;
    error.value = '';

    try {
        const [respuestaProductos, respuestaCategorias] = await Promise.all([
            axios.get('/api/productos'),
            axios.get('/api/categorias')
        ]);

        productos.value = respuestaProductos.data;
        categorias.value = respuestaCategorias.data.filter(
            categoria => categoria.estado === true
        );

    } catch (err) {
        console.error('Error al cargar el catálogo:', err);
        error.value = 'No se pudo cargar el catálogo. Intenta nuevamente.';
    } finally {
        cargando.value = false;
    }
};

const productosFiltrados = computed(() => {
    return productos.value.filter(producto => {
        const categoriaValida =
            !producto.categoria || producto.categoria.estado === true;

        const disponible = producto.estado === 'disponible';

        const coincideCategoria =
            categoriaActiva.value === 'Todos' ||
            producto.categoria?.id === categoriaActiva.value;

        const texto = busqueda.value.toLowerCase();

        const coincideBusqueda =
            producto.nombre.toLowerCase().includes(texto) ||
            (producto.descripcion || '').toLowerCase().includes(texto);

        return disponible &&
            categoriaValida &&
            coincideCategoria &&
            coincideBusqueda;
    });
});

const obtenerImagen = (producto) => {
    const imagenes = producto.imagenes || [];

    const principal = imagenes.find(
        imagen => imagen.es_principal === true || imagen.es_principal === 1
    );

    const imagen = principal || imagenes[0];

    return imagen?.ruta_imagen
        ? `/storage/${imagen.ruta_imagen}`
        : null;
};

const redesAbiertas = ref(false);
const dialogoRedes = ref(null);
let botonRedes = null;

async function abrirRedes(evento) {
    botonRedes = evento.currentTarget;
    cuentaAbierta.value = false;
    redesAbiertas.value = true;
    await nextTick();
    dialogoRedes.value?.showModal();
    cargarRedes();
}

function cerrarRedes() {
    dialogoRedes.value?.close();
}

function alCerrarRedes() {
    redesAbiertas.value = false;
    botonRedes?.focus();
}

onBeforeUnmount(() => dialogoRedes.value?.close());

function estiloRed(nombre) {
    switch (nombre.trim().toLowerCase()) {
        case 'whatsapp': return 'bg-green-100 text-green-600';
        case 'instagram': return 'bg-pink-100 text-pink-600';
        case 'facebook': return 'bg-blue-100 text-blue-600';
        case 'tiktok': return 'bg-gray-100 text-gray-900';
        case 'telegram': return 'bg-sky-100 text-sky-600';
        case 'pinterest': return 'bg-red-100 text-red-600';
        default: return 'bg-purple-100 text-purple-600';
    }
}
const redesSociales = ref([]);
const cargandoRedes = ref(true);
const errorRedes = ref('');

function enlaceSeguro(enlace) {
    try {
        return new URL(enlace).protocol === 'https:';
    } catch {
        return false;
    }
}

function iconoRed(nombre) {
    switch (nombre.trim().toLowerCase()) {
        case 'whatsapp': return MessageCircle;
        case 'instagram': return Instagram;
        case 'facebook': return Facebook;
        case 'tiktok': return Music2;
        case 'telegram': return Send;
        case 'pinterest': return Pin;
        default: return Link2;
    }
}

async function cargarRedes() {
    cargandoRedes.value = true;
    errorRedes.value = '';
    try {
        const datos = await obtenerRedesPublicas();
        redesSociales.value = datos.filter(red => enlaceSeguro(red.enlace));
    } catch (err) {
        errorRedes.value = 'No se pudieron cargar las redes sociales.';
    } finally {
        cargandoRedes.value = false;
    }
}

onMounted(() => {
    cargarCatalogo();
    verificarSesion();
});
</script>

<template>
    <div class="min-h-screen bg-[#FFFAFD]">

        <header class="bg-white shadow-sm sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4">

                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <div class="bg-pink-100 p-2 rounded-xl">
                            <Store class="text-pink-600" :size="25" />
                        </div>

                        <div>
                            <h1 class="font-bold text-xl text-gray-800">
                                Tienda Yoly
                            </h1>
                            <p class="text-xs text-gray-400">
                                Moda y mucho más
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <div v-if="cuentaAbierta" class="fixed inset-0 z-40"
                            @click="cuentaAbierta = false" aria-hidden="true"></div>
                        <div class="relative z-50" @keydown.esc="cuentaAbierta = false">
                            <button type="button" @click="cuentaAbierta = !cuentaAbierta"
                                :aria-expanded="cuentaAbierta" aria-label="Mi cuenta"
                                class="flex items-center gap-2 p-2 text-pink-600 hover:bg-pink-50 rounded-xl">
                                <UserRound :size="22" />
                                <span v-if="usuario && token" class="hidden sm:inline text-sm font-medium">{{ usuario.name }}</span>
                            </button>
                            <div v-if="cuentaAbierta" class="absolute right-0 mt-2 w-64 max-w-[85vw] bg-white rounded-2xl shadow-xl border border-pink-100 p-3">
                                <template v-if="usuario && token">
                                    <div class="px-3 py-2 border-b border-pink-100 mb-2">
                                        <p class="font-semibold text-gray-800 break-words">Hola, {{ usuario.name }}</p>
                                        <p class="text-xs text-gray-500">{{ usuario.role === 'admin' ? 'Administradora' : 'Cliente' }}</p>
                                    </div>
                                    <RouterLink v-if="usuario.role === 'admin'" to="/inicio" @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <LayoutDashboard :size="18" class="text-pink-500" /> Panel administrativo
                                    </RouterLink>

                                    <RouterLink v-if="usuario.role === 'cliente'"
                                        to="/mi-perfil"
                                        @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <UserRound :size="18" class="text-pink-500" /> Mi perfil
                                    </RouterLink>

                                    <!-- HISTORIAL DE PEDIDOS DEL CLIENTE -->
                                    <RouterLink v-if="usuario.role === 'cliente'"
                                        to="/mis-pedidos"
                                        @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <ShoppingBag :size="18" class="text-pink-500" /> Mis pedidos
                                    </RouterLink>   


                                    <button type="button" @click="salir" :disabled="cerrandoSesion"
                                        class="w-full flex items-center gap-3 p-3 text-sm text-red-600 hover:bg-red-50 rounded-xl disabled:opacity-50">
                                        <LogOut :size="18" /> {{ cerrandoSesion ? 'Cerrando sesión...' : 'Cerrar sesión' }}
                                    </button>
                                </template>
                                <template v-else>
                                    <p class="font-semibold text-gray-800 px-3 py-2">Mi cuenta</p>
                                    <RouterLink to="/login" @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <LogIn :size="18" class="text-pink-500" /> Iniciar sesión
                                    </RouterLink>
                                    <RouterLink to="/registro" @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <UserRoundPlus :size="18" class="text-pink-500" /> Crear cuenta
                                    </RouterLink>
                                    <button type="button" @click="cuentaAbierta = false" class="w-full text-left p-3 text-sm text-gray-500 hover:bg-pink-50 rounded-xl">Continuar como invitado</button>
                                </template>
                                <p v-if="errorCuenta" role="alert" class="text-xs text-red-600 p-2">{{ errorCuenta }}</p>
                            </div>
                        </div>

                        <button
                            @click="menuAbierto = !menuAbierto"
                            class="md:hidden p-2 text-pink-600 bg-pink-50 rounded-xl"
                            aria-label="Abrir menú"
                        >
                            <Menu v-if="!menuAbierto" :size="23" />
                            <X v-else :size="23" />
                        </button>
                    </div>
                </div>

                <nav class="hidden md:flex items-center gap-8 mt-5 text-sm text-gray-600">
                    <a href="#" class="text-pink-600 font-semibold">Inicio</a>
                    <a href="#catalogo" class="hover:text-pink-600">Catálogo</a>
                    <a href="#categorias" class="hover:text-pink-600">Categorías</a>
                    <button type="button" @click="abrirRedes"
                        aria-haspopup="dialog" :aria-expanded="redesAbiertas"
                        class="inline-flex items-center gap-2 rounded-full border border-pink-200 bg-white px-4 py-1.5 font-medium text-gray-700 hover:bg-pink-50 hover:text-pink-600 transition">
                        <Heart :size="18" /> Redes sociales
                    </button>

                    <RouterLink
                        to="/seguimiento"
                        class="flex items-center gap-2 hover:text-pink-600"
                    >
                        <PackageSearch :size="18" />
                        Seguimiento de pedido
                    </RouterLink>
                </nav>

                <nav v-if="menuAbierto" class="md:hidden pt-4 border-t mt-4 space-y-3">
                    <a href="#" @click="menuAbierto = false" class="block text-pink-600 font-semibold">Inicio</a>
                    <a href="#catalogo" @click="menuAbierto = false" class="block text-gray-600">Catálogo</a>
                    <a href="#categorias" @click="menuAbierto = false" class="block text-gray-600">Categorías</a>
                    <button type="button" @click="abrirRedes"
                        aria-haspopup="dialog" :aria-expanded="redesAbiertas"
                        class="inline-flex items-center gap-2 rounded-full border border-pink-200 bg-white px-4 py-1.5 font-medium text-gray-700 hover:bg-pink-50 hover:text-pink-600 transition">
                        <Heart :size="18" /> Redes sociales
                    </button>

                    <RouterLink
                        to="/seguimiento"
                        @click="menuAbierto = false"
                        class="flex items-center gap-2 text-gray-600 hover:text-pink-600"
                    >
                        <PackageSearch :size="20" />
                        Seguimiento de pedido
                    </RouterLink>
                </nav>
            </div>
        </header>

        <!-- Aviso de cobertura de entregas -->
        <div class="bg-pink-100 border-b border-pink-200 px-4 py-3 text-pink-800">
            <div class="max-w-7xl mx-auto flex items-center justify-center gap-2 text-sm font-medium">
                <Truck :size="20" class="shrink-0" aria-hidden="true" />
                <p>Realizamos entregas únicamente en La Ceiba, Atlántida.</p>
            </div>
        </div>

        <section class="px-4 py-12 sm:py-16 bg-gradient-to-r from-pink-100 to-purple-100">
            <div class="max-w-7xl mx-auto">
                <div class="max-w-2xl">
                    <span class="text-pink-700 text-sm font-semibold">
                        BIENVENIDA A TIENDA YOLY
                    </span>

                    <h2 class="text-3xl sm:text-5xl font-bold text-gray-800 mt-3 leading-tight">
                        Encuentra lo que buscas en un solo lugar
                    </h2>

                    <p class="text-gray-600 mt-4 leading-relaxed">
                        Explora nuestra selección de ropa, zapatos,
                        carteras, perfumes y productos de cuidado personal.
                    </p>

                    <a href="#catalogo"
                        class="inline-flex items-center gap-2 mt-7 bg-pink-500 hover:bg-pink-600 text-white px-6 py-3 rounded-xl font-semibold transition">
                        Ver catálogo
                        <ChevronRight :size="19" />
                    </a>
                    <button
                        v-if="usuario?.role !== 'admin'"
                        @click="personalizadoAbierto = true"
                        class="inline-flex items-center justify-center gap-2 mt-3 sm:ml-3 border-2 border-pink-500 text-pink-600 hover:bg-pink-50 px-6 py-3 rounded-xl font-semibold transition"
        >
                        <ShoppingBag :size="19" />
                        Pedido personalizado
                    </button>
                </div>


            </div>
        </section>

        <section id="categorias" class="max-w-7xl mx-auto px-4 sm:px-6 pt-10">
            <h2 class="text-xl font-bold text-gray-800 mb-5">
                Explora por categoría
            </h2>

            <div class="flex gap-3 overflow-x-auto pb-3">
                <button
                    @click="categoriaActiva = 'Todos'"
                    class="whitespace-nowrap px-5 py-3 rounded-xl text-sm font-medium"
                    :class="categoriaActiva === 'Todos'
                        ? 'bg-pink-500 text-white'
                        : 'bg-white text-gray-600 border border-pink-100'"
                >
                    Todos
                </button>

                <button
                    v-for="categoria in categorias"
                    :key="categoria.id"
                    @click="categoriaActiva = categoria.id"
                    class="whitespace-nowrap px-5 py-3 rounded-xl text-sm font-medium"
                    :class="categoriaActiva === categoria.id
                        ? 'bg-pink-500 text-white'
                        : 'bg-white text-gray-600 border border-pink-100'"
                >
                    {{ categoria.nombre }}
                </button>
            </div>
        </section>

        <section id="catalogo" class="max-w-7xl mx-auto px-4 sm:px-6 py-10">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">
                        Nuestro catálogo
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">
                        Descubre nuestros productos
                    </p>
                </div>

                <div class="flex items-center border border-pink-100 bg-white rounded-xl px-3">
                    <Search class="text-pink-400" :size="20" />
                    <input
                        v-model="busqueda"
                        type="search"
                        placeholder="Buscar producto..."
                        class="w-full sm:w-64 p-3 outline-none text-sm"
                    />
                </div>
            </div>

            <div v-if="cargando" class="text-center py-16 text-gray-500">
                Cargando productos...
            </div>

            <div v-else-if="error" class="text-center py-12">
                <p class="text-red-500">{{ error }}</p>
                <button @click="cargarCatalogo"
                    class="mt-4 bg-pink-500 text-white px-5 py-2 rounded-xl">
                    Intentar nuevamente
                </button>
            </div>

            <template v-else>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">

                    <article
                        v-for="producto in productosFiltrados"
                        :key="producto.id"
                        class="bg-white rounded-2xl overflow-hidden shadow-sm border border-pink-50"
                    >
                        <div class="aspect-square bg-gradient-to-br from-pink-50 to-purple-50 flex items-center justify-center overflow-hidden">

                            <img
                                v-if="obtenerImagen(producto)"
                                :src="obtenerImagen(producto)"
                                :alt="producto.nombre"
                                class="w-full h-full object-cover"
                            />

                            <ShoppingBag
                                v-else
                                :size="42"
                                class="text-pink-300"
                            />
                        </div>

                        <div class="p-3 sm:p-4">
                            <span class="text-xs text-purple-500">
                                {{ producto.categoria?.nombre || 'Sin categoría' }}
                            </span>

                            <h3 class="font-semibold text-gray-800 mt-1 text-sm sm:text-base">
                                {{ producto.nombre }}
                            </h3>

                            <p class="text-xs text-gray-400 mt-1">
                                {{ producto.condicion === 'nuevo' ? 'Nuevo' : 'Segunda mano' }}
                            </p>

                            <p class="text-pink-600 font-bold mt-3">
                                L {{ Number(producto.precio).toFixed(2) }}
                            </p>

                            <p class="text-xs text-gray-400 mt-1">
                                Disponible
                            </p>

                            <button
                                @click="verProducto(producto)"
                                class="w-full mt-3 bg-pink-50 hover:bg-pink-100 text-pink-700 py-2 rounded-lg text-xs sm:text-sm font-semibold"
                            >
                                Ver producto
                            </button>
                        </div>
                    </article>

                </div>

                <div v-if="productosFiltrados.length === 0"
                    class="text-center py-12 text-gray-500">
                    No hay productos disponibles que coincidan con tu búsqueda.
                </div>
            </template>
        </section>

        <footer class="bg-white border-t border-pink-100 mt-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 text-center">
                <h3 class="font-bold text-gray-800">Tienda Yoly</h3>

                <p class="text-sm text-gray-500 mt-2">
                    Compras y pedidos en La Ceiba, Honduras.
                </p>

                <p class="text-xs text-gray-400 mt-5">
                    © 2026 Tienda Yoly. Todos los derechos reservados.
                </p>
            </div>
        </footer>

        <!-- Ventana de redes sociales -->
        <Teleport to="body">
            <dialog v-if="redesAbiertas" ref="dialogoRedes"
                @close="alCerrarRedes" @click.self="cerrarRedes"
                aria-labelledby="titulo-redes"
                class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-xl max-h-[90vh] overflow-y-auto rounded-3xl bg-white p-0 shadow-2xl backdrop:bg-black/40">
                <div class="relative bg-pink-100/70 px-6 pt-9 pb-6 text-center">
                    <button type="button" @click="cerrarRedes" autofocus aria-label="Cerrar redes sociales"
                        class="absolute top-3 right-3 rounded-full p-2 text-pink-800 hover:bg-pink-200">
                        <X :size="20" />
                    </button>
                    <Heart :size="36" class="mx-auto mb-4 text-pink-600" />
                    <h2 id="titulo-redes" class="text-2xl sm:text-3xl font-bold text-pink-900">¡Sigamos conectados!</h2>
                    <p class="mt-2 text-sm sm:text-base text-pink-800">Tu tienda favorita, siempre cerca de ti.</p>
                </div>
                <div class="p-4 sm:p-6">
                    <p v-if="cargandoRedes" role="status" class="py-8 text-center text-gray-500">Cargando redes sociales...</p>
                    <div v-else-if="errorRedes" role="alert" class="py-6 text-center text-gray-600">
                        <p>{{ errorRedes }}</p>
                        <button type="button" @click="cargarRedes" class="mt-3 text-pink-600 underline">Intentar nuevamente</button>
                    </div>
                    <p v-else-if="!redesSociales.length" class="py-8 text-center text-gray-500">No hay redes sociales disponibles por el momento.</p>
                    <div v-else class="flex flex-wrap justify-center gap-x-5 gap-y-6 py-2">
                        <a v-for="red in redesSociales" :key="red.id"
                            :href="red.enlace" target="_blank" rel="noopener noreferrer"
                            :aria-label="`Visitar ${red.nombre} (nueva pestaña)`"
                            class="group flex w-20 flex-col items-center gap-3 text-center rounded-xl focus-visible:outline-2 focus-visible:outline-pink-500">
                            <span :class="estiloRed(red.nombre)"
                                class="flex h-16 w-16 sm:h-[72px] sm:w-[72px] items-center justify-center rounded-full transition-transform duration-200 group-hover:scale-110">
                                <component :is="iconoRed(red.nombre)" :size="34" aria-hidden="true" />
                            </span>
                            <span class="text-sm text-gray-600 break-words max-w-full group-hover:text-pink-700">{{ red.nombre }}</span>
                        </a>
                    </div>
                    <p class="mt-6 border-t border-gray-100 pt-6 text-center text-xs text-gray-400">Tienda Yoly · Moda y mucho más ♡</p>
                </div>
            </dialog>
        </Teleport>

        <Teleport to="body">
            <div v-if="modalAbierto" @click.self="cerrarModal"
                class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div role="dialog" aria-modal="true" aria-label="Detalles del producto"
                    class="bg-white rounded-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto shadow-xl">
                    <div class="flex items-center justify-between p-5 border-b border-pink-100">
                        <h2 class="text-xl font-bold text-gray-800">Detalles del producto</h2>
                        <button @click="cerrarModal" aria-label="Cerrar detalles"
                            class="p-2 rounded-full hover:bg-pink-50 text-gray-500">
                            <X :size="24" />
                        </button>
                    </div>
                    <div v-if="cargandoDetalle" class="text-center py-16 text-gray-500">
                        Cargando producto...
                    </div>
                    <div v-else-if="errorDetalle" class="text-center py-12 text-red-500">
                        {{ errorDetalle }}
                    </div>
                    <div v-else-if="productoSeleccionado" class="grid grid-cols-1 md:grid-cols-2 gap-6 p-6">
                        <div>
                            <div class="aspect-square rounded-xl bg-pink-50 flex items-center justify-center overflow-hidden">
                                <img v-if="imagenSeleccionada" :src="imagenSeleccionada"
                                    :alt="productoSeleccionado.nombre" class="w-full h-full object-contain" />
                                <div v-else class="text-center text-pink-300">
                                    <ShoppingBag :size="65" class="mx-auto" />
                                    <p class="text-sm mt-3">Sin fotografías</p>
                                </div>
                            </div>
                            <div class="flex gap-2 mt-4 overflow-x-auto">
                                <button v-for="imagen in productoSeleccionado.imagenes || []" :key="imagen.id"
                                    @click="imagenSeleccionada = `/storage/${imagen.ruta_imagen}`"
                                    class="w-16 h-16 shrink-0 rounded-lg overflow-hidden border border-pink-200 hover:border-pink-500">
                                    <img :src="`/storage/${imagen.ruta_imagen}`" :alt="productoSeleccionado.nombre"
                                        class="w-full h-full object-cover" />
                                </button>
                            </div>
                        </div>
                        <div>
                            <span class="text-sm text-purple-500 font-medium">
                                {{ productoSeleccionado.categoria?.nombre || 'Sin categoría' }}
                            </span>
                            <h2 class="text-3xl font-bold text-gray-800 mt-2">{{ productoSeleccionado.nombre }}</h2>
                            <p class="text-3xl font-bold text-pink-600 mt-4">L {{ Number(productoSeleccionado.precio).toFixed(2) }}</p>
                            <div class="mt-6">
                                <h3 class="font-semibold text-gray-800">Descripción</h3>
                                <p class="text-gray-600 mt-2 leading-relaxed">{{ productoSeleccionado.descripcion || 'Sin descripción disponible.' }}</p>
                            </div>
                            <div class="mt-6 space-y-3 text-sm">
                                <div class="flex justify-between border-b pb-3">
                                    <span class="text-gray-500">Condición</span>
                                    <span class="font-medium">{{ productoSeleccionado.condicion === 'nuevo' ? 'Nuevo' : 'Segunda mano' }}</span>
                                </div>
                                <div class="flex justify-between border-b pb-3">
                                    <span class="text-gray-500">Existencias</span>
                                    <span class="font-medium">{{ productoSeleccionado.cantidad }} unidades</span>
                                </div>
                                <div class="flex justify-between border-b pb-3">
                                    <span class="text-gray-500">Disponibilidad</span>
                                    <span class="font-semibold" :class="productoSeleccionado.estado === 'disponible' && Number(productoSeleccionado.cantidad) > 0 ? 'text-green-600' : 'text-red-500'">
                                        {{ productoSeleccionado.estado === 'disponible' && Number(productoSeleccionado.cantidad) > 0 ? 'Disponible' : 'No disponible' }}
                                    </span>
                                </div>
                            </div>

<!-- AVISO DE ENTREGAS -->
<div class="mt-6 flex items-start gap-2 rounded-xl border border-pink-100 bg-pink-50 p-3 text-sm text-pink-800">
    <Truck :size="20" class="shrink-0" aria-hidden="true" />
    <p>Realizamos entregas únicamente en La Ceiba, Atlántida.</p>
</div>

<!-- AGREGAR AL CARRITO -->
<button
    v-if="usuario?.role !== 'admin'"
    type="button"
    @click="agregarCarrito(productoSeleccionado)"
    :disabled="productoSeleccionado.estado !== 'disponible' || !(Number(productoSeleccionado.cantidad) > 0)"
    class="w-full mt-6 bg-pink-500 hover:bg-pink-600 text-white py-3 rounded-xl font-semibold disabled:opacity-50">
                        Agregar al carrito
                    </button>

                    <!-- CONTINUAR EXPLORANDO -->
                    <button
                        @click="cerrarModal"
                        class="w-full mt-3 border border-pink-500 text-pink-600 py-3 rounded-xl font-semibold transition"
                    >
                        Continuar explorando
                    </button>
                    </div>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- CARRITO DE COMPRAS -->
        <button
            v-if="usuario?.role !== 'admin'"
            type="button"
            @click="carritoAbierto = true"
            class="fixed bottom-6 right-6 z-40 bg-pink-500 hover:bg-pink-600 text-white rounded-full shadow-xl px-5 py-4 flex items-center gap-2"
        >
            <ShoppingBag :size="22" />
            Carrito ({{ cantidadCarrito }})
        </button>

        <CarritoCompras
            v-if="carritoAbierto && usuario?.role !== 'admin'"
            :items="carrito"
            @cerrar="carritoAbierto = false"
            @eliminar="eliminarCarrito"
            @cantidad="cambiarCantidad"
            @completado="completarCompra"
        />
        
        <PedidoPersonalizado
            v-if="personalizadoAbierto"
            @cerrar="personalizadoAbierto = false"
        />
    </div>
</template>