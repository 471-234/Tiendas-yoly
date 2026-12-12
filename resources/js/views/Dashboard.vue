<script setup>
import {ref as refNegocio,onMounted as montarNegocio} from 'vue'
import apiNegocio from '../Services/auth.js'
const negocio=refNegocio({nombre:'Tienda Yoly',eslogan:'Moda y mucho más',logo:'/imagenes/logo-yoly.png'})
montarNegocio(async()=>{
 try{negocio.value=(await apiNegocio.get('/negocio')).data}catch{ /* Conservar identidad original si no hay conexión */ }
})

import AvisosYoly from './AvisosYoly.vue'
import { ref } from 'vue';
import Reportes from './Reportes.vue'
import { ChartColumn, UserRound } from 'lucide-vue-next'
import { RouterLink, useRoute, useRouter } from 'vue-router';

import {
    Store,
    Package,
    Tags,
    Users,
    ShoppingBag, Wallet,
    CalendarDays,
    LogOut,
    Menu,
    X,
    LayoutDashboard,
    ChevronRight,
    LoaderCircle,
    Settings
} from 'lucide-vue-next';

import {
    usuario,
    cerrarSesion
} from '../Services/auth.js';

const router = useRouter();
const rutaPanel = useRoute()
const enReportes = computed(()=>rutaPanel.query.vista==='reportes')

const menuAbierto = ref(false);
const cerrandoSesion = ref(false);
const error = ref('');

const cerrarMenu = () => {
    menuAbierto.value = false;
};

// Cerrar sesión de la administradora
const salir = async () => {
    if (cerrandoSesion.value) return;

    cerrandoSesion.value = true;
    error.value = '';

    try {
        await cerrarSesion();
        router.push('/login');
    } catch (err) {
        error.value = 'No se pudo cerrar sesión. Intenta nuevamente.';
    } finally {
        cerrandoSesion.value = false;
    }
};
import { computed, onMounted } from 'vue'
import { TrendingUp, Banknote, RefreshCw, Truck, Clock, CircleAlert } from 'lucide-vue-next'
import { listarPedidos } from '../Services/pedidos.js'
import { listarProductos } from '../Services/productos.js'

