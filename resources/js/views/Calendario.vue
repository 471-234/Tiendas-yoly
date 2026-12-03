<script setup>
import { ref, computed, onMounted } from 'vue';
import { ArrowLeft, ChevronLeft, ChevronRight, CalendarDays } from 'lucide-vue-next';
import { obtenerCalendario } from '../Services/pedidos.js';
const hoy=new Date();
const mes=ref(new Date(hoy.getFullYear(),hoy.getMonth(),1));
const pedidos=ref([]), vencimientos=ref([]), cargando=ref(false), error=ref(''), seleccionado=ref('');
let solicitud=0;
const iso=d=>`${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
const clave=v=>String(v || '').slice(0,10);
const titulo=computed(()=>mes.value.toLocaleDateString('es-HN',{month:'long',year:'numeric'}));
const dias=computed(()=>{const y=mes.value.getFullYear(),m=mes.value.getMonth();const inicio=(new Date(y,m,1).getDay()+6)%7;const n=new Date(y,m+1,0).getDate();return [...Array(inicio).fill(null),...Array.from({length:n},(_,i)=>({numero:i+1,fecha:iso(new Date(y,m,i+1))}))];});
const eventos=computed(()=>[...pedidos.value.map(p=>({id:'p'+p.id,fecha:clave(p.fecha_entrega_prevista),tipo:'Entrega',texto:`Pedido #${p.id}`,cliente:p.cliente})),...vencimientos.value.map(c=>({id:'c'+c.id,fecha:clave(c.fecha_vencimiento),tipo:'Cuota',texto:`Cuota ${c.numero_cuota} · Pedido #${c.pedido_id}`,cliente:c.pedido?.cliente,monto:c.monto}))].sort((a,b)=>a.fecha.localeCompare(b.fecha)));
const delDia=f=>eventos.value.filter(e=>e.fecha===f);
const visibles=computed(()=>seleccionado.value?delDia(seleccionado.value):eventos.value);
const moneda=v=>new Intl.NumberFormat('es-HN',{style:'currency',currency:'HNL'}).format(Number(v||0));
async function cargarCalendario(){const actual=++solicitud;cargando.value=true;error.value='';pedidos.value=[];vencimientos.value=[];seleccionado.value='';const y=mes.value.getFullYear(),m=mes.value.getMonth();try{const datos=await obtenerCalendario(iso(new Date(y,m,1)),iso(new Date(y,m+1,0)));if(actual!==solicitud)return;pedidos.value=datos.pedidos||[];vencimientos.value=datos.vencimientos||[];}catch(e){if(actual===solicitud)error.value=e.response?.data?.message||'No se pudo cargar el calendario.';}finally{if(actual===solicitud)cargando.value=false;}}
function cambiarMes(n){mes.value=new Date(mes.value.getFullYear(),mes.value.getMonth()+n,1);cargarCalendario();}
onMounted(cargarCalendario);
</script>
<template>
<main class="min-h-screen bg-[#FFF8FC] p-4 sm:p-8"><div class="max-w-6xl mx-auto space-y-6">
<RouterLink to="/agenda" class="inline-flex items-center gap-2 text-pink-600"><ArrowLeft :size="20"/> Volver a agenda</RouterLink>
<header><h1 class="text-3xl font-bold text-gray-800">Calendario de pedidos</h1><p class="text-gray-500">Entregas previstas y vencimientos de cuotas</p></header>
<section class="bg-white border border-pink-100 rounded-2xl p-3 sm:p-6">
<div class="flex justify-between items-center mb-5"><button @click="cambiarMes(-1)" aria-label="Mes anterior" class="p-2 bg-pink-50 rounded-xl text-pink-600"><ChevronLeft/></button><h2 class="capitalize font-bold text-xl">{{ titulo }}</h2><button @click="cambiarMes(1)" aria-label="Mes siguiente" class="p-2 bg-pink-50 rounded-xl text-pink-600"><ChevronRight/></button></div>
<p v-if="cargando" class="text-gray-500 py-3">Cargando calendario...</p><div v-else-if="error" role="alert" class="text-red-600 py-3">{{ error }} <button @click="cargarCalendario" class="underline">Reintentar</button></div>
<template v-else><div class="grid grid-cols-7 gap-1 sm:gap-2"><div v-for="d in ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom']" :key="d" class="text-center text-xs text-gray-500 py-2">{{ d }}</div><template v-for="(d,i) in dias" :key="i"><div v-if="!d"></div><button v-else @click="seleccionado=seleccionado===d.fecha?'':d.fecha" :aria-pressed="seleccionado===d.fecha" class="min-h-16 sm:min-h-24 border rounded-lg p-1 sm:p-2 text-left" :class="seleccionado===d.fecha?'border-pink-500 bg-pink-50':'border-gray-100 hover:bg-pink-50'"><span :class="d.fecha===iso(hoy)?'font-bold text-pink-600':'text-gray-700'">{{ d.numero }}</span><div v-if="delDia(d.fecha).some(e=>e.tipo==='Entrega')" class="text-[10px] sm:text-xs text-pink-700 bg-pink-100 rounded mt-1 truncate">Entrega</div><div v-if="delDia(d.fecha).some(e=>e.tipo==='Cuota')" class="text-[10px] sm:text-xs text-purple-700 bg-purple-100 rounded mt-1 truncate">Cuota</div></button></template></div><div class="flex gap-4 text-xs mt-4"><span class="text-pink-700">● Entregas</span><span class="text-purple-700">● Cuotas</span></div></template>
</section>
<section v-if="!cargando&&!error" class="bg-white rounded-2xl border border-pink-100 p-5"><div class="flex flex-wrap justify-between gap-2 mb-4"><h2 class="font-semibold text-lg">{{ seleccionado ? 'Eventos del '+seleccionado.split('-').reverse().join('/') : 'Eventos del mes' }}</h2><button v-if="seleccionado" @click="seleccionado=''" class="text-pink-600 text-sm">Ver todo el mes</button></div><p v-if="!visibles.length" class="text-gray-500">No hay eventos programados.</p><div v-for="e in visibles" :key="e.id" class="border-t border-pink-50 py-4 flex flex-wrap justify-between gap-2"><div><p class="font-semibold">{{ e.texto }}</p><p class="text-sm text-gray-500">{{ e.cliente?.nombre }} {{ e.cliente?.apellido }} · {{ e.fecha.split('-').reverse().join('/') }}</p></div><div class="text-right"><span :class="e.tipo==='Entrega'?'text-pink-700':'text-purple-700'">{{ e.tipo }}</span><p v-if="e.tipo==='Cuota'" class="text-sm">{{ moneda(e.monto) }}</p></div></div></section>
</div></main>
</template>
