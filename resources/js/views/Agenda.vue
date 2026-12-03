<script setup>
import { ref, onMounted } from 'vue';
import { ArrowLeft, Package, Wallet, CalendarDays, RefreshCw } from 'lucide-vue-next';
import { obtenerAgenda } from '../Services/pedidos.js';
const pedidos = ref([]), pagos = ref([]), cuotas = ref([]);
const cargando = ref(false), error = ref('');
const moneda = v => new Intl.NumberFormat('es-HN', {style:'currency',currency:'HNL'}).format(Number(v || 0));
const fecha = v => v ? String(v).slice(0,10).split('-').reverse().join('/') : 'Por confirmar';
const cliente = p => [p?.cliente?.nombre,p?.cliente?.apellido].filter(Boolean).join(' ') || 'Sin cliente';
const estado = v => String(v || '').replaceAll('_',' ');
async function cargarAgenda(){
    cargando.value=true; error.value='';
    try {
        const datos=await obtenerAgenda();
        pedidos.value=datos.pedidos || [];
        pagos.value=datos.pagos_pendientes_verificacion || [];
        cuotas.value=datos.cuotas_pendientes || [];
    } catch(e){ error.value=e.response?.data?.message || 'No se pudo cargar la agenda.'; }
    finally { cargando.value=false; }
}
onMounted(cargarAgenda);
</script>
<template>
<main class="min-h-screen bg-[#FFF8FC] p-4 sm:p-8">
  <div class="max-w-6xl mx-auto space-y-6">
    <RouterLink to="/inicio" class="inline-flex items-center gap-2 text-pink-600"><ArrowLeft :size="20"/> Volver al panel</RouterLink>
    <header class="flex flex-wrap justify-between items-center gap-3"><div><h1 class="text-3xl font-bold text-gray-800">Agenda administrativa</h1><p class="text-gray-500">Actividades pendientes de Tienda Yoly</p></div><div class="flex gap-2"><RouterLink to="/calendario" class="flex items-center gap-2 bg-pink-100 text-pink-700 rounded-xl p-3"><CalendarDays :size="20"/> Calendario</RouterLink><button @click="cargarAgenda" :disabled="cargando" class="bg-white border border-pink-100 rounded-xl p-3 text-pink-600" aria-label="Actualizar"><RefreshCw :size="20"/></button></div></header>
    <p v-if="cargando" class="text-gray-500">Cargando agenda...</p>
    <p v-else-if="error" role="alert" class="bg-red-50 text-red-700 p-4 rounded-xl">{{ error }}</p>
    <template v-else>
      <div class="grid sm:grid-cols-3 gap-4">
        <div v-for="item in [{titulo:'Pedidos activos',cantidad:pedidos.length,icono:Package},{titulo:'Pagos por verificar',cantidad:pagos.length,icono:Wallet},{titulo:'Cuotas pendientes',cantidad:cuotas.length,icono:CalendarDays}]" :key="item.titulo" class="bg-white border border-pink-100 rounded-2xl p-5"><component :is="item.icono" class="text-pink-500"/><p class="text-3xl font-bold text-gray-800 mt-3">{{ item.cantidad }}</p><p class="text-gray-500">{{ item.titulo }}</p></div>
      </div>
      <section class="bg-white rounded-2xl border border-pink-100 p-5"><h2 class="text-xl font-semibold mb-4">Pedidos activos</h2><p v-if="!pedidos.length" class="text-gray-500">No hay pedidos activos.</p><div v-for="p in pedidos" :key="p.id" class="border-t border-pink-50 py-4 flex flex-wrap justify-between gap-2"><div><p class="font-semibold">Pedido #{{ p.id }} · {{ cliente(p) }}</p><p class="text-sm text-gray-500">{{ p.codigo_seguimiento }} · Entrega: {{ fecha(p.fecha_entrega_prevista) }}</p></div><span class="capitalize text-pink-700">{{ estado(p.estado) }}</span></div></section>
      <section class="bg-white rounded-2xl border border-pink-100 p-5"><h2 class="text-xl font-semibold mb-4">Pagos pendientes de verificación</h2><p v-if="!pagos.length" class="text-gray-500">No hay pagos pendientes.</p><div v-for="p in pagos" :key="p.id" class="border-t border-pink-50 py-4 flex flex-wrap justify-between gap-2"><div><p class="font-semibold">Pedido #{{ p.pedido_id }} · {{ cliente(p.pedido) }}</p><p class="text-sm text-gray-500 capitalize">{{ estado(p.metodo_pago || p.metodo) }} · {{ fecha(p.fecha_pago) }}</p></div><strong class="text-amber-700">{{ moneda(p.monto) }}</strong></div></section>
      <section class="bg-white rounded-2xl border border-pink-100 p-5"><h2 class="text-xl font-semibold mb-4">Cuotas pendientes</h2><p v-if="!cuotas.length" class="text-gray-500">No hay cuotas pendientes.</p><div v-for="c in cuotas" :key="c.id" class="border-t border-pink-50 py-4 flex flex-wrap justify-between gap-2"><div><p class="font-semibold">Cuota {{ c.numero_cuota }} · Pedido #{{ c.pedido_id }}</p><p class="text-sm text-gray-500">{{ cliente(c.pedido) }} · Vence: {{ fecha(c.fecha_vencimiento) }} · {{ estado(c.estado) }}</p></div><div class="text-right"><strong class="text-purple-700">{{ moneda(c.monto) }}</strong><p class="text-xs text-gray-500">Monto de cuota</p></div></div></section>
    </template>
  </div>
</main>
</template>
