
<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';

import {
    ArrowLeft,
    ShoppingBag,
    Search,
    Eye,
    X,
    Package,
    CalendarDays,
    LoaderCircle,
    RefreshCw,
    CreditCard
} from 'lucide-vue-next';

import {
    listarPedidos,
    obtenerPedido,
    obtenerFinanzasPedido
} from '../Services/pedidos.js';

// VARIABLES
const pedidos = ref([]);
const busqueda = ref('');
const filtroEstado = ref('');
const cargando = ref(false);
const error = ref('');

const modalAbierto = ref(false);
const pedidoSeleccionado = ref(null);
const finanzas = ref(null);
const cargandoDetalle = ref(false);
const errorDetalle = ref('');
const errorFinanzas = ref('');

let solicitudDetalle = 0;

// ESTADOS DE LOS PEDIDOS
const estados = {
    pendiente_pago: 'Pendiente de pago',
    anticipo_recibido: 'Anticipo recibido',
    solicitado_proveedor: 'Solicitado al proveedor',
    recibido_tienda: 'Recibido en tienda',
    listo_entrega: 'Listo para entrega',
    entregado: 'Entregado',
    cancelado: 'Cancelado'
};

// MOSTRAR ESTADO
function nombreEstado(estado) {
    return estados[estado] || estado;
}

// COLORES DE LOS ESTADOS
function claseEstado(estado) {
    const colores = {
        pendiente_pago: 'bg-yellow-100 text-yellow-700',
        anticipo_recibido: 'bg-blue-100 text-blue-700',
        solicitado_proveedor: 'bg-purple-100 text-purple-700',
        recibido_tienda: 'bg-indigo-100 text-indigo-700',
        listo_entrega: 'bg-cyan-100 text-cyan-700',
        entregado: 'bg-green-100 text-green-700',
        cancelado: 'bg-red-100 text-red-700'
    };

    return colores[estado] || 'bg-gray-100 text-gray-600';
}

// FORMATO DE MONEDA
function moneda(valor) {
    return new Intl.NumberFormat('es-HN', {
        style: 'currency',
        currency: 'HNL'
    }).format(Number(valor || 0));
}

// FORMATO DE FECHA
function fecha(valor) {
    if (!valor) return 'Por definir';

    const partes = valor.slice(0, 10).split('-');

    return `${partes[2]}/${partes[1]}/${partes[0]}`;
}

// TIPO DE PEDIDO
function tipoPedido(tipo) {
    return tipo === 'personalizado'
        ? 'Personalizado'
        : 'Normal';
}

// CONSULTAR LOS PEDIDOS DEL CLIENTE
async function cargarPedidos() {
    cargando.value = true;
    error.value = '';

    try {
        const respuesta = await listarPedidos();

        pedidos.value = Array.isArray(respuesta)
            ? respuesta
            : respuesta.data || [];

    } catch (e) {
        error.value =
            e.response?.data?.message ||
            'No se pudieron cargar tus pedidos.';
    } finally {
        cargando.value = false;
    }
}

// BUSCAR Y FILTRAR PEDIDOS
const pedidosFiltrados = computed(() => {
    const texto = busqueda.value.trim().toLowerCase();

    return pedidos.value.filter(pedido => {
        const coincideBusqueda =
            !texto ||
            String(pedido.id).includes(texto) ||
            String(pedido.codigo_seguimiento || '')
                .toLowerCase()
                .includes(texto);

        const coincideEstado =
            !filtroEstado.value ||
            pedido.estado === filtroEstado.value;

        return coincideBusqueda && coincideEstado;
    });
});

// CONTADORES
const totalPedidos = computed(() => pedidos.value.length);

const pedidosActivos = computed(() =>
    pedidos.value.filter(p =>
        !['entregado', 'cancelado'].includes(p.estado)
    ).length
);

const pedidosEntregados = computed(() =>
    pedidos.value.filter(p =>
        p.estado === 'entregado'
    ).length
);

// INFORMACIÓN FINANCIERA
const totalPagado = computed(() => {
    if (finanzas.value?.total_pagado != null) return Number(finanzas.value.total_pagado);
    const pagos = finanzas.value?.pagos ??
        pedidoSeleccionado.value?.pagos ?? [];

    return pagos
        .filter(p => p.estado === 'confirmado')
        .reduce((total, p) => total + Number(p.monto || 0), 0);
});

