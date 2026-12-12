<script setup>
import {ref,computed,onMounted,onUnmounted} from 'vue'
import {Bell,X,CheckCircle,XCircle,Clock,ShoppingBag,Package,AlertCircle,CalendarDays,ChevronRight,RefreshCw} from 'lucide-vue-next'
import {listarPedidos} from '../Services/pedidos.js'
import {useRouter} from 'vue-router'
const props=defineProps({cuenta:{type:Object,required:true}})
const router=useRouter(),admin=props.cuenta.role==='admin'
const clave='yoly:avisos:'+props.cuenta.id+':'+props.cuenta.role
const iconos={confirmado:CheckCircle,rechazado:XCircle,pendiente_verificacion:Clock,pedido:ShoppingBag,entrega:Package,vencida:AlertCircle,proxima:CalendarDays}
const solo=ref(false)
const dialogo=ref(),lista=ref([]),leidos=ref([]),error=ref(false),ocupado=ref(false)
try{const a=JSON.parse(localStorage.getItem(clave));if(Array.isArray(a))leidos.value=a}catch{}
const pendientes=computed(()=>lista.value.filter(a=>!leidos.value.includes(a.key)))
const orden=computed(()=>[...pendientes.value,...lista.value.filter(a=>leidos.value.includes(a.key))])
function marcar(items){
 leidos.value=[...new Set([...leidos.value,...items.map(a=>a.key)])].slice(-3000)
 try{localStorage.setItem(clave,JSON.stringify(leidos.value))}catch{}
}
function abrir(a){
 marcar([a]);dialogo.value.close()
 router.push({path:admin?'/pedidos':'/mis-pedidos',query:{aviso:String(a.id),pago:a.pago?String(a.pago):a.t==='Pedido pendiente de pago'||a.t==='Pago pendiente'?'seccion':undefined}})
}
function generar(pedidos,admin,hoy){
 const avisos=[]
 const estados={pendiente_pago:'Pago pendiente',cotizacion_enviada:'Revisá tu cotización',anticipo_recibido:'Anticipo recibido',solicitado_proveedor:'Solicitado al proveedor',recibido_tienda:'Recibido en tienda',listo_entrega:'Listo para entrega',entregado:'Pedido entregado',cancelado:'Pedido cancelado'}
 for(const p of pedidos){
  const nombre=admin?[p.cliente?.nombre,p.cliente?.apellido].filter(Boolean).join(' '):''
  const agregar=(k,t,prioridad=2,pago=null,tipo=null)=>{
   const fecha=pago?.updated_at||pago?.created_at||(!pago&&!tipo?p.created_at:null)
   const hora=fecha && /(?:Z|[+-]\d\d:\d\d)$/.test(fecha)?Date.parse(fecha):NaN
   const dato=pago?pago.fecha_pago:!tipo?p.fecha_pedido:null
   const cuando=Number.isFinite(hora)?new Intl.DateTimeFormat('es-HN',{timeZone:'America/Tegucigalpa',dateStyle:'short',timeStyle:'short'}).format(hora):dato?String(dato).slice(0,10).split('-').reverse().join('/'):''
   const clase=tipo||pago?.estado||(['listo_entrega','entregado','recibido_tienda','solicitado_proveedor'].includes(p.estado)?'entrega':'pedido')
   avisos.push({key:p.id+':'+k,id:p.id,t,prioridad,nombre,pago:pago?.id,clase,hora:hora||0,
    detalle:cuando?(pago?(Number.isFinite(hora)?'Actualizado':'Pago'):'Pedido creado')+' · '+cuando:'',
    accion:!!tipo||pago?.estado==='pendiente_verificacion'||(!pago&&['pendiente_cotizacion','cotizacion_enviada','listo_entrega','pendiente_pago'].includes(p.estado))})
  }
  const pagos=p.pagos||[]
  const cent=x=>Math.round(Number(x)*100)
  const saldo=cent(p.total)-pagos.reduce((s,a)=>s+(a.estado==='confirmado'?cent(a.monto):0),0)
  if(admin){
   if(p.estado==='pendiente_cotizacion')agregar('cotizar','Solicitud por cotizar',1)
   if(p.estado==='pendiente_pago'&&!pagos.length)agregar('pedido','Pedido pendiente de pago')
   if(p.estado==='listo_entrega')agregar('entrega','Pedido listo para entregar')
  }else if(estados[p.estado]&&(p.estado!=='pendiente_pago'||saldo>pagos.reduce((s,a)=>s+(a.estado==='pendiente_verificacion'?cent(a.monto):0),0)))agregar(p.estado,estados[p.estado])
  if(p.estado==='cancelado')continue
  let revision=0
  for(const a of pagos){
   const monto='L '+Number(a.monto).toFixed(2)
   const k='p'+a.id+':'+a.estado
   if(a.estado==='pendiente_verificacion'){
    revision+=cent(a.monto)
    agregar(k,(admin?'Verificá el pago de ':'Pago en revisión · ')+monto,0,a)
   }else if(!admin&&['confirmado','rechazado'].includes(a.estado))agregar(k,(a.estado==='confirmado'?'Pago confirmado · ':'Pago rechazado · ')+monto,a.estado==='confirmado'?2:1,a)
  }
  if(saldo<=revision)continue
  for(const c of p.cuotas||[]){
   const fecha=String(c.fecha_vencimiento||'').slice(0,10)
   const dias=(Date.parse(fecha)-Date.parse(hoy))/86400000
   if(c.estado==='pagada'||!Number.isFinite(dias)||dias>7)continue
   const texto=dias<0?'Cuota vencida':dias===0?'Tu cuota vence hoy':'Próximo vencimiento'
   agregar('c'+c.id+fecha+Math.sign(dias),texto.replace('Tu cuota','Cuota')+' · '+fecha.split('-').reverse().join('/'),dias<=0?0:1,null,dias<0?'vencida':'proxima')
  }
 }
 return avisos.sort((a,b)=>a.prioridad-b.prioridad||b.hora-a.hora||b.id-a.id)
}
let inicio=false
function actualizar(avisos){
 lista.value=avisos
 if(inicio)return
 inicio=true
 try{
  if(!localStorage.getItem(clave+':inicio')){
   marcar(avisos.filter(a=>!a.accion))
   localStorage.setItem(clave+':inicio','1')
  }
 }catch{}
}
async function cargar(){
 if(ocupado.value||document.hidden)return
 ocupado.value=true
 try{
  const datos=await listarPedidos()
  const hoy=new Intl.DateTimeFormat('sv-SE',{timeZone:'America/Tegucigalpa'}).format(new Date())
  actualizar(generar(datos,admin,hoy))
  error.value=false
 }catch{error.value=true}finally{ocupado.value=false}
}
let intervalo
onMounted(()=>{cargar();intervalo=setInterval(cargar,60000);document.addEventListener('visibilitychange',cargar)})
onUnmounted(()=>{clearInterval(intervalo);document.removeEventListener('visibilitychange',cargar)})
</script>
<template>
<div class="avisos-yoly">
 <button class="campana" type="button" :aria-label="'Notificaciones sin leer: '+pendientes.length" @click="solo=false;dialogo.showModal();cargar()"><Bell :size="21"/><b v-if="pendientes.length">{{pendientes.length>99?'99+':pendientes.length}}</b></button>
 <Teleport to="body">
 <dialog ref="dialogo" class="buzon" aria-label="Notificaciones" @click.self="dialogo.close()">
  <div class="panel">
   <div class="fila"><strong>Notificaciones</strong><button aria-label="Actualizar" @click="cargar" :disabled="ocupado"><RefreshCw :size="18"/></button><button aria-label="Cerrar" @click="dialogo.close()"><X :size="21"/></button></div>
   <div class="fila filtros">
    <button :aria-pressed="!solo" @click="solo=false">Todas</button>
    <button :aria-pressed="solo" @click="solo=true">Sin leer ({{pendientes.length}})</button>
    <button class="todas" :disabled="!pendientes.length" @click="marcar(lista)">Marcar todas como leídas</button>
   </div>
   <p v-if="error" role="alert">No se pudieron actualizar los avisos.</p>
   <div class="lista" :key="String(solo)">
    <p v-if="!lista.length&&!error">{{ocupado?'Consultando pedidos…':'No tenés avisos.'}}</p>
    <p v-else-if="solo&&!pendientes.length">Ya leíste todos los avisos.</p>
    <button v-for="a in (solo?pendientes:orden)" :key="a.key" class="aviso" :class="a.clase" @click="abrir(a)">
     <component :is="iconos[a.clase]" :size="21"/>
     <span><small>Pedido #{{a.id}}{{a.nombre?' · '+a.nombre:''}}</small>
     <b>{{a.t}}</b><small v-if="a.detalle">{{a.detalle}}</small></span>
     <i v-if="!leidos.includes(a.key)" aria-label="Sin leer" role="img"></i>
     <ChevronRight :size="17"/>
    </button>
   </div>
  </div>
 </dialog>
 </Teleport>
