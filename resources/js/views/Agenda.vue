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
<main class="yoly-page min-h-screen bg-[#FFF8FC] p-4 sm:p-8">
  <div class="max-w-6xl mx-auto space-y-6">
    <RouterLink to="/inicio" class="inline-flex items-center gap-2 text-pink-600"><ArrowLeft :size="20"/> Volver al panel</RouterLink>
    <header class="flex flex-wrap justify-between items-center gap-3"><div><h1 class="text-3xl font-bold text-gray-800">Agenda administrativa</h1><p class="text-gray-500">Actividades pendientes de Tienda Yoly</p></div><div class="flex gap-2"><RouterLink to="/calendario" class="flex items-center gap-2 bg-[#99134d] text-white font-semibold rounded-xl p-3"><CalendarDays :size="20"/> Calendario</RouterLink><button @click="cargarAgenda" :disabled="cargando" class="bg-white border border-pink-100 rounded-xl p-3 text-pink-600" aria-label="Actualizar"><RefreshCw :size="20"/></button></div></header>
    <p v-if="cargando" class="text-gray-500">Cargando agenda...</p>
    <p v-else-if="error" role="alert" class="bg-red-50 text-red-700 p-4 rounded-xl">{{ error }}</p>
    <template v-else>
      <div class="yoly-stats grid sm:grid-cols-3 gap-4">
        <div v-for="item in [{titulo:'Pedidos activos',cantidad:pedidos.length,icono:Package},{titulo:'Pagos por verificar',cantidad:pagos.length,icono:Wallet},{titulo:'Cuotas pendientes',cantidad:cuotas.length,icono:CalendarDays}]" :key="item.titulo" class="bg-white border border-pink-100 rounded-2xl p-5"><component :is="item.icono" class="text-pink-500"/><p class="text-3xl font-bold text-gray-800 mt-3">{{ item.cantidad }}</p><p class="text-gray-500">{{ item.titulo }}</p></div>
      </div>
      <section class="bg-white rounded-2xl border border-pink-100 p-5"><h2 class="text-xl font-semibold mb-4">Pedidos activos</h2><p v-if="!pedidos.length" class="text-gray-500">No hay pedidos activos.</p><div v-for="p in pedidos" :key="p.id" class="border-t border-pink-50 py-4 flex flex-wrap justify-between gap-2"><div><p class="font-semibold">Pedido #{{ p.id }} · {{ cliente(p) }}</p><p class="text-sm text-gray-500">{{ p.codigo_seguimiento }} · Entrega: {{ fecha(p.fecha_entrega_prevista) }}</p></div><span class="capitalize text-pink-700">{{ estado(p.estado) }}</span></div></section>
      <section class="bg-white rounded-2xl border border-pink-100 p-5"><h2 class="text-xl font-semibold mb-4">Pagos pendientes de verificación</h2><p v-if="!pagos.length" class="text-gray-500">No hay pagos pendientes.</p><div v-for="p in pagos" :key="p.id" class="border-t border-pink-50 py-4 flex flex-wrap justify-between gap-2"><div><p class="font-semibold">Pedido #{{ p.pedido_id }} · {{ cliente(p.pedido) }}</p><p class="text-sm text-gray-500 capitalize">{{ estado(p.metodo_pago || p.metodo) }} · {{ fecha(p.fecha_pago) }}</p></div><strong class="text-amber-700">{{ moneda(p.monto) }}</strong></div></section>
      <section class="bg-white rounded-2xl border border-pink-100 p-5"><h2 class="text-xl font-semibold mb-4">Cuotas pendientes</h2><p v-if="!cuotas.length" class="text-gray-500">No hay cuotas pendientes.</p><div v-for="c in cuotas" :key="c.id" class="border-t border-pink-50 py-4 flex flex-wrap justify-between gap-2"><div><p class="font-semibold">Cuota {{ c.numero_cuota }} · Pedido #{{ c.pedido_id }}</p><p class="text-sm text-gray-500">{{ cliente(c.pedido) }} · Vence: {{ fecha(c.fecha_vencimiento) }} · {{ estado(c.estado) }}</p></div><div class="text-right"><strong class="text-purple-700">{{ moneda(c.monto) }}</strong><p class="text-xs text-gray-500">Monto de cuota</p></div></div></section>
    </template>
  </div>