const pedidos=ref(null), productos=ref(null), cargando=ref(false), corte=ref(new Date())
const zona='America/Tegucigalpa'
const fechaLocal=d=>new Intl.DateTimeFormat('sv-SE',{timeZone:zona}).format(d)
const textoFecha=d=>new Intl.DateTimeFormat('es-HN',{day:'numeric',month:'short',timeZone:zona}).format(d)
const cent=n=>Math.round(Number(n)*100)
const dinero=n=>'L '+(n/100).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})
const fechaPedido=s=>s && /Z$|[+-]\d\d:\d\d$/.test(s)?fechaLocal(new Date(s)):String(s||'').slice(0,10)
function calcular(lista,ahora){
 const hoy=fechaLocal(ahora),mes=hoy.slice(0,7)
 const dias=Array.from({length:7},(_,i)=>{
  const d=new Date(ahora.getTime()-(6-i)*86400000)
  return {id:fechaLocal(d),nombre:textoFecha(d),ventas:0,cobros:0}
 })
 const porDia=new Map(dias.map(d=>[d.id,d]))
 const r={dias,ventas:0,mes:0,cobrado:0,cobradoHoy:0,deuda:0,entregado:0,revision:0,montoRevision:0,entregas:0,listos:0,vencidas:0,cotizar:0}
 for(const p of lista){
  if(p.estado==='pendiente_cotizacion')r.cotizar++
  if(['cancelado','pendiente_cotizacion','cotizacion_enviada','cotizacion_rechazada'].includes(p.estado)||!(Number(p.total)>0))continue
  const total=cent(p.total), dia=fechaPedido(p.fecha_pedido)
  if(dia===hoy)r.ventas+=total
  if(dia.startsWith(mes)&&dia<=hoy)r.mes+=total
  if(porDia.has(dia))porDia.get(dia).ventas+=total
  let abonado=0
  for(const pago of p.pagos){
   const importe=cent(pago.monto)
   if(pago.estado==='pendiente_verificacion'){r.revision++;r.montoRevision+=importe}
   if(pago.estado!=='confirmado')continue
   abonado+=importe
   // La transferencia se registra con la fecha de calendario elegida en el formulario.
   const fecha=String(pago.fecha_pago||'').slice(0,10)
   if(fecha===hoy)r.cobradoHoy+=importe
   if(fecha.startsWith(mes)&&fecha<=hoy)r.cobrado+=importe
   if(porDia.has(fecha))porDia.get(fecha).cobros+=importe
  }
  const saldo=Math.max(0,total-abonado)
  r.deuda+=saldo
  if(p.estado==='entregado')r.entregado+=saldo
  else r.entregas++
  if(p.estado==='listo_entrega')r.listos++
  if(saldo)r.vencidas+=p.cuotas.filter(c=>c.estado!=='pagada'&&c.fecha_vencimiento&&c.fecha_vencimiento.slice(0,10)<hoy).length
 }
 r.max=Math.max(1,...dias.flatMap(d=>[d.ventas,d.cobros]))
 return r
}
const resumen=computed(()=>pedidos.value?calcular(pedidos.value,corte.value):null)
const stock=computed(()=>productos.value?.filter(p=>p.estado!=='inactivo'&&(p.estado==='agotado'||Number(p.cantidad)<=3)).sort((a,b)=>Number(a.cantidad)-Number(b.cantidad)))
const tarjetas=computed(()=>{
 const r=resumen.value
 if(!r)return []
 return [
  [TrendingUp,'Ventas de hoy',r.ventas,'Por fecha del pedido','/pedidos'],
  [ShoppingBag,'Ventas del mes',r.mes,'Incluye ventas al crédito','/pedidos'],
  [Banknote,'Cobrado este mes',r.cobrado,'Hoy · '+dinero(r.cobradoHoy),'/pedidos'],
  [Wallet,'Por cobrar',r.deuda,'De entregas · '+dinero(r.entregado),'/pedidos?vista=cobros']
 ]
})
const tareas=computed(()=>{
 const r=resumen.value
 if(!r)return []
 return [[Clock,'Pagos por verificar',r.revision,dinero(r.montoRevision),'/pedidos'],
 [Truck,'Pedidos por entregar',r.entregas,r.listos+' listos para entrega','/agenda'],
 [CircleAlert,'Cuotas vencidas',r.vencidas,'Ver cuentas por cobrar','/pedidos?vista=cobros'],
 [ShoppingBag,'Pedidos por cotizar',r.cotizar,'Revisar solicitudes','/pedidos']]
})
async function actualizar(){
 if(cargando.value)return
 cargando.value=true
 try{
  const [a,b]=await Promise.allSettled([listarPedidos(),listarProductos()])
  pedidos.value=a.status==='fulfilled'&&Array.isArray(a.value)&&a.value.every(p=>Array.isArray(p.pagos)&&Array.isArray(p.cuotas))?a.value:null
  productos.value=b.status==='fulfilled'&&Array.isArray(b.value)?b.value:null
  corte.value=new Date()
 }finally{cargando.value=false}
}
onMounted(actualizar)
const fechaPanel=computed(()=>corte.value.toLocaleString('es-HN',{timeZone:zona,weekday:'long',day:'numeric',month:'long',hour:'2-digit',minute:'2-digit'}))
const seleccionado=ref(6)
</script>



