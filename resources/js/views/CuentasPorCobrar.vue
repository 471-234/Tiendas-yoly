<script setup>
import { Wallet, Truck, Users, CircleAlert, CalendarClock } from 'lucide-vue-next'
const iconos = [Wallet, Truck, Users, CircleAlert, CalendarClock]
import {computed,ref} from 'vue'
const props=defineProps({pedidos:{type:Array,required:true}})
defineEmits(['abrir'])
const buscar=ref(''), filtro=ref('saldo')
const cent=n=>Math.round(Number(n)*100)
const dinero=n=>'L '+(n/100).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})
const normalizar=s=>String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim()
const dia=d=>new Intl.DateTimeFormat('sv-SE',{timeZone:'America/Tegucigalpa'}).format(d)
const sumar=(lista,campo)=>lista.reduce((n,x)=>n+x[campo],0)
function agrupar(pedidos,ahora){
 const hoy=dia(ahora),limite=dia(new Date(ahora.getTime()+7*86400000))
 const grupos=new Map()
 for(const p of pedidos){
  if(['cancelado','pendiente_cotizacion','cotizacion_enviada','cotizacion_rechazada'].includes(p.estado)||!(Number(p.total)>0))continue
  const confirmado=p.pagos.filter(a=>a.estado==='confirmado').reduce((s,a)=>s+cent(a.monto),0)
  const revision=p.pagos.filter(a=>a.estado==='pendiente_verificacion').reduce((s,a)=>s+cent(a.monto),0)
  const saldo=Math.max(0,cent(p.total)-confirmado)
  const id=p.cliente_id??p.cliente?.id??('pedido-'+p.id)
  if(!grupos.has(id))grupos.set(id,{id,nombre:[p.cliente?.nombre,p.cliente?.apellido].filter(Boolean).join(' ')||'Sin nombre',tel:p.cliente?.telefono||'',items:[]})
  const cuotas=saldo?p.cuotas.filter(c=>c.estado!=='pagada').map(c=>String(c.fecha_vencimiento||'').slice(0,10)).filter(Boolean).sort():[]
  const vencidas=cuotas.filter(d=>d<hoy).length
  const proximas=cuotas.filter(d=>d>=hoy&&d<=limite).length
  grupos.get(id).items.push({p,saldo,confirmado,revision,vencidas,proximas,fecha:cuotas[0],entregado:p.estado==='entregado'?saldo:0})
 }
 return [...grupos.values()].map(g=>({...g,saldo:sumar(g.items,'saldo')})).sort((a,b)=>b.saldo-a.saldo)
}
const grupos=computed(()=>agrupar(props.pedidos,new Date()))
const cuentas=computed(()=>grupos.value.flatMap(g=>g.items))
const tarjetas=computed(()=>[
 ['Saldo total',dinero(sumar(cuentas.value,'saldo'))],
 ['Por cobrar de entregas',dinero(sumar(cuentas.value,'entregado'))],
 ['Clientes con saldo',grupos.value.filter(g=>g.saldo>0).length],
 ['Cuotas vencidas',sumar(cuentas.value,'vencidas')],
 ['Vencen en 7 días o menos',sumar(cuentas.value,'proximas')]
])
const filtros={saldo:'Con saldo',entregado:'Entregados con deuda',vencidas:'Cuotas vencidas',proximas:'Próximos vencimientos',revision:'Pagos en revisión',pagados:'Pagados',todos:'Todos'}
const visibles=computed(()=>{
 const q=normalizar(buscar.value)
 return grupos.value.map(g=>({...g,items:g.items.filter(a=>{
  const coincide=normalizar([g.nombre,g.tel,a.p.codigo_seguimiento,'#'+a.p.id].join(' ')).includes(q)||
   (/^[\d+ ()-]+$/.test(q)&&q.replace(/\D/g,'').length>0&&String(g.tel).replace(/\D/g,'').includes(q.replace(/\D/g,'')))
  return coincide&&(filtro.value==='todos'||(filtro.value==='pagados'?a.saldo===0:a[filtro.value]>0))
 })})).filter(g=>g.items.length)
})
</script>
<template>
<section class="cuentas">
 <div class="indicadores">
  <article v-for="([titulo,valor], i) in tarjetas" :key="titulo">
    <component :is="iconos[i]" class="icono" :size="23" :stroke-width="1.8" aria-hidden="true"/>
    <span>{{ titulo }}</span><strong>{{ valor }}</strong></article>
 </div>
 <p class="nota">Las tarjetas muestran el resumen general. Los filtros cambian la lista y el saldo visible de cada cliente. Solo los pagos confirmados reducen la deuda.</p>
 <div class="buscador">
  <input type="search" v-model="buscar" aria-label="Buscar cliente o pedido" placeholder="Nombre, teléfono, código o número de pedido">
  <select v-model="filtro" aria-label="Filtrar pedidos"><option v-for="(t,k) in filtros" :key="k" :value="k">{{t}}</option></select>
 </div>
 <p v-if="!visibles.length" role="status">{{ buscar.trim() ? 'No hay coincidencias para esta búsqueda.' : filtro==='entregado' ? 'No hay productos entregados con saldo pendiente.' : filtro==='vencidas' ? 'No hay cuotas vencidas.' : 'No hay pedidos que coincidan con este filtro.' }}</p>
 <details v-for="g in visibles" :key="g.id">
  <summary><span>{{ g.nombre }} <small>{{g.tel}} · {{ g.items.length }} {{ g.items.length===1?'pedido visible':'pedidos visibles' }}</small></span><span>Saldo de pedidos visibles <b>{{ dinero(sumar(g.items,'saldo')) }}</b></span></summary>
  <div v-for="a in g.items" :key="a.p.id" class="pedido">
   <div><strong>#{{a.p.id}} · {{a.p.tipo_pedido}}</strong><small>{{ a.p.codigo_seguimiento }}</small>
    <p>{{a.p.detalles?.map(d=>d.cantidad+' × '+d.nombre_producto).join(', ')}}</p>
    <small>{{a.p.estado.replaceAll('_',' ')}}</small>
   </div>
   <div>Total {{dinero(cent(a.p.total))}}<small>Confirmado {{dinero(a.confirmado)}}</small>
    <progress :value="a.confirmado" :max="cent(a.p.total)" aria-label="Progreso de pago"></progress>
   </div>
   <div><b>{{a.saldo?'Saldo '+dinero(a.saldo):'Pagado'}}</b>
    <small v-if="a.revision">En revisión {{dinero(a.revision)}}</small>
    <small v-if="a.vencidas" class="alerta">Cuotas vencidas · {{a.vencidas}}</small>
    <small v-if="a.fecha">Primer vencimiento pendiente · {{a.fecha.split('-').reverse().join('/')}}</small>
    <small v-else-if="a.saldo">Sin cuota pendiente programada</small>
   </div>
   <button type="button" @click="$emit('abrir',a.p)">{{a.saldo?'Gestionar cobro':'Ver historial'}}</button>
  </div>
 </details>
