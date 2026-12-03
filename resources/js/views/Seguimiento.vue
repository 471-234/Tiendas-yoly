<script setup>
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { Store, Search, Package, ArrowLeft, LoaderCircle } from 'lucide-vue-next';
import { consultarSeguimiento } from '../Services/pedidos.js';

const codigo = ref('');
const pedido = ref(null);
const cargando = ref(false);
const error = ref('');
const estados = {
    pendiente_pago: 'Pendiente de pago',
    anticipo_recibido: 'Anticipo recibido',
    solicitado_proveedor: 'Solicitado al proveedor',
    recibido_tienda: 'Recibido en tienda',
    listo_entrega: 'Listo para entrega',
    entregado: 'Entregado',
    cancelado: 'Cancelado',
    pendiente: 'Pendiente', parcial: 'Parcial', pagada: 'Pagada', pagado: 'Pagado'
};
const nombreEstado = estado => estados[estado] || estado || 'Sin estado';
const moneda = valor => valor == null ? 'Por confirmar' : Number(valor).toLocaleString('es-HN', { style: 'currency', currency: 'HNL' });
const fecha = valor => {
    if (!valor) return 'Por confirmar';
    const partes = String(valor).slice(0, 10).split('-');
    return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : String(valor);
};
async function buscarPedido() {
    if (cargando.value) return;
    error.value = '';
    pedido.value = null;
    const valor = codigo.value.trim().toUpperCase();
    if (!/^[A-Z0-9]{12}$/.test(valor)) {
        error.value = 'Ingresá un código de seguimiento de 12 caracteres.';
        return;
    }
    cargando.value = true;
    try {
        pedido.value = await consultarSeguimiento(valor);
    } catch (e) {
        error.value = e.response?.status === 429
            ? 'Demasiadas consultas. Esperá un momento e intentá nuevamente.'
            : e.response?.data?.message || e.response?.data?.mensaje || 'No se pudo consultar el pedido. Intentá nuevamente.';
    } finally {
        cargando.value = false;
    }
}
</script>

<template>
    <main class="min-h-screen bg-[#FFF8FC] p-4 sm:p-8">
        <div class="max-w-3xl mx-auto space-y-6">
            <RouterLink to="/tienda" class="inline-flex items-center gap-2 text-pink-600"><ArrowLeft :size="18" /> Volver a la tienda</RouterLink>
            <div class="flex items-center justify-center gap-2 text-pink-700"><Store :size="28"/><span class="text-2xl font-bold">Tienda Yoly</span></div>
            <section class="bg-white rounded-3xl border border-pink-100 shadow-sm p-5 sm:p-8">
                <div class="text-center mb-6">
                    <div class="mx-auto w-16 h-16 rounded-full bg-pink-100 text-pink-600 flex items-center justify-center mb-4"><Package :size="30"/></div>
                    <h1 class="text-2xl font-bold text-gray-800">Rastrea tu pedido</h1>
                    <p class="text-gray-500 mt-2">Ingresá tu código de seguimiento para conocer el estado de tu compra.</p>
                </div>
                <form @submit.prevent="buscarPedido" class="space-y-3">
                    <label for="codigo" class="block text-sm font-medium text-gray-700">Código de seguimiento</label>
                    <input id="codigo" v-model="codigo" maxlength="12" required :disabled="cargando" autocomplete="off" placeholder="ABC123XYZ456" class="w-full uppercase rounded-xl border border-pink-200 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-pink-300" />
                    <button :disabled="cargando" class="w-full rounded-xl bg-pink-600 text-white py-3 flex items-center justify-center gap-2 hover:bg-pink-700 disabled:opacity-50"><LoaderCircle v-if="cargando" class="animate-spin" :size="20"/><Search v-else :size="20"/>{{ cargando ? 'Consultando...' : 'Consultar pedido' }}</button>
                </form>
                <p v-if="error" role="alert" class="mt-4 rounded-xl bg-red-50 p-3 text-red-700">{{ error }}</p>
            </section>
            <section v-if="pedido" class="bg-white rounded-3xl border border-pink-100 shadow-sm p-5 sm:p-8 space-y-6" aria-live="polite">
                <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-sm text-gray-500">Código de seguimiento</p><h2 class="font-bold text-xl text-gray-800">{{ pedido.codigo_seguimiento }}</h2></div><span class="rounded-full px-4 py-2 text-sm font-semibold" :class="pedido.estado === 'cancelado' ? 'bg-red-100 text-red-700' : pedido.estado === 'entregado' ? 'bg-green-100 text-green-700' : 'bg-pink-100 text-pink-700'">{{ nombreEstado(pedido.estado) }}</span></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div v-for="dato in [['Tipo de pedido', pedido.tipo_pedido === 'personalizado' ? 'Personalizado' : 'Normal'], ['Fecha del pedido', fecha(pedido.fecha_pedido)], ['Entrega prevista', fecha(pedido.fecha_entrega_prevista)], ['Total', moneda(pedido.total)], ['Anticipo requerido', moneda(pedido.anticipo_requerido)]]" :key="dato[0]" class="rounded-xl bg-pink-50 p-4"><p class="text-sm text-gray-500">{{ dato[0] }}</p><p class="font-semibold text-gray-800">{{ dato[1] }}</p></div>
                </div>
                <div><h3 class="font-bold text-gray-800 mb-3">Productos del pedido</h3><p v-if="!pedido.detalles?.length" class="text-sm text-gray-500">No hay productos registrados todavía.</p><div v-for="(detalle,i) in pedido.detalles" :key="i" class="flex justify-between gap-3 border-b border-pink-100 py-3"><div><p class="font-medium text-gray-800">{{ detalle.nombre_producto }}</p><p class="text-sm text-gray-500">{{ detalle.cantidad }} × {{ moneda(detalle.precio_unitario) }}</p></div><span class="font-semibold text-gray-800">{{ moneda(detalle.subtotal) }}</span></div></div>
                <div><h3 class="font-bold text-gray-800 mb-3">Cuotas</h3><p v-if="!pedido.cuotas?.length" class="text-sm text-gray-500">No hay cuotas registradas.</p><div v-for="(cuota,i) in pedido.cuotas" :key="i" class="flex flex-wrap justify-between gap-3 border-b border-pink-100 py-3"><div><p class="font-medium text-gray-800">Cuota {{ cuota.numero_cuota }}</p><p class="text-sm text-gray-500">Vence: {{ fecha(cuota.fecha_vencimiento) }}</p></div><div class="text-right"><p class="font-semibold text-gray-800">{{ moneda(cuota.monto) }}</p><p class="text-sm text-pink-700">{{ nombreEstado(cuota.estado) }}</p></div></div></div>
                <p class="text-xs text-gray-500">La fecha de entrega es estimada. No compartás tu código de seguimiento con otras personas.</p>
            </section>
        </div>
    </main>
</template>