</div>
</template>
<style scoped>
.campana,.buzon button{display:flex;align-items:center;justify-content:center;cursor:pointer;color:#921249}
.campana{position:relative;width:36px;height:40px}
.campana b{position:absolute;right:-4px;top:0;border-radius:15px;font:700 11px/18px sans-serif;min-width:18px;padding:0 3px;background:#981049;color:white}
.buzon{margin:auto;width:min(470px,94vw);max-height:90dvh;overflow:hidden;padding:0;border:1px solid #edd1df;border-radius:22px;background:#fff7fb;color:#522139;font-size:14px}
.buzon::backdrop{background:#35112755}
.panel{display:flex;flex-direction:column;max-height:85dvh;padding:16px}
.fila{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.fila strong{font:bold clamp(20px,5vw,25px) Georgia;margin-right:auto}
.fila button{min-height:34px;min-width:32px;font-weight:600}
.fila button:disabled{opacity:.55;cursor:default}
.filtros{padding:10px 0;border-bottom:1px solid #edd1df;font-size:13px}
.filtros button{padding:0 9px;border-radius:16px}
.filtros [aria-pressed=true]{background:#99114d;color:white}
.todas{margin-left:auto}
.lista{overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:#cd90ac transparent;padding:3px 6px 2px 2px}
.panel p{padding:16px 0}
.buzon .aviso{width:100%;text-align:left;padding:13px;background:var(--f,#fbe2ef);border-radius:15px;color:var(--t,#95144b);gap:10px;margin:9px 0;transition:filter .15s}
.aviso:hover{filter:brightness(.97)}
.aviso span{flex:1;overflow-wrap:anywhere;color:#412037}
.aviso small{display:block;font-size:12px;color:#674657}
.aviso b{display:block;margin:3px 0}
.aviso i{background:#a31354;width:8px;height:8px;border-radius:50%}
.confirmado{--f:#def5ea;--t:#15674e}
.rechazado,.vencida{--f:#ffe4e8;--t:#b12641}
.pendiente_verificacion{--f:#fff3cf;--t:#885603}
.entrega{--f:#eee6ff;--t:#724299}
.proxima{--f:#ffead9;--t:#9e4914}
@media print{.avisos-yoly,.buzon{display:none}}
</style>
