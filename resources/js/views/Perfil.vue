<script setup>
import {ref,reactive,computed,onMounted} from 'vue'
import {RouterLink,useRouter} from 'vue-router'
import {ArrowLeft,UserRound,ShoppingBag,Wallet,Clock,Lock,LogOut,ChevronRight} from 'lucide-vue-next'
import api,{cerrarSesion,obtenerUsuario,usuario} from '../Services/auth.js'
import {obtenerMiPerfil,actualizarMiPerfil} from '../Services/clientes.js'
import {listarPedidos} from '../Services/pedidos.js'
const router=useRouter()
const ficha=ref(null),pedidos=ref(null),fallo=ref(''),falloPedidos=ref(false),accion=ref(''),aviso=ref(''),error=ref('')
const datos=reactive({nombre:'',apellido:'',telefono:'',direccion:''})
const claves=reactive({current_password:'',password:'',password_confirmation:''})
function llenar(c){
 ficha.value=c
 for(const k in datos)datos[k]=String(c[k]??'')
}
async function perfil(){
 fallo.value=''
 try{llenar(await obtenerMiPerfil())}catch{fallo.value='No se pudo cargar tu perfil.'}
}
function resumir(lista){
 const cent=v=>Math.round(Number(v)*100)
 return lista.filter(p=>!['cancelado','pendiente_cotizacion','cotizacion_enviada','cotizacion_rechazada'].includes(p.estado)&&Number(p.total)>0).map(p=>{
  const suma=estado=>p.pagos.reduce((n,a)=>n+(a.estado===estado?cent(a.monto):0),0)
  return {p,total:cent(p.total),saldo:Math.max(0,cent(p.total)-suma('confirmado')),revision:suma('pendiente_verificacion')}
 })
}
async function compras(){
 falloPedidos.value=false
 try{pedidos.value=resumir(await listarPedidos())}catch{falloPedidos.value=true}
}
const monto=c=>'L '+(c/100).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})
const suma=k=>pedidos.value.reduce((n,x)=>n+x[k],0)
const tarjetas=computed(()=>pedidos.value?[[ShoppingBag,'Compras',pedidos.value.length],[Wallet,'Saldo pendiente',monto(suma('saldo'))],[Clock,'En revisión',monto(suma('revision'))]]:[])
const nombre=computed(()=>[ficha.value?.nombre,ficha.value?.apellido].filter(Boolean).join(' '))
const fecha=v=>!v?'':/Z$|[+-]\d\d:\d\d$/.test(v)?new Date(v).toLocaleDateString('es-HN',{timeZone:'America/Tegucigalpa'}):v.slice(0,10).split('-').reverse().join('/')
async function hacer(tipo){
 if(accion.value)return
 accion.value=tipo;error.value='';aviso.value=''
 try{
  if(tipo==='salir'){await cerrarSesion();await router.replace('/login');return}
  if(tipo==='datos'){
   const r=await actualizarMiPerfil(Object.fromEntries(Object.entries(datos).map(([k,v])=>[k,v.trim()])))
   llenar(r.cliente);aviso.value='Guardamos tus cambios.'
   try{await obtenerUsuario()}catch{aviso.value+=' Actualizá la página para refrescar el nombre del menú.'}
  }else{
   if(claves.password!==claves.password_confirmation){error.value='Las contraseñas nuevas no coinciden.';return}
   const r=await api.put('/mi-perfil/clave',{...claves})
   aviso.value=r.data.mensaje
  }
 }catch(e){
  const r=e.response
  error.value=r?.status===429?'Demasiados intentos. Esperá un minuto.':r?.status===401?'Volvé a iniciar sesión.':Object.values(r?.data?.errors||{}).flat()[0]||r?.data?.mensaje||'No se pudo completar la solicitud. Intentá nuevamente.'
 }finally{
  if(tipo==='clave')for(const k in claves)claves[k]=''
  accion.value=''
 }
}
onMounted(()=>{perfil();compras()})
</script>
<template>
<main class="perfil">
 <div class="hoja">
  <nav><RouterLink to="/tienda"><ArrowLeft :size="18"/>Volver a la tienda</RouterLink><button :disabled="!!accion" @click="hacer('salir')"><LogOut :size="17"/>Cerrar sesión</button></nav>
  <header><span>{{nombre.charAt(0).toUpperCase()||'Y'}}</span><div><small>MI PERFIL</small><h1>{{nombre||'Mi cuenta'}}</h1><p>{{usuario?.email||ficha?.email}}</p></div></header>
  <p v-if="falloPedidos">No se pudieron consultar tus compras. <button @click="compras">Reintentar</button></p>
  <template v-else-if="pedidos">
   <div class="resumen"><article v-for="[icono,titulo,valor] in tarjetas" :key="titulo"><component :is="icono" :size="21"/>{{titulo}}<strong>{{valor}}</strong></article></div>
   <p class="nota">Los pagos en revisión siguen incluidos en el saldo hasta que la tienda los confirme.</p>
  </template>
  <p v-else>Cargando compras…</p>
  <div class="columnas">
   <section>
    <h2><UserRound/>Datos personales</h2>
    <p v-if="fallo">{{fallo}} <button @click="perfil">Reintentar</button></p>
    <form v-else-if="ficha" @submit.prevent="hacer('datos')">
     <fieldset :disabled="!!accion">
      <label>Nombre<input v-model="datos.nombre" required maxlength="255" autocomplete="given-name"></label>
      <label>Apellido<input v-model="datos.apellido" required maxlength="255" autocomplete="family-name"></label>
      <label>Teléfono<input v-model="datos.telefono" required type="tel" maxlength="20" autocomplete="tel"></label>
      <label>Dirección<textarea v-model="datos.direccion" maxlength="1000" rows="3" autocomplete="street-address"></textarea></label>
      <button class="principal">{{accion==='datos'?'Guardando…':'Guardar cambios'}}</button>
     </fieldset>
    </form>
    <p v-else>Cargando perfil…</p>
   </section>
   <div>
    <section class="historial">
     <h2><ShoppingBag/>Últimas compras</h2>
     <p v-if="pedidos?.length===0">Todavía no tenés compras registradas.</p>
     <RouterLink v-for="x in pedidos?.slice(0,3)" :key="x.p.id" class="fila" :to="{path:'/mis-pedidos',query:{aviso:String(x.p.id)}}">
      <span>Pedido #{{x.p.id}}<small>{{fecha(x.p.fecha_pedido)}}</small></span>
      <span>{{monto(x.total)}}<small>{{x.saldo?'Saldo '+monto(x.saldo):'Pagado'}}</small></span><ChevronRight :size="16"/>
     </RouterLink>
     <RouterLink class="todos" to="/mis-pedidos">Ver todos mis pedidos <ChevronRight :size="17"/></RouterLink>
    </section>
    <section>
     <details><summary><Lock :size="19"/>Cambiar contraseña</summary>
      <form @submit.prevent="hacer('clave')"><fieldset :disabled="!!accion">
       <input type="hidden" autocomplete="username" :value="usuario?.email">
       <label>Contraseña actual<input type="password" required autocomplete="current-password" v-model="claves.current_password"></label>
       <label>Nueva contraseña<input type="password" placeholder="Mínimo 8 caracteres" minlength="8" required autocomplete="new-password" v-model="claves.password"></label>
       <label>Repetí la nueva contraseña<input type="password" required minlength="8" autocomplete="new-password" v-model="claves.password_confirmation"></label>
       <p class="nota">Al guardar, se cerrarán las demás sesiones de tu cuenta.</p>
       <button class="principal">{{accion==='clave'?'Actualizando…':'Actualizar contraseña'}}</button>
      </fieldset></form>
     </details>
    </section>
   </div>
  </div>
  <p v-if="error||aviso" role="status" class="mensaje" :class="{error}">{{error||aviso}} <button aria-label="Cerrar mensaje" @click="error='';aviso=''">×</button></p>
 </div>