const saldoPendiente = computed(() => {
    if (finanzas.value?.saldo_pendiente != null) return Number(finanzas.value.saldo_pendiente);
    return Math.max(
        0,
        Number(pedidoSeleccionado.value?.total || 0)
        - totalPagado.value
    );
});

const cuotasPedido = computed(() =>
    finanzas.value?.cuotas ??
    pedidoSeleccionado.value?.cuotas ?? []
);

const pagosPedido = computed(() =>
    finanzas.value?.pagos ??
    pedidoSeleccionado.value?.pagos ?? []
);

// CONSULTAR DETALLES DE UN PEDIDO
async function verPedido(pedido) {
    const solicitud = ++solicitudDetalle;

    modalAbierto.value = true;
    pedidoSeleccionado.value = null;
    finanzas.value = null;
    errorDetalle.value = '';
    errorFinanzas.value = '';
    cargandoDetalle.value = true;

    try {
        const resultados = await Promise.allSettled([
            obtenerPedido(pedido.id),
            obtenerFinanzasPedido(pedido.id)
        ]);

        if (solicitud !== solicitudDetalle) return;

        if (resultados[0].status === 'fulfilled') {
            const respuesta = resultados[0].value;

            pedidoSeleccionado.value =
                respuesta.pedido ??
                respuesta.data ??
                respuesta;
        } else {
            errorDetalle.value =
                resultados[0].reason?.response?.data?.message ||
                'No se pudo consultar el pedido.';
        }

        if (resultados[1].status === 'fulfilled') {
            const respuesta = resultados[1].value;

            finanzas.value = respuesta.pedido;
            if (!finanzas.value) {
                errorFinanzas.value = 'La respuesta financiera no contiene los datos del pedido.';
            }
        } else {
            errorFinanzas.value =
                'No se pudo cargar el resumen financiero.';
        }

    } finally {
        if (solicitud === solicitudDetalle) {
            cargandoDetalle.value = false;
        }
    }
}

// CERRAR VENTANA DE DETALLES
function cerrarModal() {
    solicitudDetalle++;

    modalAbierto.value = false;
    pedidoSeleccionado.value = null;
    finanzas.value = null;
    cargandoDetalle.value = false;
    errorDetalle.value = '';
    errorFinanzas.value = '';
}

// CARGAR AL INGRESAR A LA PÁGINA
onMounted(cargarPedidos);
</script>

