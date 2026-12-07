<script setup>
import { ref, computed, watch } from 'vue';
import { usuario, token } from '../Services/auth.js';
import { crearPedido } from '../Services/pedidos.js';
import { ShoppingCart, Trash2, X } from 'lucide-vue-next';

const props = defineProps({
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

const confirmarPedido = async () => {
    error.value = '';

    if (!props.items.length || guardando.value) return;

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

        const respuesta = await crearPedido(datos);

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

            <div class="bg-white w-full max-w-lg h-full overflow-y-auto p-6 shadow-xl">

                <div class="flex items-center justify-between border-b pb-4">
                    <h2 class="text-xl font-bold text-pink-600 flex gap-2 items-center">
                        <ShoppingCart />
                        Mi carrito
                    </h2>

                    <button
                        :disabled="guardando"
                        @click="emit('cerrar')"
                    >
                        <X />
                    </button>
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
                            Total: L {{ Number(pedidoCreado.total).toFixed(2) }}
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
                <div v-else-if="!items.length"
                    class="text-center py-16 text-gray-500">

                    <ShoppingCart class="mx-auto mb-4" :size="48" />

                    Tu carrito está vacío.

                </div>

                <template v-else>

                    <!-- PRODUCTOS -->
                    <div
                        v-for="item in items"
                        :key="item.id"
                        class="border-b py-4"
                    >
                        <div class="flex justify-between">
                            <div>
                                <h3 class="font-semibold">
                                    {{ item.nombre }}
                                </h3>

                                <p class="text-pink-600">
                                    L {{ Number(item.precio).toFixed(2) }}
                                </p>
                            </div>

                            <button
                                :disabled="guardando"
                                @click="emit('eliminar', item.id)"
                                class="text-red-500"
                            >
                                <Trash2 :size="19" />
                            </button>
                        </div>

                        <div class="flex justify-between items-center mt-3">

                            <div class="flex items-center gap-3">

                                <button
                                    :disabled="guardando || item.unidades <= 1"
                                    @click="emit('cantidad', item.id, -1)"
                                    class="border rounded-lg px-3 py-1"
                                >
                                    -
                                </button>

                                {{ item.unidades }}

                                <button
                                    :disabled="guardando || item.unidades >= Number(item.cantidad)"
                                    @click="emit('cantidad', item.id, 1)"
                                    class="border rounded-lg px-3 py-1"
                                >
                                    +
                                </button>

                            </div>

                            <span class="font-semibold">
                                L {{ (item.precio * item.unidades).toFixed(2) }}
                            </span>

                        </div>
                    </div>

                    <!-- TOTAL -->
                    <div class="flex justify-between text-xl font-bold py-5">
                        <span>Total</span>
                        <span class="text-pink-600">
                            L {{ total.toFixed(2) }}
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
                            :disabled="guardando"
                            class="w-full bg-pink-500 hover:bg-pink-600 text-white font-semibold py-3 rounded-xl mt-5 disabled:opacity-50"
                        >
                            {{ guardando ? 'Registrando pedido...' : 'Confirmar pedido' }}
                        </button>

                    </form>

                </template>

            </div>
        </div>
    </Teleport>
</template>
