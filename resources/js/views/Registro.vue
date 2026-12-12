<script setup>
import {ref as valorMarca,onMounted as montarMarca} from 'vue'
import apiMarca from '../Services/auth.js'
const marcaLocal=valorMarca({nombre:'Tienda Yoly',logo:'/imagenes/logo-yoly.png',eslogan:'Moda y mucho más'})
montarMarca(async()=>{
 try{marcaLocal.value=(await apiMarca.get('/negocio')).data}catch{ /* Mantener la marca original sin bloquear el formulario */ }
})

import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';

import {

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
    <main class="acceso min-h-screen flex items-center justify-center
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

            <img class="logo" :src="marcaLocal.logo" :alt="marcaLocal.nombre"/>
            <h1 class="text-3xl font-bold text-center text-gray-800">
                Creá tu cuenta
            </h1>

            <p class="text-center text-gray-500 mt-2 mb-6">
                Formá parte de {{marcaLocal.nombre}}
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
                class="registro space-y-4"
            >

                <div v-for="campo in campos" :key="campo.nombre">

                    <label :for="campo.nombre" class="block text-sm font-medium
                                  text-gray-700 mb-2">
                        {{ campo.label }}
                    </label>

                    <input
                        :id="campo.nombre" :autocomplete="({name:'given-name',apellido:'family-name',email:'email',telefono:'tel',direccion:'street-address'})[campo.nombre]"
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
                    <label for="password" class="block text-sm font-medium
                                  text-gray-700 mb-2">
                        Contraseña
                    </label>

                    <div class="flex items-center border
                                border-gray-200 rounded-xl px-3">

                        <input
                            id="password" v-model="formulario.password"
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
                    <label for="password_confirmation" class="block text-sm font-medium
                                  text-gray-700 mb-2">
                        Confirmar contraseña
                    </label>

                    <input
                        id="password_confirmation" v-model="formulario.password_confirmation"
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
                ¿Ya tenés cuenta?

                <RouterLink
                    to="/login"
                    class="text-pink-600 font-semibold"
                >
                    Iniciá sesión
                </RouterLink>
            </p>

        </section>
    </main>
</template>

<style scoped>
.acceso{background:linear-gradient(150deg,#fce6ef,#fff6fa 42%,#efe8fc);color:#52203b;padding:clamp(12px,4vw,32px);min-height:100dvh}
.acceso section{background:#fff8fb;border:1px solid #efd5e2;box-shadow:0 12px 35px #75214910;padding:clamp(17px,5vw,30px)}
.acceso section>a{color:#901349;font-weight:600;min-height:42px;margin-bottom:6px;width:fit-content}
.acceso .logo{width:min(210px,75%);height:72px;object-fit:contain;margin:0 auto 12px}
.acceso h1{font:bold clamp(27px,6vw,33px)/1.15 Georgia,serif;color:#5a1b37}
.acceso h1+p{margin:8px 0 22px;color:#705163}
.acceso label{color:#512039;font-weight:600;margin-bottom:6px}
.acceso input,.acceso form .flex.border{background:#fdf0f6;border-color:#dfb7cb;border-radius:13px}
.acceso input{font-size:16px;min-width:0;color:#462032;min-height:46px}
.acceso input:-webkit-autofill{-webkit-box-shadow:0 0 0 100px #fdf0f6 inset;-webkit-text-fill-color:#462032}
.acceso input.border:focus,.acceso form .flex.border:focus-within{outline:2px solid #a21354;outline-offset:2px}
.acceso form svg{flex:none}
.acceso form button[type=button]{color:#92164b;min-width:42px;min-height:44px;display:grid;place-items:center}
.acceso button[type=submit]{background:#98114a;min-height:48px;border-radius:14px}
.acceso button[type=submit]:hover{background:#80103f}
.acceso a.text-pink-600,.acceso .text-pink-400{color:#921449}
.acceso .text-gray-400,.acceso .text-gray-500{color:#705062}
.acceso a.border{background:#f2eafa;border-color:#dfd0f1}
.acceso .registro{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.acceso .registro>*{margin:0;grid-column:1/-1;min-width:0}
@media(min-width:370px){.acceso .registro>div:nth-child(-n+2){grid-column:auto}}
@media(max-width:480px){.acceso .logo{height:60px}.acceso section{border-radius:21px}.acceso form{gap:12px}}
</style>
