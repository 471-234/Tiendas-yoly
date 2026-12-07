
<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';

import {
    Store,
    LockKeyhole,
    Mail,
    Eye,
    EyeOff,
    LoaderCircle,
    ArrowLeft,
} from 'lucide-vue-next';

import { iniciarSesion } from '../Services/auth.js';

const router = useRouter();

const email = ref('');
const password = ref('');
const mostrarPassword = ref(false);
const cargando = ref(false);
const error = ref('');

// Iniciar sesión
const login = async () => {
    if (cargando.value) return;

    error.value = '';
    cargando.value = true;

    try {
        const respuesta = await iniciarSesion({
            email: email.value.trim(),
            password: password.value,
        });

        // Redirigir según el rol del usuario
        if (respuesta.usuario.role === 'admin') {
            router.push('/inicio');
        } else {
            router.push('/tienda');
        }

    } catch (e) {
        error.value =
            e.response?.data?.mensaje ||
            e.response?.data?.message ||
            'No se pudo iniciar sesión. Intenta nuevamente.';

    } finally {
        cargando.value = false;
    }
};
</script>

<template>
    <main class="min-h-screen flex items-center justify-center
                 bg-gradient-to-br from-pink-50 to-purple-100 p-5">

        <section class="w-full max-w-md bg-white
                        rounded-3xl shadow-xl p-8">

            <!-- VOLVER A LA TIENDA -->
            <RouterLink
                to="/tienda"
                class="flex items-center gap-2 text-sm
                       text-pink-500 hover:text-pink-700 mb-5"
            >
                <ArrowLeft :size="17" />
                Volver a la tienda
            </RouterLink>

            <!-- LOGO -->
            <div class="flex justify-center mb-5">
                <div class="bg-pink-100 p-4 rounded-2xl">
                    <Store :size="38" class="text-pink-600" />
                </div>
            </div>

            <h1 class="text-3xl font-bold text-center text-gray-800">
                Tienda Yoly
            </h1>

            <p class="text-center text-gray-500 mt-2 mb-8">
                ¡Bienvenido! Inicia sesión en tu cuenta
            </p>

            <!-- MENSAJE DE ERROR -->
            <div
                v-if="error"
                role="alert"
                class="bg-red-50 border border-red-200
                       text-red-600 text-sm p-3 rounded-xl mb-5"
            >
                {{ error }}
            </div>

            <!-- FORMULARIO DE INICIO DE SESION -->
            <form class="space-y-5" @submit.prevent="login">

                <!-- CORREO ELECTRONICO -->
                <div>
                    <label
                        for="email"
                        class="block text-sm font-medium
                               text-gray-700 mb-2"
                    >
                        Correo electrónico
                    </label>

                    <div class="flex items-center border
                                border-gray-200 rounded-xl px-3">

                        <Mail :size="19" class="text-pink-400" />

                        <input
                            id="email"
                            v-model="email"
                            type="email"
                            placeholder="correo@ejemplo.com"
                            autocomplete="email"
                            :disabled="cargando"
                            required
                            class="w-full p-3 outline-none bg-transparent"
                        />

                    </div>
                </div>

                <!-- CONTRASEÑA -->
                <div>
                    <label
                        for="password"
                        class="block text-sm font-medium
                               text-gray-700 mb-2"
                    >
                        Contraseña
                    </label>

                    <div class="flex items-center border
                                border-gray-200 rounded-xl px-3">

                        <LockKeyhole
                            :size="19"
                            class="text-pink-400"
                        />

                        <input
                            id="password"
                            v-model="password"
                            :type="mostrarPassword ? 'text' : 'password'"
                            placeholder="Ingresa tu contraseña"
                            autocomplete="current-password"
                            :disabled="cargando"
                            required
                            class="w-full p-3 outline-none bg-transparent"
                        />

                        <button
                            type="button"
                            aria-label="Mostrar u ocultar contraseña"
                            @click="mostrarPassword = !mostrarPassword"
                            class="text-gray-400 hover:text-pink-500"
                        >
                            <EyeOff v-if="mostrarPassword" :size="19" />
                            <Eye v-else :size="19" />
                        </button>

                    </div>
                </div>

                <!-- BOTON INICIAR SESION -->
                <button
                    type="submit"
                    :disabled="cargando"
                    class="w-full bg-pink-500 hover:bg-pink-600
                           text-white font-semibold py-3 rounded-xl
                           transition flex justify-center items-center
                           gap-2 disabled:opacity-50"
                >
                    <LoaderCircle
                        v-if="cargando"
                        :size="20"
                        class="animate-spin"
                    />

                    {{ cargando ? 'Iniciando sesión...' : 'Iniciar sesión' }}
                </button>

            </form>

            <!-- REGISTRAR CUENTA -->
            <p class="text-sm text-center text-gray-500 mt-6">
                ¿No tienes una cuenta?

                <RouterLink
                    to="/registro"
                    class="text-pink-600 font-semibold hover:underline"
                >
                    Regístrate
                </RouterLink>
            </p>

            <!-- CONTINUAR COMO INVITADO -->
            <div class="border-t border-gray-100 mt-6 pt-5">

                <RouterLink
                    to="/tienda"
                    class="block text-center border border-pink-200
                           text-pink-600 hover:bg-pink-50
                           rounded-xl py-3 transition text-sm font-medium"
                >
                    Continuar como invitado
                </RouterLink>

            </div>

            <p class="text-xs text-center text-gray-400 mt-7">
                Tienda Yoly · Tu tienda de confianza
            </p>

        </section>
    </main>
</template>
