<script setup>
import { ref, computed, watch } from 'vue';
import { usuario, token } from '../Services/auth.js';
import { crearPedido } from '../Services/pedidos.js';
import { ShoppingCart, Trash2, X } from 'lucide-vue-next';

function fotoBolsa(item){
 const lista=item.imagenes||[]
 const foto=lista.find(x=>x.es_principal===true||x.es_principal===1)||lista[0]
 return foto?.ruta_imagen?'/storage/'+foto.ruta_imagen:null
}
const props = defineProps({
    comprar: Function, ocupado:Boolean, fallo:String, aviso:String,
    items: {
        type: Array,
        required: true
    }
    
});

watch(
    () => props.items,
    (productos) => {
        console.log('Productos recibidos en el carrito:', productos);
        console.log('Cantidad de productos:', productos.length);
    },
    {
        immediate: true,
        deep: true
    }
);

const emit = defineEmits([
    'actualizar',
    'catalogo',
    'cerrar',
    'eliminar',
    'cantidad',
    'completado'
]);

const cliente = ref({
    nombre: '',
    apellido: '',
    telefono: '',
    email: '',
    direccion: ''
});

const guardando = ref(false);
const error = ref('');
const pedidoCreado = ref(null);

const total = computed(() =>
    props.items.reduce(
        (suma, item) =>
            suma + Number(item.precio) * item.unidades,
        0
    )
);

const registrado = computed(() =>
    !!token.value && usuario.value?.role === 'cliente'
);

watch(()=>props.ocupado, v=>{if(v&&!guardando.value)error.value=''})
const confirmarPedido = async () => {
    error.value = '';

    if (!props.items.length || guardando.value || props.ocupado || props.fallo) return;

    guardando.value = true;

    try {
        const datos = {
            tipo_pedido: 'normal',
            detalles: props.items.map(item => ({
                producto_id: item.id,
                cantidad: item.unidades
            }))
        };

        if (!registrado.value) {
            datos.cliente = {
                ...cliente.value,
                email: cliente.value.email || null
            };
        }

        const respuesta = registrado.value ? await props.comprar() : await crearPedido(datos);

        pedidoCreado.value = respuesta.pedido;

        emit('completado');

    } catch (err) {
        const errores = err.response?.data?.errors;

        error.value = errores
            ? Object.values(errores).flat().join(' ')
            : err.response?.data?.message ||
              'No se pudo registrar el pedido.';
    } finally {
        guardando.value = false;
    }
};
</script>

