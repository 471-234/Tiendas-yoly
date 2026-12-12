
<script setup>
import {ref as valorMarca,onMounted as montarMarca} from 'vue'
import apiMarca from '../Services/auth.js'
const marcaLocal=valorMarca({nombre:'Tienda Yoly',logo:'/imagenes/logo-yoly.png',eslogan:'Moda y mucho más'})
montarMarca(async()=>{
 try{marcaLocal.value=(await apiMarca.get('/negocio')).data}catch{ /* Mantener la marca original sin bloquear el formulario */ }
})

import { ref, computed, onBeforeUnmount } from 'vue';
import { usuario, token } from '../Services/auth.js';
import { crearPedido } from '../Services/pedidos.js';

import {
    X,
    ShoppingBag,
    CheckCircle,
    Send,
    ImagePlus,
    Trash2
} from 'lucide-vue-next';

const emit = defineEmits(['cerrar']);

const cliente = ref({
    nombre: '',
    apellido: '',
    telefono: '',
    email: '',
    direccion: ''
});

const producto = ref({
    nombre_producto: '',
    descripcion: '',
    cantidad: 1,
    enlace_referencia: ''
});

const imagen = ref(null);
const vistaPrevia = ref(null);
const inputImagen = ref(null);
const errorImagen = ref('');

const guardando = ref(false);
const error = ref('');
const pedidoCreado = ref(null);

const registrado = computed(() =>
    !!token.value && usuario.value?.role === 'cliente'
);

// ABRIR SELECTOR DE IMÁGENES
const seleccionarImagen = () => {
    inputImagen.value?.click();
};

// VALIDAR Y MOSTRAR FOTOGRAFÍA
const cargarImagen = (event) => {

    const archivo = event.target.files?.[0];

    if (!archivo) return;

    errorImagen.value = '';

    const formatosPermitidos = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    if (!formatosPermitidos.includes(archivo.type)) {
        errorImagen.value =
            'Solo se permiten imágenes JPG, PNG o WEBP.';

        event.target.value = '';
        return;
    }

    if (archivo.size > 5 * 1024 * 1024) {
        errorImagen.value =
            'La fotografía no puede superar los 5 MB.';

        event.target.value = '';
        return;
    }

    if (vistaPrevia.value) {
        URL.revokeObjectURL(vistaPrevia.value);
    }

    imagen.value = archivo;
    vistaPrevia.value = URL.createObjectURL(archivo);
};

// ELIMINAR FOTOGRAFÍA
const eliminarImagen = () => {

    if (vistaPrevia.value) {
        URL.revokeObjectURL(vistaPrevia.value);
    }

    imagen.value = null;
    vistaPrevia.value = null;
    errorImagen.value = '';

    if (inputImagen.value) {
        inputImagen.value.value = '';
    }
};

// LIBERAR VISTA PREVIA
onBeforeUnmount(() => {

    if (vistaPrevia.value) {
        URL.revokeObjectURL(vistaPrevia.value);
    }
});

// REGISTRAR SOLICITUD PERSONALIZADA
const enviarSolicitud = async () => {

    if (guardando.value) return;

    error.value = '';

    if (errorImagen.value) {
        error.value =
            'Corregí el error de la fotografía antes de continuar.';
        return;
    }

    guardando.value = true;

    try {

        const datos = new FormData();

        datos.append(
            'tipo_pedido',
            'personalizado'
        );

        datos.append(
            'detalles[0][nombre_producto]',
            producto.value.nombre_producto
        );

        datos.append(
            'detalles[0][descripcion]',
            producto.value.descripcion
        );

        datos.append(
            'detalles[0][cantidad]',
            String(producto.value.cantidad)
        );

        if (producto.value.enlace_referencia.trim()) {

            datos.append(
                'detalles[0][enlace_referencia]',
                producto.value.enlace_referencia.trim()
            );
        }

        // ADJUNTAR FOTOGRAFÍA
        if (imagen.value) {

            datos.append(
                'detalles[0][referencia_imagen]',
                imagen.value
            );
        }

        // DATOS DEL CLIENTE INVITADO
        if (!registrado.value) {

            datos.append(
                'cliente[nombre]',
                cliente.value.nombre
            );

            datos.append(
                'cliente[apellido]',
                cliente.value.apellido
            );

            datos.append(
                'cliente[telefono]',
                cliente.value.telefono
            );

            datos.append(
                'cliente[direccion]',
                cliente.value.direccion
            );

            if (cliente.value.email.trim()) {

                datos.append(
                    'cliente[email]',
                    cliente.value.email.trim()
                );
            }
        }

        const respuesta = await crearPedido(datos);

        pedidoCreado.value = respuesta.pedido;

        eliminarImagen();

    } catch (err) {

        const errores = err.response?.data?.errors;

        error.value = errores
            ? Object.values(errores).flat().join(' ')
            : err.response?.data?.message ||
              'No se pudo registrar la solicitud.';

    } finally {

        guardando.value = false;
    }
};
</script>

