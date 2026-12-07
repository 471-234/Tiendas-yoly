
<script setup>
import { ref, reactive, onMounted } from 'vue';
import { useRouter } from 'vue-router';

import {
    ArrowLeft,
    UserRound,
    Save,
    LoaderCircle,
} from 'lucide-vue-next';

import {
    obtenerMiPerfil,
    actualizarMiPerfil
} from '../Services/clientes.js';

import { obtenerUsuario } from '../Services/auth.js';

const router = useRouter();

const formulario = reactive({
    nombre: '',
    apellido: '',
    telefono: '',
    direccion: '',
});

const correo = ref('');
const cargando = ref(true);
const guardando = ref(false);
const disponible = ref(false);
const mensaje = ref('');
const error = ref('');
const errores = ref({});

// Llenar formulario con los datos del cliente
function llenar(cliente) {
    for (const campo of Object.keys(formulario)) {
        formulario[campo] = cliente[campo] ?? '';
    }

    correo.value = cliente.email ?? '';
}

// Consultar información personal
async function cargarPerfil() {
    cargando.value = true;
    error.value = '';

    try {
        llenar(await obtenerMiPerfil());
        disponible.value = true;

    } catch (e) {
        error.value =
            e.response?.data?.mensaje ||
            e.response?.data?.message ||
            'No se pudo cargar tu perfil.';

    } finally {
        cargando.value = false;
    }
}

// Guardar cambios del perfil
async function guardar() {
    if (guardando.value || !disponible.value) return;

    guardando.value = true;
    mensaje.value = '';
    error.value = '';
    errores.value = {};

    try {
        const datos = Object.fromEntries(
            Object.entries(formulario).map(([k, v]) => [k, v.trim()])
        );

        const respuesta = await actualizarMiPerfil(datos);

        llenar(respuesta.cliente);

        mensaje.value = respuesta.mensaje ||
            'Perfil actualizado correctamente.';

        await obtenerUsuario();

        // Mostrar confirmación antes de regresar
        await new Promise(resolve => setTimeout(resolve, 1500));

        // Regresar automáticamente al catálogo
        await router.push('/tienda');

    } catch (e) {
        errores.value = e.response?.data?.errors || {};

        error.value = mensaje.value
            ? 'Los cambios se guardaron, pero no se pudo completar el regreso a la tienda.'
            : Object.keys(errores.value).length
                ? 'Revisá los campos indicados.'
                : (
                    e.response?.data?.mensaje ||
                    e.response?.data?.message ||
                    'No se pudieron guardar los cambios.'
                );

    } finally {
        guardando.value = false;
    }
}

onMounted(cargarPerfil);
</script>

