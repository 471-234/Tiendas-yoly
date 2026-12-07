<script setup>
import { ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';

import {
    Store,
    Package,
    Tags,
    Users,
    ShoppingBag,
    CalendarDays,
    LogOut,
    Menu,
    X,
    LayoutDashboard,
    ChevronRight,
    LoaderCircle,
    Share2
} from 'lucide-vue-next';

import {
    usuario,
    cerrarSesion
} from '../Services/auth.js';

const router = useRouter();

const menuAbierto = ref(false);
const cerrandoSesion = ref(false);
const error = ref('');

const cerrarMenu = () => {
    menuAbierto.value = false;
};

// Cerrar sesión de la administradora
const salir = async () => {
    if (cerrandoSesion.value) return;

    cerrandoSesion.value = true;
    error.value = '';

    try {
        await cerrarSesion();
        router.push('/login');
    } catch (err) {
        error.value = 'No se pudo cerrar sesión. Intenta nuevamente.';
    } finally {
        cerrandoSesion.value = false;
    }
};
</script>

<template>
    <div class="min-h-screen bg-[#FFF8FC] md:flex">

        <!-- Fondo oscuro para el menú móvil -->
        <div
            v-if="menuAbierto"
            @click="cerrarMenu"
            class="fixed inset-0 bg-black/40 z-40 md:hidden"
        ></div>

        <!-- Menú lateral -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-72 bg-white shadow-lg
                   transform transition-transform duration-300
                   md:translate-x-0 md:static md:w-64 md:min-h-screen
                   md:shadow-sm flex flex-col shrink-0"
            :class="menuAbierto ? 'translate-x-0' : '-translate-x-full'"
        >

            <!-- Logo -->
            <div class="flex items-center justify-between p-5 border-b border-pink-50">

                <div class="flex items-center gap-3">

                    <div class="bg-pink-100 p-3 rounded-xl">
                        <Store class="text-pink-600" :size="25" />
                    </div>

                    <div>
                        <h1 class="font-bold text-lg text-gray-800">
                            Tienda Yoly
                        </h1>

                        <p class="text-xs text-gray-400">
                            Panel de gestión
                        </p>
                    </div>
                </div>

                <button
                    @click="cerrarMenu"
                    class="md:hidden p-2 rounded-lg hover:bg-pink-50"
                    aria-label="Cerrar menú"
                >
                    <X :size="22" class="text-gray-500" />
                </button>
            </div>

            <!-- Información de la administradora -->
            <div class="p-4 border-b border-pink-50">

                <div class="bg-pink-50 rounded-xl p-3 flex items-center gap-3">

                    <div class="w-10 h-10 rounded-full bg-pink-200
                                text-pink-700 flex items-center
                                justify-center font-bold">

                        {{ usuario?.name?.charAt(0).toUpperCase() || 'A' }}

                    </div>

                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-700 truncate">
                            {{ usuario?.name || 'Administradora' }}
                        </p>

                        <p class="text-xs text-pink-500">
                            Administradora
                        </p>
                    </div>

                </div>
            </div>

            <!-- Navegación -->
            <nav class="p-4 space-y-2 flex-1 overflow-y-auto">

                <p class="text-xs font-semibold text-gray-400 uppercase px-3 mb-3">
                    Menú principal
                </p>

                <!-- Inicio -->
                <RouterLink
                    to="/inicio"
                    @click="cerrarMenu"
                    class="flex items-center gap-3 p-3 rounded-xl
                           bg-pink-100 text-pink-700 font-medium"
                >
                    <LayoutDashboard :size="20" />
                    Inicio
                </RouterLink>

               <!-- Productos -->
                <RouterLink
                    to="/productos"
                    @click="cerrarMenu"
                    class="w-full flex items-center gap-3 p-3 rounded-xl
                        text-gray-600 hover:bg-purple-50"
                >
                    <Package :size="20" />
                    Productos
                </RouterLink>

                <!-- Categorías -->
                <RouterLink
                    to="/categorias"
                    @click="cerrarMenu"
                    class="w-full flex items-center gap-3 p-3 rounded-xl
                           text-gray-600 hover:bg-purple-50"
                >
                    <Tags :size="20" />
                    Categorías
                </RouterLink>

                <!-- Clientes -->
                <RouterLink
                    to="/clientes"
                    @click="cerrarMenu"
                    class="w-full flex items-center gap-3 p-3 rounded-xl
                        text-gray-600 hover:bg-purple-50"
                >
                    <Users :size="20" />
                    Clientes
                </RouterLink>

                <!-- Pedidos -->
                <RouterLink
                    to="/pedidos"
                    @click="cerrarMenu"
                    class="w-full flex items-center gap-3 p-3 rounded-xl
                        text-gray-600 hover:bg-pink-50"
                >
                    <ShoppingBag :size="20" />
                    Pedidos
                </RouterLink>

                <!-- Agenda -->
               <RouterLink
                    to="/agenda"
                    @click="cerrarMenu"
                    class="w-full flex items-center gap-3 p-3 rounded-xl
                        text-gray-600 hover:bg-pink-50"
                >
                    <CalendarDays :size="20" />
                    Agenda
                </RouterLink>

                <!-- Redes sociales -->
                <RouterLink
                    to="/redes-sociales"
                    @click="cerrarMenu"
                    class="w-full flex items-center gap-3 p-3 rounded-xl
                           text-gray-600 hover:bg-pink-50"
                >
                    <Share2 :size="20" />
                    Redes sociales
                </RouterLink>

                <div class="border-t border-pink-100 my-4"></div>

                <p class="text-xs font-semibold text-gray-400 uppercase px-3 mb-3">
                    Tienda
                </p>

                <!-- Catálogo público -->
                <RouterLink
                    to="/tienda"
                    @click="cerrarMenu"
                    class="flex items-center gap-3 p-3 rounded-xl
                           text-gray-600 hover:bg-pink-50"
                >
                    <Store :size="20" />
                    Ver catálogo
                </RouterLink>

            </nav>

            <!-- Cerrar sesión -->
            <div class="p-4 border-t border-pink-50">

                <p
                    v-if="error"
                    class="text-xs text-red-500 mb-3"
                >
                    {{ error }}
                </p>

                <button
                    @click="salir"
                    :disabled="cerrandoSesion"
                    class="flex items-center gap-3 text-gray-500
                           p-3 w-full rounded-xl hover:bg-pink-50
                           hover:text-pink-600 disabled:opacity-50"
                >

                    <LoaderCircle
                        v-if="cerrandoSesion"
                        :size="20"
                        class="animate-spin"
                    />

                    <LogOut v-else :size="20" />

                    {{ cerrandoSesion ? 'Cerrando sesión...' : 'Cerrar sesión' }}

                </button>
            </div>
        </aside>

        <!-- Contenido principal -->
        <main class="flex-1 min-w-0">

            <!-- Barra superior -->
            <header class="bg-white px-4 sm:px-6 py-4 shadow-sm
                           flex items-center justify-between gap-4">

                <div class="flex items-center gap-4">

                    <button
                        @click="menuAbierto = true"
                        class="md:hidden p-2 rounded-lg bg-pink-50 text-pink-600"
                        aria-label="Abrir menú"
                    >
                        <Menu :size="24" />
                    </button>

                    <div>
                        <h2 class="font-semibold text-gray-800">
                            Panel principal
                        </h2>

                        <p class="text-xs text-gray-400">
                            Tienda Yoly
                        </p>
                    </div>
                </div>

                <RouterLink
                    to="/tienda"
                    class="hidden sm:flex items-center gap-2
                           bg-pink-50 text-pink-600 px-4 py-2
                           rounded-xl text-sm hover:bg-pink-100"
                >
                    <Store :size="18" />
                    Ver tienda
                </RouterLink>

            </header>

            <section class="p-4 sm:p-6 lg:p-10">

                <!-- Bienvenida -->
                <div class="mb-8">

                    <h2 class="text-2xl sm:text-3xl font-bold text-gray-800">
                        ¡Bienvenida, {{ usuario?.name || 'Administradora' }}!
                    </h2>

                    <p class="text-gray-500 mt-2 text-sm sm:text-base">
                        Administra tus productos y pedidos desde un solo lugar.
                    </p>

                </div>

                <!-- Tarjetas administrativas -->
                <div class="grid grid-cols-1 sm:grid-cols-2
                            xl:grid-cols-3 gap-4 sm:gap-6">

                    <!-- Productos -->
                    <RouterLink
                        to="/productos"
                        class="block bg-white rounded-2xl p-5 sm:p-6
                            shadow-sm border border-pink-100
                            hover:shadow-md hover:border-pink-300
                            transition-all"
                    >
                        <div class="flex items-center justify-between mb-5">

                            <div class="bg-pink-100 p-3 rounded-xl">
                                <Package class="text-pink-600" :size="25" />
                            </div>

                            <ChevronRight class="text-pink-400" :size="20" />

                        </div>

                        <h3 class="font-semibold text-gray-800">
                            Productos
                        </h3>

                        <p class="text-sm text-gray-400 mt-1">
                            Administra tu inventario.
                        </p>

                        <p class="text-xs text-pink-500 font-medium mt-4">
                            Administrar productos
                        </p>

                    </RouterLink>

                    <!-- Categorías -->
                    <RouterLink
                        to="/categorias"
                        class="block bg-white rounded-2xl p-5 sm:p-6
                               shadow-sm border border-pink-100
                               hover:shadow-md hover:border-pink-300
                               transition-all"
                    >

                        <div class="flex items-center justify-between mb-5">

                            <div class="bg-pink-100 p-3 rounded-xl">
                                <Tags class="text-pink-600" :size="25" />
                            </div>

                            <ChevronRight class="text-pink-400" :size="20" />

                        </div>

                        <h3 class="font-semibold text-gray-800">
                            Categorías
                        </h3>

                        <p class="text-sm text-gray-400 mt-1">
                            Organiza y administra las categorías.
                        </p>

                        <p class="text-xs text-pink-500 font-medium mt-4">
                            Administrar categorías
                        </p>

                    </RouterLink>

                
                    <!-- Clientes -->
                    <RouterLink
                        to="/clientes"
                        class="block bg-white rounded-2xl p-5 sm:p-6
                            shadow-sm border border-purple-100
                            hover:shadow-md hover:border-purple-300
                            transition-all"
                    >
                        <div class="flex items-center justify-between mb-5">

                            <div class="bg-purple-100 p-3 rounded-xl">
                                <Users class="text-purple-600" :size="25" />
                            </div>

                            <ChevronRight class="text-purple-400" :size="20" />

                        </div>

                        <h3 class="font-semibold text-gray-800">
                            Clientes
                        </h3>

                        <p class="text-sm text-gray-400 mt-1">
                            Consulta y administra tus compradores.
                        </p>

                        <p class="text-xs text-purple-500 font-medium mt-4">
                            Administrar clientes
                        </p>

                    </RouterLink>

                    <!-- Pedidos -->
                    <RouterLink
                        to="/pedidos"
                        class="block bg-white rounded-2xl p-5 sm:p-6
                            shadow-sm border border-pink-100
                            hover:shadow-md hover:border-pink-300
                            transition-all"
                    >
                        <div class="flex items-center justify-between mb-5">

                            <div class="bg-pink-100 p-3 rounded-xl">
                                <ShoppingBag class="text-pink-600" :size="25" />
                            </div>

                            <ChevronRight class="text-pink-400" :size="20" />

                        </div>

                        <h3 class="font-semibold text-gray-800">
                            Pedidos
                        </h3>

                        <p class="text-sm text-gray-400 mt-1">
                            Consulta los pedidos de tus clientes.
                        </p>

                        <p class="text-xs text-pink-500 font-medium mt-4">
                            Consultar pedidos
                        </p>

                    </RouterLink>

                    <!-- Agenda -->
                   <RouterLink
                        to="/agenda"
                        class="block bg-white rounded-2xl p-5 sm:p-6
                            shadow-sm border border-pink-100
                            hover:shadow-md hover:border-pink-300
                            transition-all"
                    >
                        <div class="flex items-center justify-between mb-5">

                            <div class="bg-pink-100 p-3 rounded-xl">
                                <CalendarDays
                                    class="text-pink-600"
                                    :size="25"
                                />
                            </div>

                            <ChevronRight
                                class="text-pink-400"
                                :size="20"
                            />

                        </div>

                        <h3 class="font-semibold text-gray-800">
                            Agenda
                        </h3>

                        <p class="text-sm text-gray-400 mt-1">
                            Consulta entregas, pagos y cuotas pendientes.
                        </p>

                        <p class="text-xs text-pink-500 font-medium mt-4">
                            Ver agenda administrativa
                        </p>
                    </RouterLink>

                    <!-- Redes sociales -->
                    <RouterLink
                        to="/redes-sociales"
                        class="block bg-white rounded-2xl p-5 sm:p-6
                               shadow-sm border border-pink-100
                               hover:shadow-md hover:border-pink-300
                               transition-all"
                    >
                        <div class="flex items-center justify-between mb-5">
                            <div class="bg-pink-100 p-3 rounded-xl">
                                <Share2 class="text-pink-600" :size="25" />
                            </div>
                            <ChevronRight class="text-pink-400" :size="20" />
                        </div>
                        <h3 class="font-semibold text-gray-800">
                            Redes sociales
                        </h3>
                        <p class="text-sm text-gray-400 mt-1">
                            Administra los enlaces y medios de contacto de tu tienda.
                        </p>
                        <p class="text-xs text-pink-500 font-medium mt-4">
                            Administrar redes sociales
                        </p>
                    </RouterLink>

                    <!-- Catálogo -->
                    <RouterLink
                        to="/tienda"
                        class="block bg-white rounded-2xl p-5 sm:p-6
                               shadow-sm border border-purple-100
                               hover:shadow-md hover:border-purple-300
                               transition-all"
                    >

                        <div class="flex items-center justify-between mb-5">

                            <div class="bg-purple-100 p-3 rounded-xl">
                                <Store class="text-purple-600" :size="25" />
                            </div>

                            <ChevronRight class="text-purple-400" :size="20" />

                        </div>

                        <h3 class="font-semibold text-gray-800">
                            Catálogo público
                        </h3>

                        <p class="text-sm text-gray-400 mt-1">
                            Visualiza la tienda como tus clientes.
                        </p>

                        <p class="text-xs text-purple-500 font-medium mt-4">
                            Visitar tienda
                        </p>

                    </RouterLink>

                </div>
            </section>
        </main>
    </div>
</template>