<template>

    <Teleport to="body">

        <div
            class="fixed inset-0 z-[100] bg-black/50 flex items-center justify-center p-4"
        >

            <div
                role="dialog"
                aria-modal="true"
                aria-label="Pedido personalizado"
                class="especial bg-white rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-xl"
            >

                <!-- ENCABEZADO -->

                <div class="flex items-center justify-between p-5 border-b border-pink-100">

                    <div class="flex items-center gap-3">

                        <div class="bg-pink-100 p-3 rounded-xl">

                            <ShoppingBag
                                class="text-pink-600"
                            />

                        </div>

                        <div>

                            <h2 class="text-xl font-bold text-gray-800">
                                Pedido personalizado
                            </h2>

                            <p class="text-sm text-gray-500">
                                {{marcaLocal.nombre}}
                            </p>

                        </div>

                    </div>

                    <button
                        type="button"
                        aria-label="Cerrar formulario"
                        :disabled="guardando"
                        @click="emit('cerrar')"
                        class="p-2 text-gray-500 hover:bg-pink-50 rounded-full"
                    >

                        <X :size="24" />

                    </button>

                </div>

                <!-- SOLICITUD REGISTRADA -->

                <div
                    v-if="pedidoCreado"
                    class="p-8 text-center space-y-5"
                >

                    <CheckCircle
                        :size="65"
                        class="text-green-500 mx-auto"
                    />

                    <h2 class="text-2xl font-bold text-gray-800">
                        ¡Solicitud registrada!
                    </h2>

                    <p class="text-gray-600">
                        Revisaremos tu solicitud y prepararemos
                        una cotización para tu pedido.
                    </p>

                    <div class="bg-pink-50 rounded-xl p-5">

                        <p class="text-sm text-gray-500">
                            Tu código de seguimiento
                        </p>

                        <p class="text-2xl font-bold text-pink-600 mt-2">
                            {{ pedidoCreado.codigo_seguimiento }}
                        </p>

                    </div>

                    <div class="bg-yellow-50 text-yellow-700 rounded-xl p-4">

                        Estado: Pendiente de cotización

                    </div>

                    <p class="text-sm text-gray-500">
                        Guardá este código para consultar
                        el estado de tu solicitud.
                    </p>

                    <button
                        type="button"
                        @click="emit('cerrar')"
                        class="w-full bg-pink-500 hover:bg-pink-600 text-white py-3 rounded-xl font-semibold"
                    >

                        Continuar explorando

                    </button>

                </div>

                <!-- FORMULARIO -->

                <form
                    v-else
                    @submit.prevent="enviarSolicitud"
                    class="p-6 space-y-5"
                >

                    <div class="bg-pink-50 rounded-xl p-4">

                        <h3 class="font-semibold text-pink-700">
                            ¿No encontrás lo que buscás?
                        </h3>

                        <p class="text-sm text-gray-600 mt-2">
                            Describí el producto y te enviaremos una cotización.
                        </p>

                    </div>

                    <!-- DATOS DEL PRODUCTO -->

                    <h3 class="font-bold text-gray-800">
                        Información del producto
                    </h3>

                    <div>

                        <label for="especial-nombre_producto" class="block text-sm font-medium mb-2">
                            Nombre del producto *
                        </label>

                        <input
                            id="especial-nombre_producto" v-model="producto.nombre_producto"
                            required
                            maxlength="255"
                            placeholder="Ej. Vestido personalizado"
                            class="w-full border border-gray-300 rounded-xl p-3 outline-none focus:border-pink-500"
                        />

                    </div>

                    <div>

                        <label for="especial-descripcion" class="block text-sm font-medium mb-2">
                            Descripción *
                        </label>

                        <textarea
                            id="especial-descripcion" v-model="producto.descripcion"
                            required
                            maxlength="3000"
                            rows="4"
                            placeholder="Especificá el color, talla, estilo y demás características."
                            class="w-full border border-gray-300 rounded-xl p-3 outline-none focus:border-pink-500"
                        ></textarea>

                    </div>

                    <div>

                        <label for="especial-cantidad" class="block text-sm font-medium mb-2">
                            Cantidad *
                        </label>

                        <input
                            id="especial-cantidad" v-model.number="producto.cantidad"
                            type="number"
                            min="1"
                            step="1"
                            required
                            class="w-full border border-gray-300 rounded-xl p-3"
                        />

                    </div>

                    <!-- FOTOGRAFÍA DE REFERENCIA -->

                    <div>

                        <label class="block text-sm font-medium mb-2">
                            Fotografía de referencia (opcional)
                        </label>

                        <input
                            ref="inputImagen"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp"
                            class="hidden"
                            @change="cargarImagen"
                        />

                        <!-- SELECTOR DE FOTOGRAFÍA -->

                        <button
                            v-if="!vistaPrevia"
                            type="button"
                            :disabled="guardando"
                            @click="seleccionarImagen"
                            class="w-full border-2 border-dashed border-pink-300 rounded-2xl bg-pink-50/40 hover:bg-pink-50 p-8 flex flex-col items-center justify-center gap-3 transition cursor-pointer"
                        >

                            <ImagePlus
                                :size="38"
                                class="text-pink-500"
                            />

                            <span class="font-semibold text-pink-600">
                                Adjuntar fotografía
                            </span>

                            <span class="text-sm text-gray-500">
                                JPG, JPEG, PNG o WEBP
                            </span>

                            <span class="text-xs text-gray-400">
                                Tamaño máximo: 5 MB
                            </span>

                        </button>

                        <!-- VISTA PREVIA -->

                        <div
                            v-else
                            class="border border-pink-200 rounded-2xl p-4 bg-pink-50/40"
                        >

                            <img
                                :src="vistaPrevia"
                                alt="Fotografía de referencia"
                                class="w-full h-56 object-contain rounded-xl bg-white"
                            />

                            <p class="text-sm text-gray-600 mt-3 break-all">
                                {{ imagen?.name }}
                            </p>

                            <div class="flex flex-wrap gap-3 mt-4">

                                <button
                                    type="button"
                                    :disabled="guardando"
                                    @click="seleccionarImagen"
                                    class="flex-1 border border-pink-300 text-pink-600 rounded-xl py-2 px-3 flex items-center justify-center gap-2 hover:bg-pink-100"
                                >

                                    <ImagePlus :size="18" />

                                    Cambiar fotografía

                                </button>

                                <button
                                    type="button"
                                    :disabled="guardando"
                                    @click="eliminarImagen"
                                    class="flex-1 border border-red-200 text-red-500 rounded-xl py-2 px-3 flex items-center justify-center gap-2 hover:bg-red-50"
                                >

                                    <Trash2 :size="18" />

                                    Eliminar

                                </button>

                            </div>

                        </div>

                        <!-- ERROR DE FOTOGRAFÍA -->

                        <div
                            v-if="errorImagen"
                            class="bg-red-50 text-red-600 rounded-xl p-3 mt-3 text-sm"
                        >

                            {{ errorImagen }}

                            <button
                                type="button"
                                @click="eliminarImagen"
                                class="block underline mt-2"
                            >
                                Continuar sin fotografía
                            </button>

                        </div>

                        <p class="text-xs text-gray-500 mt-2">
                            Adjuntá una fotografía del producto
                            que deseás solicitar para facilitar
                            la cotización.
                        </p>

                    </div>

                    <!-- ENLACE DE REFERENCIA -->

                    <div>

                        <label for="especial-enlace_referencia" class="block text-sm font-medium mb-2">
                            Enlace de referencia (opcional)
                        </label>

                        <input
                            id="especial-enlace_referencia" v-model="producto.enlace_referencia"
                            type="url"
                            maxlength="2000"
                            placeholder="https://..."
                            class="w-full border border-gray-300 rounded-xl p-3"
                        />

                        <p class="text-xs text-gray-500 mt-2">
                            Podés agregar un enlace de referencia
                            del producto que deseás solicitar.
                        </p>

                    </div>

                    <!-- DATOS DEL CLIENTE INVITADO -->

                    <div
                        v-if="!registrado"
                        class="space-y-4 border-t border-pink-100 pt-5"
                    >

                        <h3 class="font-bold text-gray-800">
                            Datos del cliente invitado
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                            <input
                                v-model="cliente.nombre"
                                required
                                maxlength="255"
                                placeholder="Nombre *"
                                class="w-full border border-gray-300 rounded-xl p-3"
                            />

                            <input
                                v-model="cliente.apellido"
                                required
                                maxlength="255"
                                placeholder="Apellido *"
                                class="w-full border border-gray-300 rounded-xl p-3"
                            />

                        </div>

                        <input
                            v-model="cliente.telefono"
                            type="tel"
                            required
                            maxlength="30"
                            placeholder="Teléfono *"
                            class="w-full border border-gray-300 rounded-xl p-3"
                        />

                        <input
                            v-model="cliente.email"
                            type="email"
                            maxlength="255"
                            placeholder="Correo electrónico (opcional)"
                            class="w-full border border-gray-300 rounded-xl p-3"
                        />

                        <textarea
                            v-model="cliente.direccion"
                            required
                            rows="2"
                            placeholder="Dirección *"
                            class="w-full border border-gray-300 rounded-xl p-3"
                        ></textarea>

                    </div>

                    <div
                        v-else
                        class="bg-pink-50 rounded-xl p-4 text-sm text-gray-600"
                    >

                        La solicitud se registrará con los
                        datos de tu cuenta.

                    </div>

                    <!-- INFORMACIÓN DE COTIZACIÓN -->

                    <div class="bg-purple-50 rounded-xl p-4">

                        <h3 class="font-semibold text-purple-700">
                            Información importante
                        </h3>

                        <p class="text-sm text-gray-600 mt-2">
                            Enviar la solicitud es gratis. Si aceptás la cotización, deberás pagar un anticipo del 50 %.
                        </p>

                    </div>

                    <!-- MENSAJES DE ERROR -->

                    <div
                        v-if="error"
                        role="alert"
                        class="bg-red-50 text-red-600 rounded-xl p-4"
                    >

                        {{ error }}

                    </div>

                    <!-- BOTÓN DE ENVÍO -->

                    <button
                        type="submit"
                        :disabled="guardando"
                        class="w-full bg-pink-500 hover:bg-pink-600 text-white py-4 rounded-xl font-semibold flex items-center justify-center gap-2 disabled:opacity-50"
                    >

                        <Send :size="19" />

                        {{ guardando
                            ? 'Enviando solicitud...'
                            : 'Solicitar cotización'
                        }}

                    </button>

                </form>

            </div>

        </div>

    </Teleport>