<template>
    <div class="min-h-screen panel-yoly md:flex">

        <!-- Fondo oscuro para el menú móvil -->
        <div
            v-if="menuAbierto"
            @click="cerrarMenu"
            class="fixed inset-0 bg-black/40 z-40 md:hidden"
        ></div>

        <!-- Menú lateral -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-72 bg-white shadow-lg
                   transform transition-transform duration-300
                   md:translate-x-0 md:sticky md:w-64
                   md:shadow-sm flex flex-col shrink-0"
            :class="menuAbierto ? 'translate-x-0' : '-translate-x-full'"
        >

            <div class="marca-yoly">
                <img :src="negocio.logo" :alt="negocio.nombre" style="max-height:96px;object-fit:contain"><p v-if="negocio.nombre!=='Tienda Yoly'">{{negocio.nombre}}</p>
                
                <button
                    @click="cerrarMenu"
                    class="md:hidden p-2 rounded-lg hover:bg-pink-50"
                    aria-label="Cerrar menú"
                >
                    <X :size="22" class="text-gray-500" />
                </button>
            </div>

            <nav aria-label="Administración">
                <RouterLink to="/inicio" :class="{elegido:!enReportes}" @click="cerrarMenu"><LayoutDashboard :size="19"/>Inicio</RouterLink>
                <RouterLink to="/inicio?vista=reportes" :class="{elegido:enReportes}" @click="cerrarMenu"><ChartColumn :size="19"/>Reportes</RouterLink>
                <p>Ventas</p>
                <RouterLink to="/pedidos" @click="cerrarMenu"><ShoppingBag :size="19"/>Pedidos</RouterLink>
                <RouterLink to="/pedidos?vista=cobros" @click="cerrarMenu"><Wallet :size="19"/>Cuentas por cobrar</RouterLink>
                <RouterLink to="/clientes" @click="cerrarMenu"><Users :size="19"/>Clientes</RouterLink>
                <RouterLink to="/agenda" @click="cerrarMenu"><CalendarDays :size="19"/>Agenda</RouterLink>
                <p>Tienda</p>
                <RouterLink to="/productos" @click="cerrarMenu"><Package :size="19"/>Productos</RouterLink>
                <RouterLink to="/categorias" @click="cerrarMenu"><Tags :size="19"/>Categorías</RouterLink>
                <RouterLink to="/redes-sociales" @click="cerrarMenu"><Settings :size="19"/>Configuración</RouterLink>
                <RouterLink to="/perfil-admin" @click="cerrarMenu"><UserRound :size="19"/>Mi perfil</RouterLink>
                <RouterLink to="/tienda" @click="cerrarMenu"><Store :size="19"/>Ver catálogo</RouterLink>
            </nav>

            <!-- Cerrar sesión -->
            <div class="p-4 border-t border-pink-50">

                <p
                    v-if="error"
                    class="text-xs text-red-500 mb-3"
                >
                    {{ error }}
                </p>

                <button
                    @click="salir"
                    :disabled="cerrandoSesion"
                    class="flex items-center gap-3 text-gray-500
                           p-3 w-full rounded-xl hover:bg-pink-50
                           hover:text-pink-600 disabled:opacity-50"
                >

                    <LoaderCircle
                        v-if="cerrandoSesion"
                        :size="20"
                        class="animate-spin"
                    />

                    <LogOut v-else :size="20" />

                    {{ cerrandoSesion ? 'Cerrando sesión...' : 'Cerrar sesión' }}

                </button>
            </div>
        </aside>

        <!-- Contenido principal -->
        <main class="flex-1 min-w-0">

            <!-- Barra superior -->
            <header class="cabecera">
                <button class="md:hidden p-2" @click="menuAbierto=true" aria-label="Abrir menú"><Menu :size="22"/></button>
                <div class="perfil">
                    <b aria-hidden="true">{{usuario?.name?.charAt(0).toUpperCase() || 'A'}}</b>
                    <div><strong>{{usuario?.name || 'Administración'}}</strong><small>Administradora</small></div>
                </div>
                <AvisosYoly v-if="usuario?.id" :key="usuario.id" :cuenta="usuario" style="margin-left:auto"/>
                    <RouterLink to="/tienda"><Store :size="17"/>Ver tienda</RouterLink>
            </header>
            <Reportes v-if="enReportes" :pedidos="pedidos" :productos="productos" :corte="corte" :cargando="cargando" @actualizar="actualizar"/>
            <section v-else class="inicio" :aria-busy="cargando">
                <div class="linea">
                    <div><h1>Resumen de la tienda</h1><p class="fecha">{{ fechaPanel }}</p></div>
                    <button @click="actualizar" :disabled="cargando"><RefreshCw :size="17" :class="{'animate-spin':cargando}"/>{{cargando?'Actualizando…':'Actualizar'}}</button>
                </div>
                <p v-if="!cargando && !resumen" role="alert">No se pudieron leer los pedidos. Presioná Actualizar para reintentar.</p>
                <template v-if="resumen">
                    <div class="cifras">
                        <RouterLink v-for="[icono,nombre,valor,pie,ruta] in tarjetas" :key="nombre" :to="ruta">
                            <span class="etiqueta"><component :is="icono" :size="19"/>{{nombre}}</span><strong>{{dinero(valor)}}</strong><small>{{pie}}</small>
                        </RouterLink>
                    </div>
                    <div class="bloques">
                        <article class="grafica">
                            <h2>Ventas y cobros</h2>
                            <div class="leyenda"><b>Últimos 7 días</b><span>Ventas</span><span>Cobros confirmados</span></div>
                            <div class="barras">
                                <button v-for="(d,i) in resumen.dias" :key="d.id" @click="seleccionado=i" :aria-pressed="seleccionado===i" :aria-label="d.nombre+' ventas '+dinero(d.ventas)+' cobros '+dinero(d.cobros)">
                                    <span><i :style="{height:100*d.ventas/resumen.max+'%'}"></i><i :style="{height:100*d.cobros/resumen.max+'%'}"></i></span>
                                    {{d.nombre}}
                                </button>
                            </div>
                            <div class="lectura" aria-live="polite"><b>{{resumen.dias[seleccionado].nombre}}</b><span>Ventas {{dinero(resumen.dias[seleccionado].ventas)}}</span><span>Cobros {{dinero(resumen.dias[seleccionado].cobros)}}</span></div>
                            <small>Elegí un día para consultar sus ventas y cobros.</small>
                        </article>
                        <article class="pendientes"><h2>Por atender</h2>
                            <RouterLink v-for="[icono,titulo,cantidad,texto,ruta] in tareas" :key="titulo" :to="ruta" class="fila">
                                <component :is="icono" :size="20"/><span>{{titulo}}<small>{{texto}}</small></span><b>{{cantidad}}</b><ChevronRight :size="16"/>
                            </RouterLink>
                        </article>
                    </div>
                </template>
                <article class="inventario">
                    <div class="linea"><h2>Inventario por revisar</h2><RouterLink to="/productos">Ver productos →</RouterLink></div>
                    <p v-if="!productos && !cargando" role="alert">No se pudo consultar el inventario. Volvé a actualizar.</p>
                    <template v-if="stock">
                        <small>Productos agotados o con 3 unidades o menos · {{stock.length}}</small>
                        <div v-for="p in stock.slice(0,5)" :key="p.id" class="fila">
                            <Package :size="18"/><span>{{p.nombre}}</span><b>{{p.estado==='agotado' && Number(p.cantidad)>0?'Revisar estado · '+p.cantidad+' uds.': Number(p.cantidad)<=0?'Agotado':p.cantidad+' uds.'}}</b>
                        </div>
                        <p v-if="!stock.length">No hay productos con pocas existencias.</p>
                    </template>
                </article>
                <p class="aclaracion">Solo los pagos confirmados reducen el saldo pendiente.</p>
            </section>
        </main>
    </div>
