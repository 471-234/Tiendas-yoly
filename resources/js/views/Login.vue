
<script setup>
import {ref as valorMarca,onMounted as montarMarca} from 'vue'
import apiMarca from '../Services/auth.js'
const marcaLocal=valorMarca({nombre:'Tienda Yoly',logo:'/imagenes/logo-yoly.png',eslogan:'Moda y mucho más'})
montarMarca(async()=>{
 try{marcaLocal.value=(await apiMarca.get('/negocio')).data}catch{ /* Mantener la marca original sin bloquear el formulario */ }
})

import { ref } from 'vue';
import { useRouter } from 'vue-router';

import {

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
    <main class="acceso min-h-screen flex items-center justify-center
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
            <img class="logo" :src="marcaLocal.logo" :alt="marcaLocal.nombre"/>
            <h1 class="text-3xl font-bold text-center text-gray-800">
                Iniciá sesión
            </h1>

            <p class="text-center text-gray-500 mt-2 mb-8">
                Ingresá para consultar tus pedidos y pagos.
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
                ¿Todavía no tenés cuenta?

                <RouterLink
                    to="/registro"
                    class="text-pink-600 font-semibold hover:underline"
                >
                    Registrate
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
                {{marcaLocal.eslogan}}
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