</template>

<style scoped>
.especial{background:#fff7fb;color:#51213b;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:#cf91b0 transparent;overflow-wrap:anywhere}
.especial>div:first-child{position:sticky;top:0;z-index:5;background:#fce7f1;border-color:#efc8dc}
.especial h2{font:bold 23px Georgia;color:#62203e}
.especial button{min-height:44px}
.especial button[aria-label]{min-width:44px;color:#8a164a}
.especial form>div.bg-pink-50{background:#f2e9fc}
.especial form>div.bg-purple-50{background:#f9e3ef}
.especial form>h3{color:#60213c;font:bold 20px Georgia}
.especial input:not([type=file]),.especial textarea{font-size:16px;min-width:0;border:1px solid #dfb8cb;background:#fff1f7;border-radius:13px}
.especial input:focus,.especial textarea:focus{outline:2px solid #a0134d;outline-offset:2px}
.especial button[type=submit]{background:#98114a}
.especial button.border-dashed{background:#fae7f2;border-color:#bd6794;color:#8b1949}
@media(max-width:640px){
.especial{max-height:94dvh}
.especial>div:first-child{padding:10px 12px}
.especial>div:first-child>div{gap:8px}
.especial h2{font-size:20px}
.especial form{padding:16px 15px calc(20px + env(safe-area-inset-bottom))}
.especial form .grid{grid-template-columns:minmax(0,1fr)}
}
</style>