</main>
</template>

<style scoped>

.yoly-page {width:100%;max-width:96rem;margin:auto;min-height:100vh;padding:clamp(1rem,3vw,2.6rem);background:#fff6fa;color:#502338}
.yoly-page :is(h1,h2),.yoly-layer :is(h2,h3){font-family:Georgia,serif;color:#542038;line-height:1.15;font-weight:700}
.yoly-page h1,.yoly-page h2.text-2xl {font-size:clamp(1.9rem,4vw,2.9rem)}
.yoly-page h2,.yoly-layer :is(h2,h3.text-xl){font-size:clamp(1.3rem,2.5vw,1.7rem)}
:is(.yoly-page,.yoly-layer) .text-gray-500{color:#76596a}
.yoly-page .bg-white.rounded-2xl{border:1px solid #edd4df;border-radius:1.2rem;box-shadow:0 4px 14px #72163d08;min-width:0}
.yoly-page :is(a,button):is(.text-pink-600,.text-pink-700){color:#941047;font-weight:600}
:is(.yoly-page,.yoly-layer) button:is(.bg-pink-500,.bg-pink-600){background:#99134d;color:white;font-weight:650;border-radius:.85rem}
:is(.yoly-page,.yoly-layer) button:is(.bg-pink-500,.bg-pink-600):enabled:hover{background:#79103f}
:is(.yoly-page,.yoly-layer) :focus-visible{outline:2px solid #ac2161;outline-offset:2px}

.yoly-page .yoly-stats>.bg-white{background:#fbe2ed;padding:1.15rem;color:#84214a}
.yoly-page .yoly-stats>:nth-child(2){background:#def5eb;color:#116345;border-color:#c5e6da}
.yoly-page .yoly-stats>:nth-child(3){background:#efe8fd;color:#65369d;border-color:#e0d4f6}
.yoly-page .yoly-stats>.border-red-100{background:#ffe6e5;color:#ac2739;border-color:#f7cece}
.yoly-page .yoly-stats>:nth-child(4){background:#efe8fd;color:#634488}
.yoly-stats :is(p,svg){color:inherit}
@media(max-width:639px){
.yoly-page .yoly-stats{gap:.65rem}
.yoly-page .yoly-stats>.bg-white{padding:.9rem}
.yoly-stats:not(.grid-cols-2)>div{display:flex;align-items:center;gap:.7rem}
.yoly-stats:not(.grid-cols-2)>div>*{margin:0}
.yoly-stats:not(.grid-cols-2)>div>.text-3xl{order:3;margin-left:auto;font-size:1.5rem}
}

.yoly-page section>.border-t{border-color:#f2dce7;align-items:center;overflow-wrap:anywhere}
.yoly-page section .capitalize.text-pink-700{background:#fce3ee;color:#88134a;padding:.35rem .8rem;border-radius:2rem;font-size:.875rem;font-weight:600}

.yoly-page a.inline-flex.text-pink-600{min-height:44px;text-decoration:none;transition:color .15s ease}
.yoly-page a.inline-flex.text-pink-600:hover{color:#c31964;text-decoration:none}
.yoly-page a.inline-flex.text-pink-600:active{color:#641034;text-decoration:none}
.yoly-page section>.border-t{overflow-wrap:anywhere;align-items:center}
@media(max-width:639px){
.yoly-page section.p-5{padding:.9rem}
.yoly-page section>.border-t{display:grid;grid-template-columns:minmax(0,1fr);justify-items:start;background:#fff6fa;border:1px solid #f5deea;padding:.85rem;border-radius:1rem;margin-top:.65rem}
.yoly-page section>.border-t>div:first-child{min-width:0}
.yoly-page section>.border-t p+p{margin-top:.3rem}
}

.yoly-page header a{background:#99134d;color:white;text-decoration:none;justify-content:center}
.yoly-page header a:hover{background:#80103f}
@media(max-width:639px){
.yoly-page header>.flex{width:100%}
.yoly-page header a{flex:1}
.yoly-page .yoly-stats>div>svg{flex-shrink:0}
.yoly-page .yoly-stats>div>p:last-child{min-width:0}
}
</style>