<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-[100] bg-black/40 flex justify-end">

            <div role="dialog" aria-modal="true" aria-label="Mi carrito" class="bolsa-yoly bg-white w-full max-w-lg h-full overflow-y-auto p-6 shadow-xl">

                <div class="flex items-center justify-between border-b pb-4">
                    <h2 class="text-xl font-bold text-pink-600 flex gap-2 items-center">
                        <ShoppingCart />
                        Mi carrito
                    </h2>

                    <button
                        :disabled="guardando"
                        aria-label="Cerrar carrito" @click="emit('cerrar')"
                    >
                        <X />
                    </button>
                </div>

                <div v-if="!pedidoCreado" class="pt-3 text-sm text-pink-900" role="status">
                    <p v-if="ocupado">Sincronizando carrito…</p>
                    <p v-else-if="fallo">{{fallo}} <button type="button" class="underline" @click="emit('actualizar')">Actualizar carrito</button></p>
                    <p v-else-if="aviso">{{aviso}}</p>
                </div>
                <!-- PEDIDO REGISTRADO -->
                <div v-if="pedidoCreado" class="mt-6 space-y-4">

                    <div class="bg-green-50 text-green-700 rounded-xl p-5">
                        <h3 class="font-bold">
                            ¡Pedido registrado correctamente!
                        </h3>

                        <p class="mt-2">
                            Guardá tu código de seguimiento.
                        </p>

                        <p class="text-2xl font-bold mt-3">
                            {{ pedidoCreado.codigo_seguimiento }}
                        </p>

                        <p class="mt-3">
                            Total: L {{ Number(pedidoCreado.total).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}) }}
                        </p>
                    </div>

                    <button
                        @click="emit('cerrar')"
                        class="w-full bg-pink-500 text-white rounded-xl py-3"
                    >
                        Continuar comprando
                    </button>

                </div>

                <!-- CARRITO VACÍO -->
                <div v-else-if="!items.length && (ocupado || fallo)"></div>
                <div v-else-if="!items.length"
                    class="vacia text-center py-16 text-gray-500">

                    <ShoppingCart class="mx-auto mb-4" :size="48" />

                    <h3>Tu carrito está vacío</h3>
                    <p>Explorá el catálogo y agregá lo que te guste.</p>
                    <button type="button" @click="emit('catalogo')">Ver catálogo</button>

                </div>

                <template v-else>

                    <!-- PRODUCTOS -->
                    <div
                        v-for="item in items"
                        :key="item.id"
                        class="articulo border-b py-4"
                    >
                        <div class="flex justify-between fila-bolsa">
                            <img v-if="fotoBolsa(item)" :src="fotoBolsa(item)" alt="" @error="$event.target.hidden=true"/>
                            <div>
                                <h3 class="font-semibold">
                                    {{ item.nombre }}
                                </h3>

                                <p class="text-pink-600">
                                    L {{ Number(item.precio).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}) }}
                                </p>
                            </div>

                            <button
                                :disabled="guardando || ocupado || !!fallo"
                                aria-label="Eliminar producto" @click="emit('eliminar', item.id)"
                                class="text-red-500"
                            >
                                <Trash2 :size="19" />
                            </button>
                        </div>

                        <div class="flex justify-between items-center mt-3">

                            <div class="flex items-center gap-3">

                                <button
                                    :disabled="guardando || ocupado || !!fallo || item.unidades <= 1"
                                    aria-label="Restar una unidad" @click="emit('cantidad', item.id, -1)"
                                    class="border rounded-lg px-3 py-1"
                                >
                                    -
                                </button>

                                {{ item.unidades }}

                                <button
                                    :disabled="guardando || ocupado || !!fallo || item.unidades >= Number(item.cantidad)"
                                    aria-label="Sumar una unidad" @click="emit('cantidad', item.id, 1)"
                                    class="border rounded-lg px-3 py-1"
                                >
                                    +
                                </button>

                            </div>

                            <span class="font-semibold">
                                L {{ (item.precio * item.unidades).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}) }}
                            </span>

                        </div>
                    </div>

                    <!-- TOTAL -->
                    <div class="resumen-bolsa flex justify-between text-xl font-bold py-5">
                        <span>Total</span>
                        <span class="text-pink-600">
                            L {{ total.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}) }}
                        </span>
                    </div>

                    <!-- FORMULARIO -->
                    <form @submit.prevent="confirmarPedido">

                        <div v-if="!registrado" class="space-y-3">

                            <h3 class="font-semibold">
                                Datos del cliente invitado
                            </h3>

                            <input
                                v-model="cliente.nombre"
                                placeholder="Nombre"
                                required
                                class="w-full border rounded-lg p-3"
                            />

                            <input
                                v-model="cliente.apellido"
                                placeholder="Apellido"
                                required
                                class="w-full border rounded-lg p-3"
                            />

                            <input
                                v-model="cliente.telefono"
                                type="tel"
                                placeholder="Teléfono"
                                required
                                class="w-full border rounded-lg p-3"
                            />

                            <input
                                v-model="cliente.email"
                                type="email"
                                placeholder="Correo electrónico (opcional)"
                                class="w-full border rounded-lg p-3"
                            />

                            <textarea
                                v-model="cliente.direccion"
                                placeholder="Dirección"
                                required
                                class="w-full border rounded-lg p-3"
                            />

                        </div>

                        <div v-else class="bg-pink-50 p-4 rounded-xl">
                            El pedido se registrará con los datos de tu cuenta.
                        </div>

                        <div v-if="error"
                            class="bg-red-50 text-red-600 p-3 rounded-lg mt-4">
                            {{ error }}
                        </div>

                        <button
                            type="submit"
                            :disabled="guardando || ocupado || !!fallo"
                            class="w-full bg-pink-500 hover:bg-pink-600 text-white font-semibold py-3 rounded-xl mt-5 disabled:opacity-50"
                        >
                            {{ guardando ? 'Registrando pedido...' : 'Confirmar pedido' }}
                        </button>

                    </form>
                    <button type="button" class="seguir" :disabled="guardando || ocupado || !!fallo" @click="emit('catalogo')">Seguir comprando</button>

                </template>

            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.bolsa-yoly{overscroll-behavior:contain;overflow-wrap:anywhere;scrollbar-width:thin;scrollbar-color:#ca8da9 transparent}
.vacia{margin:24px auto;padding:36px 16px;border-radius:20px;background:#f1eafb;color:#60405b}
.vacia svg{color:#9b1650;background:#fbdbe9;border-radius:50%;padding:16px;width:76px;height:76px}
.vacia h3{font:bold 23px Georgia;color:#5b1d3a;margin-bottom:8px}
.vacia button{background:#98104b;border-radius:14px;color:white;font-weight:600;margin-top:22px;padding:13px 25px}
@media(max-width:767px){
 .bolsa-yoly{background:#fff6fa;color:#512138;padding:0 16px calc(22px + env(safe-area-inset-bottom))}
 .bolsa-yoly>div:first-child{position:sticky;top:0;background:#fff6fa;padding:12px 0;border-color:#ebcddd;z-index:2}
 .bolsa-yoly h2{font:bold 24px Georgia;color:#69203e}
 .bolsa-yoly button{min-width:44px;min-height:44px;display:inline-flex;align-items:center;justify-content:center}
 .bolsa-yoly button:disabled{opacity:.45}
 .articulo{margin:14px 0;background:#fce7f1;border-radius:16px;border:1px solid #efcfdf;padding:14px}
 .articulo>div{align-items:center;gap:6px}
 .articulo>div:last-child{flex-wrap:wrap}
 .articulo button.border{background:#fff8fc;border-color:#e3b2cc}
 .bolsa-yoly input,.bolsa-yoly textarea{background:#fffafd;border-color:#ddb5c9;font-size:16px}
 .bolsa-yoly .bg-pink-500{background:#98104b}
}
.fila-bolsa{gap:10px;align-items:center}
.fila-bolsa img{width:58px;height:62px;object-fit:cover;border-radius:12px;flex:none}
.fila-bolsa>div{flex:1;min-width:0}
.bolsa-yoly .seguir{width:100%;min-height:46px;color:#921448;border-radius:13px;background:#fbe4ef;font-weight:600;margin-top:10px}
@media(min-width:768px){
 .bolsa-yoly{background:#fff6fa;color:#50213a}
 .bolsa-yoly>div:first-child{position:sticky;top:-24px;background:#fff6fa;z-index:2;padding:18px 0;margin-top:-24px;border-color:#eac9da}
 .bolsa-yoly h2{font:bold 26px Georgia,serif;color:#651c40}
 .bolsa-yoly h2 svg,.bolsa-yoly .text-pink-600{color:#95144d}
 .bolsa-yoly .articulo{background:#fce8f2;border:1px solid #f0d1e0;border-radius:18px;margin:14px 0;padding:17px}
 .bolsa-yoly .fila-bolsa img{width:70px;height:76px;border-radius:14px}
 .bolsa-yoly .articulo button{display:grid;place-items:center;min-width:38px;min-height:38px;color:#94154b}
 .bolsa-yoly .articulo button.border{border-color:#e7b9d0;background:#fff7fb;border-radius:11px}
 .bolsa-yoly .articulo button:disabled{opacity:.45}
 .bolsa-yoly .articulo button:enabled:hover,.bolsa-yoly .seguir:hover{background:#f6d2e5}
 .bolsa-yoly .resumen-bolsa{padding:16px 18px;background:#f1e9fa;border-radius:16px;margin:16px 0;font-variant-numeric:tabular-nums;gap:8px;flex-wrap:wrap}
 .bolsa-yoly input,.bolsa-yoly textarea{background:#fffafd;border-color:#e0bad0}
 .bolsa-yoly .bg-pink-500{background:#99144e}
 .bolsa-yoly .bg-pink-500:enabled:hover{background:#80103f}
 .bolsa-yoly .seguir{min-height:48px}
}
</style>