</main>
</template>
<style scoped>
.perfil{min-height:100vh;background:#fff6fa;color:#482038;padding:24px 16px 80px;overflow-wrap:anywhere}
.hoja{max-width:960px;margin:auto}
nav,header,button,a,h2,summary,.mensaje{display:flex;align-items:center;gap:9px}
nav,.mensaje{justify-content:space-between}
a,button,summary{font-weight:600;color:#901445;cursor:pointer}
nav{font-size:14px;flex-wrap:wrap}
header{margin:32px 0 24px;gap:18px}
header span{display:grid;place-items:center;flex:none;background:#f6d2e4;color:#99114a;border-radius:50%;width:70px;height:70px;font:bold 32px Georgia}
small{display:block;font-size:13px;color:#71495f;font-weight:400}
header small{font-weight:bold;letter-spacing:2px}
h1,h2{font:bold clamp(26px,4vw,40px)/1.25 Georgia,serif;color:#591f3b}
h2{font-size:23px;margin-bottom:12px}
.resumen,.columnas{display:grid;gap:16px;grid-template-columns:repeat(3,minmax(0,1fr))}
.columnas{grid-template-columns:repeat(2,minmax(0,1fr));align-items:start;margin-top:22px}
article,section{padding:22px;border:1px solid #eed5e1;border-radius:22px;background:#fbe4ef}
article{display:grid;gap:7px;font-weight:500}
article:nth-child(2){background:#ede7fb}
article:nth-child(3){background:#ffeddd}
strong{font-size:23px;color:#901445}
.nota{color:#71495f;font-size:14px;margin:12px 0}
section{background:#fceef5;margin-bottom:14px}
.historial{background:#f2ebfc}
.fila{padding:14px 0;border-bottom:1px solid #e2d3e5;flex-wrap:wrap}
.fila span:nth-child(2){margin-left:auto;text-align:right}
.todos{margin-top:18px}
label{display:block;margin-top:13px;font-size:14px;font-weight:600}
fieldset{min-width:0}
input,textarea{display:block;background:#fff8fb;border:1px solid #ddbccc;padding:11px;border-radius:12px;width:100%;margin-top:6px;font-size:16px;font-weight:400;color:#402233}
input[type=hidden]{display:none}
.principal{margin-top:18px;background:#99144c;color:white;width:100%;justify-content:center;border-radius:13px;padding:13px}
button:disabled{opacity:.6}
summary:after{content:'+';margin-left:auto}
details[open] summary:after{content:'−'}
.mensaje{position:fixed;bottom:16px;left:50%;transform:translateX(-50%);background:#daf4e9;color:#124f3c;border-radius:14px;padding:12px 18px;width:min(440px,90vw);box-shadow:0 5px 24px #51203b25;z-index:50}
.mensaje button{font-size:23px}
.error{background:#ffe3ec;color:#87143e}
@media(max-width:700px){.columnas{grid-template-columns:100%;gap:0}.resumen{grid-template-columns:100%;gap:8px}article{display:flex;align-items:center;padding:14px;font-size:14px;flex-wrap:wrap}strong{font-size:17px;margin-left:auto}section{padding:16px}header span{width:50px;height:50px}header{gap:10px}header p{font-size:14px}}
</style>
