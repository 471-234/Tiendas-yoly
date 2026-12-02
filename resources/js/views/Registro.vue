<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';

import {
    UserRoundPlus,
    ArrowLeft,
    LoaderCircle,
    Eye,
    EyeOff,
} from 'lucide-vue-next';

import { registrar } from '../Services/auth';

const router = useRouter();

const formulario = reactive({
    name: '',
    apellido: '',
    email: '',
    telefono: '',
    direccion: '',
    password: '',
    password_confirmation: '',
});

const campos = [
    { nombre: 'name', label: 'Nombre', tipo: 'text' },
    { nombre: 'apellido', label: 'Apellido', tipo: 'text' },
    { nombre: 'email', label: 'Correo electrónico', tipo: 'email' },
    { nombre: 'telefono', label: 'Teléfono', tipo: 'tel' },
    { nombre: 'direccion', label: 'Dirección (opcional)', tipo: 'text' },
];

const cargando = ref(false);
const error = ref('');
const errores = ref({});
const exito = ref('');
const mostrarPassword = ref(false);

const registro = async () => {
    error.value = '';
    errores.value = {};
    exito.value = '';

    if (formulario.password !== formulario.password_confirmation) {
        error.value = 'Las contraseñas no coinciden.';
        return;
    }

    cargando.value = true;

    try {
        const respuesta = await registrar(formulario);

        exito.value = respuesta.mensaje;

    } catch (e) {
        errores.value = e.response?.data?.errors || {};

        error.value =
            e.response?.data?.mensaje ||
            e.response?.data?.message ||
            'No se pudo crear la cuenta.';

    } finally {
        cargando.value = false;
    }
};
</script>

<template>
    <main class="min-h-screen flex items-center justify-center
                 bg-gradient-to-br from-pink-50 to-purple-100 p-5">

        <section class="w-full max-w-lg bg-white
                        rounded-3xl shadow-xl p-8">

            <RouterLink
                to="/tienda"
                class="flex items-center gap-2 text-sm
                       text-pink-500 mb-5"
            >
                <ArrowLeft :size="17" />
                Volver a la tienda
            </RouterLink>

            <div class="flex justify-center mb-5">
                <div class="bg-pink-100 p-4 rounded-2xl">
                    <UserRoundPlus
                        :size="38"
                        class="text-pink-600"
                    />
                </div>
            </div>

            <h1 class="text-3xl font-bold text-center text-gray-800">
                Crea tu cuenta
            </h1>

            <p class="text-center text-gray-500 mt-2 mb-6">
                Forma parte de Tienda Yoly
            </p>

            <div
                v-if="error"
                class="bg-red-50 text-red-600 p-3
                       rounded-xl mb-5 text-sm"
            >
                {{ error }}
            </div>

            <div
                v-if="exito"
                class="bg-green-50 text-green-700 p-4
                       rounded-xl text-center"
            >
                <p>{{ exito }}</p>

                <button
                    @click="router.push('/login')"
                    class="mt-3 bg-pink-500 text-white
                           px-5 py-2 rounded-xl"
                >
                    Iniciar sesión
                </button>
            </div>

            <form
                v-else
                @submit.prevent="registro"
                class="space-y-4"
            >

                <div v-for="campo in campos" :key="campo.nombre">

                    <label class="block text-sm font-medium
                                  text-gray-700 mb-2">
                        {{ campo.label }}
                    </label>

                    <input
                        v-model="formulario[campo.nombre]"
                        :type="campo.tipo"
                        :required="campo.nombre !== 'direccion'"
                        :maxlength="campo.nombre === 'telefono' ? 20 : undefined"
                        class="w-full border border-gray-200
                               rounded-xl p-3 outline-none
                               focus:border-pink-400"
                    />

                    <p
                        v-if="errores[campo.nombre]"
                        class="text-red-500 text-xs mt-1"
                    >
                        {{ errores[campo.nombre][0] }}
                    </p>

                </div>

                <div>
                    <label class="block text-sm font-medium
                                  text-gray-700 mb-2">
                        Contraseña
                    </label>

                    <div class="flex items-center border
                                border-gray-200 rounded-xl px-3">

                        <input
                            v-model="formulario.password"
                            :type="mostrarPassword ? 'text' : 'password'"
                            placeholder="Mínimo 8 caracteres"
                            minlength="8"
                            autocomplete="new-password"
                            required
                            class="w-full p-3 outline-none"
                        />

                        <button
                            type="button"
                            aria-label="Mostrar u ocultar contraseña"
                            @click="mostrarPassword = !mostrarPassword"
                            class="text-gray-400"
                        >
                            <EyeOff v-if="mostrarPassword" :size="19" />
                            <Eye v-else :size="19" />
                        </button>

                    </div>

                    <p
                        v-if="errores.password"
                        class="text-red-500 text-xs mt-1"
                    >
                        {{ errores.password[0] }}
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-medium
                                  text-gray-700 mb-2">
                        Confirmar contraseña
                    </label>

                    <input
                        v-model="formulario.password_confirmation"
                        :type="mostrarPassword ? 'text' : 'password'"
                        autocomplete="new-password"
                        required
                        class="w-full border border-gray-200
                               rounded-xl p-3 outline-none
                               focus:border-pink-400"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="cargando"
                    class="w-full bg-pink-500 hover:bg-pink-600
                           text-white font-semibold py-3 rounded-xl
                           flex items-center justify-center gap-2
                           disabled:opacity-50"
                >
                    <LoaderCircle
                        v-if="cargando"
                        :size="20"
                        class="animate-spin"
                    />

                    {{ cargando ? 'Creando cuenta...' : 'Crear cuenta' }}
                </button>

            </form>

            <p class="text-sm text-center text-gray-500 mt-6">
                ¿Ya tienes una cuenta?

                <RouterLink
                    to="/login"
                    class="text-pink-600 font-semibold"
                >
                    Inicia sesión
                </RouterLink>
            </p>

        </section>
    </main>
</template>