<template>
    <div class="min-h-screen bg-pink-50">

        <!-- ENCABEZADO -->
        <header class="bg-white border-b border-pink-100 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 py-5
                        flex items-center justify-between">

                <RouterLink
                    to="/tienda"
                    class="flex items-center gap-2 text-pink-600
                           font-medium hover:text-pink-800"
                >
                    <ArrowLeft :size="20" />
                    Volver a la tienda
                </RouterLink>

                <span class="font-bold text-xl text-pink-600">
                    Tienda Yoly
                </span>

            </div>
        </header>

        <main class="max-w-7xl mx-auto px-4 py-8">

            <!-- TÍTULO -->
            <div class="flex flex-wrap items-center
                        justify-between gap-4 mb-8">

                <div>
                    <h1 class="text-3xl font-bold text-gray-800
                               flex items-center gap-3">
                        <ShoppingBag class="text-pink-500" />
                        Mis pedidos
                    </h1>

                    <p class="text-gray-500 mt-2">
                        Consultá el historial y estado de tus compras.
                    </p>
                </div>

                <button
                    @click="cargarPedidos"
                    :disabled="cargando"
                    class="flex items-center gap-2 bg-white
                           border border-pink-200 text-pink-600
                           px-4 py-2 rounded-xl hover:bg-pink-100
                           disabled:opacity-50"
                >
                    <RefreshCw
                        :size="18"
                        :class="{ 'animate-spin': cargando }"
                    />
                    Actualizar
                </button>

            </div>

            <!-- TARJETAS DE RESUMEN -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">

                <div class="bg-white rounded-2xl p-5
                            border border-pink-100 shadow-sm">
                    <p class="text-gray-500 text-sm">
                        Total de pedidos
                    </p>
                    <p class="text-3xl font-bold text-pink-600 mt-2">
                        {{ totalPedidos }}
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-5
                            border border-pink-100 shadow-sm">
                    <p class="text-gray-500 text-sm">
                        Pedidos activos
                    </p>
                    <p class="text-3xl font-bold text-blue-600 mt-2">
                        {{ pedidosActivos }}
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-5
                            border border-pink-100 shadow-sm">
                    <p class="text-gray-500 text-sm">
                        Pedidos entregados
                    </p>
                    <p class="text-3xl font-bold text-green-600 mt-2">
                        {{ pedidosEntregados }}
                    </p>
                </div>

            </div>

            <!-- BUSCADOR Y FILTROS -->
            <div class="bg-white rounded-2xl p-4 mb-6
                        border border-pink-100
                        flex flex-col md:flex-row gap-4">

                <div class="relative flex-1">
                    <Search
                        :size="20"
                        class="absolute left-3 top-3 text-gray-400"
                    />

                    <input
                        v-model="busqueda"
                        type="text"
                        placeholder="Buscar por código o número de pedido..."
                        class="w-full border border-gray-200 rounded-xl
                               pl-10 pr-4 py-3 outline-none
                               focus:border-pink-400"
                    />
                </div>

                <select
                    v-model="filtroEstado"
                    aria-label="Filtrar por estado"
                    class="border border-gray-200 rounded-xl
                           px-4 py-3 outline-none
                           focus:border-pink-400"
                >
                    <option value="">Todos los estados</option>

                    <option
                        v-for="(nombre, valor) in estados"
                        :key="valor"
                        :value="valor"
                    >
                        {{ nombre }}
                    </option>
                </select>

            </div>

            <!-- CARGANDO -->
            <div
                v-if="cargando"
                class="flex flex-col items-center py-16 text-pink-600"
            >
                <LoaderCircle :size="35" class="animate-spin mb-3" />
                Cargando tus pedidos...
            </div>

            <!-- ERROR -->
            <div
                v-else-if="error"
                class="bg-red-50 border border-red-200
                       text-red-600 p-4 rounded-xl"
            >
                {{ error }}
            </div>

            <!-- SIN PEDIDOS -->
            <div
                v-else-if="pedidosFiltrados.length === 0"
                class="bg-white rounded-2xl border border-pink-100
                       text-center py-16 px-4"
            >
                <ShoppingBag
                    :size="55"
                    class="mx-auto text-pink-300 mb-4"
                />

                <h2 class="text-xl font-semibold text-gray-700">
                    {{ pedidos.length === 0
                        ? 'Todavía no tenés pedidos'
                        : 'No encontramos pedidos' }}
                </h2>

                <p class="text-gray-500 mt-2 mb-6">
                    {{ pedidos.length === 0
                        ? 'Tus compras aparecerán aquí cuando realicés un pedido.'
                        : 'Probá con otro código o estado.' }}
                </p>

                <RouterLink
                    to="/tienda"
                    class="inline-block bg-pink-600 text-white
                           px-6 py-3 rounded-xl hover:bg-pink-700"
                >
                    Ir a la tienda
                </RouterLink>
            </div>

            <!-- LISTADO DE PEDIDOS -->
            <div
                v-else
                class="grid grid-cols-1 lg:grid-cols-2 gap-5"
            >
                <article
                    v-for="pedido in pedidosFiltrados"
                    :key="pedido.id"
                    class="bg-white rounded-2xl p-5
                           border border-pink-100 shadow-sm"
                >

                    <div class="flex flex-wrap items-center
                                justify-between gap-3 mb-4">

                        <h2 class="font-bold text-gray-800 text-lg">
                            Pedido #{{ pedido.id }}
                        </h2>

                        <span
                            :class="claseEstado(pedido.estado)"
                            class="px-3 py-1 rounded-full
                                   text-xs font-semibold"
                        >
                            {{ nombreEstado(pedido.estado) }}
                        </span>

                    </div>

                    <div class="space-y-3 text-sm text-gray-600">

                        <p class="flex items-center gap-2">
                            <Package :size="17" class="text-pink-500" />
                            Pedido {{ tipoPedido(pedido.tipo_pedido) }}
                        </p>

                        <p class="flex items-center gap-2">
                            <CalendarDays
                                :size="17"
                                class="text-pink-500"
                            />
                            Fecha del pedido:
                            {{ fecha(pedido.fecha_pedido) }}
                        </p>

                        <p>
                            <strong>Entrega prevista:</strong>
                            {{ fecha(pedido.fecha_entrega_prevista) }}
                        </p>

                        <p class="bg-pink-50 rounded-lg p-3 break-all">
                            Código:
                            <strong class="text-pink-700">
                                {{ pedido.codigo_seguimiento }}
                            </strong>
                        </p>

                    </div>

                    <div class="border-t border-gray-100 mt-5 pt-4
                                flex flex-wrap items-center
                                justify-between gap-3">

                        <div>
                            <p class="text-sm text-gray-500">
                                Total del pedido
                            </p>

                            <p class="text-xl font-bold text-pink-600">
                                {{ moneda(pedido.total) }}
                            </p>
                        </div>

                        <button
                            @click="verPedido(pedido)"
                            class="flex items-center gap-2
                                   bg-pink-100 text-pink-700
                                   px-4 py-2 rounded-xl
                                   hover:bg-pink-200"
                        >
                            <Eye :size="18" />
                            Ver detalles
                        </button>

                    </div>

                </article>
            </div>

        </main>

        <!-- MODAL DE DETALLES -->
        <Teleport to="body">

            <div
                v-if="modalAbierto"
                @click.self="cerrarModal"
                class="fixed inset-0 z-50 bg-black/50
                       flex items-center justify-center p-4"
            >

                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label="Detalles del pedido"
                    class="bg-white rounded-2xl w-full max-w-3xl
                           max-h-[90vh] overflow-y-auto shadow-xl"
                >

                    <!-- ENCABEZADO DEL MODAL -->
                    <div class="sticky top-0 bg-white z-10
                                border-b border-pink-100 p-5
                                flex justify-between items-center">

                        <h2 class="text-xl font-bold text-gray-800">
                            Detalles del pedido
                        </h2>

                        <button
                            @click="cerrarModal"
                            aria-label="Cerrar detalles"
                            class="text-gray-500 hover:text-pink-600"
                        >
                            <X :size="24" />
                        </button>

                    </div>

                    <div class="p-5">

                        <!-- CARGANDO DETALLES -->
                        <div
                            v-if="cargandoDetalle"
                            class="text-center py-12 text-pink-600"
                        >
                            <LoaderCircle
                                :size="30"
                                class="animate-spin mx-auto mb-3"
                            />
                            Cargando información...
                        </div>

                        <!-- ERROR DETALLES -->
                        <div
                            v-else-if="errorDetalle"
                            class="bg-red-50 text-red-600
                                   rounded-xl p-4"
                        >
                            {{ errorDetalle }}
                        </div>

                        <div v-else-if="pedidoSeleccionado">

                            <!-- INFORMACIÓN GENERAL -->
                            <div class="bg-pink-50 rounded-xl p-4 mb-6">

                                <div class="flex flex-wrap
                                            justify-between gap-3 mb-4">

                                    <h3 class="font-bold text-gray-800">
                                        Pedido #{{ pedidoSeleccionado.id }}
                                    </h3>

                                    <span
                                        :class="claseEstado(
                                            pedidoSeleccionado.estado
                                        )"
                                        class="px-3 py-1 rounded-full text-xs"
                                    >
                                        {{ nombreEstado(
                                            pedidoSeleccionado.estado
                                        ) }}
                                    </span>

                                </div>

                                <div class="grid grid-cols-1
                                            sm:grid-cols-2 gap-3
                                            text-sm text-gray-700">

                                    <p>
                                        <strong>Tipo:</strong>
                                        {{ tipoPedido(
                                            pedidoSeleccionado.tipo_pedido
                                        ) }}
                                    </p>

                                    <p>
                                        <strong>Fecha:</strong>
                                        {{ fecha(
                                            pedidoSeleccionado.fecha_pedido
                                        ) }}
                                    </p>

                                    <p>
                                        <strong>Entrega prevista:</strong>
                                        {{ fecha(
                                            pedidoSeleccionado.fecha_entrega_prevista
                                        ) }}
                                    </p>

                                    <p class="break-all">
                                        <strong>Código:</strong>
                                        {{ pedidoSeleccionado.codigo_seguimiento }}
                                    </p>

                                    <p
                                        v-if="pedidoSeleccionado.motivo_cancelacion"
                                        class="sm:col-span-2 text-red-600"
                                    >
                                        <strong>Motivo de cancelación:</strong>
                                        {{ pedidoSeleccionado.motivo_cancelacion }}
                                    </p>

                                </div>
                            </div>

                            <!-- PRODUCTOS -->
                            <h3 class="font-bold text-gray-800
                                       mb-3 flex items-center gap-2">
                                <Package
                                    :size="20"
                                    class="text-pink-500"
                                />
                                Productos del pedido
                            </h3>

                            <div
                                v-if="!pedidoSeleccionado.detalles?.length"
                                class="text-gray-500 text-sm mb-6"
                            >
                                No hay productos registrados.
                            </div>

                            <div v-else class="space-y-3 mb-6">

                                <div
                                    v-for="detalle in pedidoSeleccionado.detalles"
                                    :key="detalle.id"
                                    class="border border-gray-200
                                           rounded-xl p-4"
                                >
                                    <p class="font-semibold text-gray-800">
                                        {{ detalle.nombre_producto ||
                                           detalle.producto?.nombre ||
                                           'Producto solicitado' }}
                                    </p>

                                    <p class="text-sm text-gray-500 mt-1">
                                        {{ detalle.descripcion }}
                                    </p>

                                    <div class="flex flex-wrap
                                                justify-between gap-2
                                                mt-3 text-sm">

                                        <span>
                                            Cantidad: {{ detalle.cantidad }}
                                        </span>

                                        <span>
                                            Precio:
                                            {{ moneda(detalle.precio_unitario) }}
                                        </span>

                                        <strong class="text-pink-600">
                                            {{ moneda(detalle.subtotal) }}
                                        </strong>

                                    </div>
                                </div>

                            </div>

                            <!-- RESUMEN FINANCIERO -->
                            <h3 class="font-bold text-gray-800
                                       mb-3 flex items-center gap-2">
                                <CreditCard
                                    :size="20"
                                    class="text-pink-500"
                                />
                                Resumen financiero
                            </h3>

                            <p
                                v-if="errorFinanzas"
                                class="bg-yellow-50 text-yellow-700
                                       text-sm p-3 rounded-lg mb-3"
                            >
                                {{ errorFinanzas }}
                                Se muestra la información disponible del pedido.
                            </p>

                            <div class="grid grid-cols-2 gap-3 mb-6">

                                <div class="bg-gray-50 rounded-xl p-4">
                                    <p class="text-xs text-gray-500">
                                        Total
                                    </p>
                                    <p class="font-bold text-gray-800 mt-1">
                                        {{ moneda(pedidoSeleccionado.total) }}
                                    </p>
                                </div>

                                <div class="bg-blue-50 rounded-xl p-4">
                                    <p class="text-xs text-blue-600">
                                        Anticipo requerido
                                    </p>
                                    <p class="font-bold text-blue-700 mt-1">
                                        {{ moneda(
                                            pedidoSeleccionado.anticipo_requerido
                                        ) }}
                                    </p>
                                </div>

                                <div class="bg-green-50 rounded-xl p-4">
                                    <p class="text-xs text-green-600">
                                        Total pagado y confirmado
                                    </p>
                                    <p class="font-bold text-green-700 mt-1">
                                        {{ moneda(totalPagado) }}
                                    </p>
                                </div>

                                <div class="bg-pink-50 rounded-xl p-4">
                                    <p class="text-xs text-pink-600">
                                        {{ pedidoSeleccionado.estado === 'cancelado'
                                            ? 'Diferencia histórica'
                                            : 'Saldo pendiente' }}
                                    </p>
                                    <p class="font-bold text-pink-700 mt-1">
                                        {{ moneda(saldoPendiente) }}
                                    </p>
                                </div>

                            </div>

                            <p
                                v-if="pedidoSeleccionado.estado === 'cancelado'"
                                class="text-sm text-gray-500 mb-5"
                            >
                                Este pedido está cancelado. Los montos mostrados
                                corresponden a su historial y no representan
                                una nueva solicitud de pago.
                            </p>

                            <!-- CUOTAS -->
                            <h3 class="font-bold text-gray-800 mb-3">
                                Cuotas del pedido
                            </h3>

                            <p
                                v-if="cuotasPedido.length === 0"
                                class="text-sm text-gray-500 mb-6"
                            >
                                No hay cuotas registradas.
                            </p>

                            <div v-else class="overflow-x-auto mb-6">

                                <table class="w-full text-sm text-left">

                                    <thead class="bg-pink-50 text-gray-700">
                                        <tr>
                                            <th class="p-3">Cuota</th>
                                            <th class="p-3">Monto</th>
                                            <th class="p-3">Pagado</th>
                                            <th class="p-3">Saldo</th>
                                            <th class="p-3">Vencimiento</th>
                                            <th class="p-3">Estado</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <tr
                                            v-for="cuota in cuotasPedido"
                                            :key="cuota.id"
                                            class="border-b border-gray-100"
                                        >
                                            <td class="p-3">
                                                #{{ cuota.numero_cuota }}
                                            </td>
                                            <td class="p-3">
                                                {{ moneda(cuota.monto) }}
                                            </td>
                                            <td class="p-3">{{ cuota.total_pagado == null ? 'No disponible' : moneda(cuota.total_pagado) }}</td>
                                            <td class="p-3">{{ cuota.saldo_pendiente == null ? 'No disponible' : moneda(cuota.saldo_pendiente) }}</td>
                                            <td class="p-3">
                                                {{ fecha(cuota.fecha_vencimiento) }}
                                            </td>
                                            <td class="p-3 capitalize">
                                                {{ cuota.estado?.replaceAll('_', ' ') }}
                                            </td>
                                        </tr>
                                    </tbody>

                                </table>
                            </div>

                            <!-- PAGOS -->
                            <h3 class="font-bold text-gray-800 mb-3">
                                Historial de pagos
                            </h3>

                            <p
                                v-if="pagosPedido.length === 0"
                                class="text-sm text-gray-500"
                            >
                                No hay pagos registrados.
                            </p>

                            <div v-else class="overflow-x-auto">

                                <table class="w-full text-sm text-left">

                                    <thead class="bg-pink-50 text-gray-700">
                                        <tr>
                                            <th class="p-3">Fecha</th>
                                            <th class="p-3">Monto</th>
                                            <th class="p-3">Método</th>
                                            <th class="p-3">Estado</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <tr
                                            v-for="pago in pagosPedido"
                                            :key="pago.id"
                                            class="border-b border-gray-100"
                                        >
                                            <td class="p-3">
                                                {{ fecha(pago.fecha_pago) }}
                                            </td>

                                            <td class="p-3">
                                                {{ moneda(pago.monto) }}
                                            </td>

                                            <td class="p-3 capitalize">
                                                {{ pago.metodo_pago?.replaceAll('_', ' ') }}
                                            </td>

                                            <td
                                                class="p-3 capitalize"
                                                :class="{
                                                    'text-green-600':
                                                        pago.estado === 'confirmado',
                                                    'text-red-600':
                                                        pago.estado === 'rechazado',
                                                    'text-yellow-600':
                                                        pago.estado === 'pendiente_verificacion'
                                                }"
                                            >
                                                {{ pago.estado?.replaceAll('_', ' ') }}
                                            </td>

                                        </tr>
                                    </tbody>

                                </table>

                            </div>

                        </div>
                    </div>

                    <!-- BOTÓN CERRAR -->
                    <div class="border-t border-gray-100 p-5 flex justify-end">
                        <button
                            @click="cerrarModal"
                            class="bg-pink-600 text-white px-6 py-2
                                   rounded-xl hover:bg-pink-700"
                        >
                            Cerrar
                        </button>
                    </div>

                </div>
            </div>

        </Teleport>

    </div>
</template>