</section>
</template>
<style scoped>
.cuentas{color:#54233f;font-size:15px;overflow-wrap:anywhere}
.indicadores,.buscador,.pedido,summary{display:flex;flex-wrap:wrap;gap:14px;align-items:center}
.indicadores article{flex:1 1 155px;background:#fae3ef;border:1px solid #f1cee2;border-radius:18px;padding:18px}
.indicadores article:nth-child(2n){background:#f0e8fc}.indicadores article:nth-child(4){background:#ffeddb}
.indicadores strong{display:block;margin-top:8px;font-size:1.32rem;color:#891147}
.nota,small{color:#70556a;font-size:.88rem;display:block}.nota{margin:12px 0 20px}
input,select{padding:13px;border:1px solid #deb9cd;border-radius:13px;background:#fffbfd;max-width:100%}input{flex:1 1 300px;min-width:0}
details{border:1px solid #eccddd;margin-top:14px;border-radius:18px;overflow:hidden;background:#fffbfd}
summary{padding:17px;background:#fceaf3;cursor:pointer;justify-content:space-between}
summary span:first-child{font:600 1.16rem 'Bodoni Moda',Georgia,serif}
summary small{font:14px system-ui;margin-top:5px}summary span:last-child{margin-left:auto}summary:after{content:'＋';color:#a51355}details[open] summary:after{content:'−'}
.pedido{border-top:1px solid #f5dfeb;padding:18px}.pedido>div{flex:1 1 180px}b,.alerta{color:#a90b4c}
progress{accent-color:#ad1258;height:10px;width:100%;max-width:180px}
button{background:#a81153;color:white;border-radius:12px;padding:11px 16px;font-weight:600}
@media(max-width:600px){.indicadores article{flex-basis:42%;padding:11px}.indicadores strong{font-size:1rem}.pedido>div,button,select{width:100%;flex-basis:100%}summary span:last-child{margin:0}}
main section.cuentas {
    background: transparent;
    box-shadow: none;
    border: 0;
}
.buscador input, .buscador select {
    background: #fff3f8;
    border-color: #e5bed1;
    color: #54233f;
}
.buscador input::placeholder { color: #80556c; opacity: 1; }
.buscador :focus-visible { outline: 2px solid #aa1456; outline-offset: 2px; }
.cuentas details { background: #f6edfc; }
.cuentas summary { background: #fae3ef; }
.cuentas summary:hover, .cuentas details[open] summary { background: #f7d6e7; }
.indicadores {align-items:stretch}
.indicadores article {display:flex;flex-direction:column;align-items:flex-start}
.indicadores article span {flex:1}
.indicadores strong {font-variant-numeric:tabular-nums}
.icono {color:#ad155b;margin-bottom:10px}
.indicadores article:nth-child(2) .icono {color:#7142a3}
.indicadores article:nth-child(3) .icono {color:#943560}
.indicadores article:nth-child(4) .icono {color:#ad4616}
.indicadores article:nth-child(5) .icono {color:#a41b67}
.cuentas{container-type:inline-size}
.indicadores{display:grid;grid-template-columns:repeat(5,minmax(0,1fr))}
.indicadores article{min-width:0}
.cuentas>p[role=status]{margin-top:16px;padding:16px;border-radius:14px;background:#f2eafb;color:#573552;text-align:center}
@container (max-width: 870px){
 .indicadores{grid-template-columns:repeat(6,minmax(0,1fr))}
 .indicadores article{grid-column:span 2;padding:14px}
 .indicadores article:nth-child(-n+2){grid-column:span 3}
}
@container (max-width: 510px){
 .indicadores{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
 .indicadores article:nth-child(n){grid-column:span 1;padding:12px}
 .indicadores article:first-child{grid-column:1/-1}
 .indicadores strong{font-size:1rem}
 .buscador>*{width:100%}
}

.cuentas :is(summary,button,input,select):focus-visible{outline:2px solid #99134d;outline-offset:-3px}
.cuentas .buscador{background:#fcebf3;padding:.9rem;border-radius:1rem;border:1px solid #edd4df}
.cuentas .buscador>*{background:white;min-width:0}
.cuentas .pedido button{min-height:44px;background:#99134d;color:white;font-weight:600}
.cuentas .pedido button:hover{background:#80103f}
@media(max-width:640px){
.cuentas .buscador{display:grid;grid-template-columns:minmax(0,1fr);gap:.7rem}
.cuentas .buscador>*{width:100%;font-size:1rem}
.cuentas summary{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.7rem;padding:1rem}
.cuentas summary:after{grid-area:1/2;font-size:1.25rem}
.cuentas summary span:last-child{grid-column:1/-1;margin:0;display:flex;flex-wrap:wrap;justify-content:space-between;gap:.35rem;font-size:.875rem}
.cuentas .pedido{display:grid;grid-template-columns:minmax(0,1fr);gap:.85rem;padding:1rem}
.cuentas .pedido>div:nth-child(2){background:#f3edfc;border-radius:.8rem;padding:.8rem}
.cuentas .pedido progress{width:100%;display:block;margin-top:.5rem;accent-color:#99134d}
.cuentas .pedido button{width:100%;justify-content:center}
}
</style>