<template>
    <main class="min-h-screen bg-[#FFF8FC] px-4 py-8 sm:px-6">

        <div class="mx-auto max-w-3xl">

            <!-- REGRESAR A LA TIENDA -->
            <RouterLink
                to="/tienda"
                class="inline-flex items-center gap-2
                       text-pink-600 hover:text-pink-800 mb-6"
            >
                <ArrowLeft :size="18" />
                Volver a la tienda
            </RouterLink>

            <h1 class="text-3xl font-bold text-gray-800">
                Mi perfil
            </h1>

            <p class="mt-2 mb-6 text-gray-500">
                Consulta y actualiza tu información personal.
            </p>

            <!-- INFORMACION PERSONAL -->
            <section class="rounded-2xl bg-white border
                            border-pink-100 shadow-sm p-5 sm:p-8">

                <div
                    v-if="cargando"
                    class="flex items-center gap-2 text-gray-500"
                >
                    <LoaderCircle class="animate-spin" />
                    Cargando perfil...
                </div>

                <template v-else>

                    <!-- MENSAJE DE ERROR -->
                    <p
                        v-if="error"
                        role="alert"
                        class="mb-4 rounded-lg bg-red-50 p-3 text-red-700"
                    >
                        {{ error }}
                    </p>

                    <!-- MENSAJE DE CONFIRMACION -->
                    <p
                        v-if="mensaje"
                        role="status"
                        class="mb-4 rounded-lg bg-green-50 p-3 text-green-700"
                    >
                        {{ mensaje }}
                    </p>

                    <button
                        v-if="!disponible"
                        @click="cargarPerfil"
                        class="text-pink-600 underline"
                    >
                        Volver a intentar
                    </button>

                    <form
                        v-else
                        @submit.prevent="guardar"
                        class="space-y-5"
                    >

                        <!-- INFORMACION DEL CLIENTE -->
                        <div class="flex items-center gap-4
                                    border-b border-gray-100 pb-5">

                            <div class="rounded-full bg-pink-100
                                        p-4 text-pink-600">
                                <UserRound :size="28" />
                            </div>

                            <div>
                                <h2 class="font-semibold text-gray-800">
                                    {{ formulario.nombre }}
                                    {{ formulario.apellido }}
                                </h2>

                                <p class="text-sm text-gray-500">
                                    Cuenta de cliente
                                </p>
                            </div>

                        </div>

                        <!-- CAMPOS PERSONALES -->
                        <div class="grid gap-4 sm:grid-cols-2">

                            <div
                                v-for="campo in [
                                    { id: 'nombre', label: 'Nombre', max: 255 },
                                    { id: 'apellido', label: 'Apellido', max: 255 },
                                    { id: 'telefono', label: 'Teléfono', max: 20 }
                                ]"
                                :key="campo.id"
                            >

                                <label
                                    :for="campo.id"
                                    class="block mb-1 text-sm
                                           font-medium text-gray-700"
                                >
                                    {{ campo.label }}
                                </label>

                                <input
                                    :id="campo.id"
                                    v-model="formulario[campo.id]"
                                    :type="campo.id === 'telefono' ? 'tel' : 'text'"
                                    :maxlength="campo.max"
                                    :disabled="guardando"
                                    required
                                    class="w-full rounded-lg border
                                           border-gray-300 p-3
                                           focus:outline-pink-500"
                                />

                                <p
                                    v-if="errores[campo.id]"
                                    class="mt-1 text-sm text-red-600"
                                >
                                    {{ errores[campo.id][0] }}
                                </p>

                            </div>

                            <!-- CORREO ELECTRONICO -->
                            <div>

                                <label
                                    for="correo"
                                    class="block mb-1 text-sm
                                           font-medium text-gray-700"
                                >
                                    Correo electrónico
                                </label>

                                <input
                                    id="correo"
                                    :value="correo"
                                    readonly
                                    class="w-full rounded-lg border
                                           border-gray-200 bg-gray-50
                                           p-3 text-gray-500"
                                />

                                <p class="mt-1 text-xs text-gray-500">
                                    El correo de acceso no se modifica aquí.
                                </p>

                            </div>

                        </div>

                        <!-- DIRECCION DE ENTREGA -->
                        <div>

                            <label
                                for="direccion"
                                class="block mb-1 text-sm
                                       font-medium text-gray-700"
                            >
                                Dirección de entrega
                            </label>

                            <textarea
                                id="direccion"
                                v-model="formulario.direccion"
                                maxlength="1000"
                                rows="3"
                                :disabled="guardando"
                                class="w-full rounded-lg border
                                       border-gray-300 p-3
                                       focus:outline-pink-500"
                            ></textarea>

                            <p
                                v-if="errores.direccion"
                                class="text-sm text-red-600"
                            >
                                {{ errores.direccion[0] }}
                            </p>

                        </div>

                        <!-- GUARDAR CAMBIOS -->
                        <button
                            type="submit"
                            :disabled="guardando"
                            class="flex w-full items-center
                                   justify-center gap-2 rounded-lg
                                   bg-pink-600 px-5 py-3 font-medium
                                   text-white hover:bg-pink-700
                                   disabled:opacity-50 sm:w-auto"
                        >

                            <LoaderCircle
                                v-if="guardando"
                                :size="18"
                                class="animate-spin"
                            />

                            <Save v-else :size="18" />

                            {{ guardando ? 'Guardando...' : 'Guardar cambios' }}

                        </button>

                    </form>

                </template>

            </section>

            <p class="text-xs text-center text-gray-400 mt-7">
                Tienda Yoly · Tu tienda de confianza
            </p>

        </div>

    </main>
</template>