</template>
<style scoped>
.panel-yoly {
    --rosa-panel: #faeef4;
    --borde-panel: #ead4df;
    background: #fdf7fa;
}
.panel-yoly aside > div:last-child { border-color: var(--borde-panel); }

aside,main>header{background:var(--rosa-panel);color:#5a203b}
aside h1,.inicio h1,.inicio h2{font-family:'Bodoni Moda',Georgia,serif;color:#592139;font-weight:600;line-height:1.2}
aside nav a{color:#60384e}aside nav a:hover,aside nav .elegido{background:#f6d1e5;color:#920a4b}
aside .text-gray-400,header .text-gray-400{color:#775565}
.inicio{display:grid;gap:20px;padding:clamp(15px,3vw,38px);max-width:1500px;margin:auto;color:#512539;font-size:15px;container-type:inline-size;grid-template-columns:minmax(0,1fr)}
.inicio h1{font-size:clamp(1.85rem,3vw,2.65rem)}.inicio h2{font-size:1.48rem}
.fecha{color:#92305b;font-size:.87rem;margin-bottom:6px}
.linea,.leyenda,.lectura,.fila,.linea button{display:flex;align-items:center;gap:12px}
.linea,.leyenda,.lectura{flex-wrap:wrap}.linea{justify-content:space-between}
.linea button{background:#9b124e;color:white;border-radius:12px;padding:12px 18px}
.cifras,.bloques{display:grid;gap:16px;grid-template-columns:repeat(4,minmax(0,1fr))}
.cifras a,article{border-radius:20px;border:1px solid #efd2df;padding:20px;background:#fbe3ef;min-width:0}
.cifras a{display:flex;flex-direction:column;gap:8px;overflow-wrap:anywhere}
.cifras a:nth-child(2),.pendientes{background:#f1eafd;border-color:#e4d6f6}
.cifras a:nth-child(3){background:#e3f5ee;border-color:#c9e5d9}.cifras a:nth-child(4){background:#ffeddd;border-color:#f4d9c0}
.cifras strong,.fila b{color:#8d124a;font-variant-numeric:tabular-nums}.cifras strong{font-size:clamp(1.05rem,2cqw,1.6rem);margin-top:auto}
.inicio small,.aclaracion{display:block;color:#694c5b;font-size:.82rem}.inicio :deep(svg){color:#a71157;flex-shrink:0}.linea button :deep(svg){color:white}
.bloques{grid-template-columns:minmax(0,1.55fr) minmax(0,1fr)}.grafica{background:#fcecf3}
.leyenda{margin:16px 0;font-size:.82rem}.leyenda span:before{content:'';display:inline-block;border-radius:4px;background:#ad1458;width:11px;height:11px;margin-right:6px}
.leyenda span+span:before,.barras i+i{background:#8153ac}
.barras{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:3px}
.barras button{padding:6px 1px;border-radius:10px;font-size:12px;overflow-wrap:anywhere}
.barras button[aria-pressed=true]{background:#f7d3e5;font-weight:bold}
.barras button span{display:flex;align-items:end;justify-content:center;height:142px;border-bottom:1px solid #cb9bb3;gap:3px;margin-bottom:6px}
.barras i{width:27%;max-width:20px;background:#ad1458;border-radius:6px 6px 0 0}
.lectura{margin:15px 0;font-size:.88rem}.fila{padding:13px 0;border-bottom:1px solid #66223b1c}.fila:last-child{border:0}
.fila span{flex:1;overflow-wrap:anywhere}.fila b{font-size:1.02rem}
.inventario{background:#fbe7f0}.inventario .linea{margin-bottom:7px}.linea a{color:#a50c50;font-weight:600}
.inicio a:hover,.barras button:hover{box-shadow:0 0 0 2px #ce86aa}.inicio :focus-visible{outline:3px solid #9b124e;outline-offset:2px}
@container(max-width:900px){.cifras{grid-template-columns:repeat(2,minmax(0,1fr))}.bloques{grid-template-columns:1fr}}
@container(max-width:520px){.cifras a,article{padding:13px}.cifras{gap:10px}.cifras a{font-size:14px}.fila{gap:7px}.barras button{font-size:11px}}
@container(max-width:320px){.cifras{grid-template-columns:1fr}}
aside{background:var(--rosa-panel);color:#39162a;border-right:1px solid var(--borde-panel);max-width:100vw}
.marca-yoly{position:relative;padding:14px 12px 12px;text-align:center;border-bottom:1px solid var(--borde-panel)}
.marca-yoly img{display:block;width:100%;height:auto;margin:auto}
.marca-yoly p,aside nav>p.text-gray-400{font-size:12px;color:#63324b;font-weight:700;letter-spacing:.09em;text-transform:uppercase}
.marca-yoly button{position:absolute;top:4px;right:4px}
aside{height:100vh;height:100dvh;align-self:flex-start;top:0}
aside nav{flex:1;overflow-y:auto;padding:12px 14px;scrollbar-width:thin;min-height:0}
aside nav p{font-size:11px;text-transform:uppercase;letter-spacing:.14em;font-weight:700;color:#714358;margin:17px 12px 5px}
aside nav a{display:flex;gap:11px;align-items:center;min-height:43px;border-radius:12px;padding:8px 12px;margin-bottom:3px;font-size:15px}
aside>div:last-child{padding:8px 14px}
.cabecera,.perfil,.cabecera a,.etiqueta{display:flex;align-items:center;gap:10px}
.cabecera{padding:10px clamp(14px,3vw,38px);background:var(--rosa-panel);border-bottom:1px solid var(--borde-panel)}
.perfil,.perfil div{min-width:0}
.perfil strong{display:block;text-overflow:ellipsis;white-space:nowrap;overflow:hidden;font-size:15px}
.perfil small{display:block;color:#774459;font-size:12px}
.perfil b{border-radius:50%;background:#f6cedf;color:#821342;width:38px;height:38px;display:grid;place-items:center;flex:none}
.cabecera a{margin-left:0;padding:8px 12px;font-weight:600;color:#821342;border-radius:12px;border:1px solid #e8bbcf;font-size:14px;white-space:nowrap}
.inicio{padding-block:22px;gap:17px}
.inicio .fecha{margin:5px 0 0;color:#745164}
.inicio .fecha:first-letter{text-transform:uppercase}
.cifras a{padding:16px;gap:7px}
.etiqueta{font-weight:600;font-size:14px}
.etiqueta :deep(svg){background:#ffffff82;border-radius:10px;padding:7px;width:33px;height:33px}
.cifras a:nth-child(2) :deep(svg){color:#7043a1}
.cifras a:nth-child(3) :deep(svg){color:#176958}
.cifras a:nth-child(4) :deep(svg){color:#a2481d}
.pendientes .fila b{border-radius:10px;background:#e8d9f8;padding:4px 9px;min-width:30px;text-align:center}
.barras{border-top:1px dashed #e9bdd1;padding-top:4px}
.lectura{background:#f9dfea;border-radius:12px;padding:10px 12px}
@media(max-height:740px){aside nav a{min-height:38px;padding-block:6px}aside nav p{margin-top:9px}.marca-yoly{padding-block:7px}}
@container(max-width:520px){.cifras a{padding:11px}.etiqueta{align-items:flex-start;flex-direction:column;gap:5px}.inicio .linea button{padding:9px 13px}}
aside nav a,aside>div:last-child button{color:#38172b;font-weight:600;background:transparent}
aside :deep(svg){color:#8e174c}
aside nav a:hover,aside>div:last-child button:hover{background:#f3dce7;color:#671136}
aside nav a.elegido{background:#9b124e;color:#fff}
aside nav a.elegido :deep(svg){color:#fff}
aside :focus-visible{outline:3px solid #871145;outline-offset:2px}
@media(max-width:767px){.marca-yoly{padding-inline:36px}}
.inicio .aclaracion {
    margin: 0;
    padding: 11px 16px;
    background: #f0e6fa;
    color: #54294d;
    border-left: 3px solid #92518e;
    border-radius: 10px;
    font-size: .875rem;
    line-height: 1.5;
}
@media print {
  .panel-yoly:has(.reportes) {display:block;background:white}
  .panel-yoly:has(.reportes) aside,.panel-yoly:has(.reportes) .cabecera {display:none}
}
</style>
