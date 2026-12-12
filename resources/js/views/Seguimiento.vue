<script setup>
import {ref as refNegocio,onMounted as montarNegocio} from 'vue'
import apiNegocio from '../Services/auth.js'
const negocio=refNegocio({nombre:'Tienda Yoly',eslogan:'Moda y mucho más',logo:'/imagenes/logo-yoly.png'})
montarNegocio(async()=>{
 try{negocio.value=(await apiNegocio.get('/negocio')).data}catch{ /* Conservar identidad original si no hay conexión */ }
})

function fechaLocalPedido(valor) {
    if (!valor || !/Z$|[+-]\d\d:\d\d$/.test(valor)) return fecha(valor)
    const instante = new Date(valor)
    if (Number.isNaN(instante.getTime())) return fecha(valor)
    const local = new Intl.DateTimeFormat('sv-SE', {timeZone:'America/Tegucigalpa'}).format(instante)
    return local.split('-').reverse().join('/')
}

import { ref, computed } from 'vue';
import { RouterLink } from 'vue-router';
import { Check, Search, Package, CalendarDays, ArrowLeft, LoaderCircle } from 'lucide-vue-next';
import { consultarSeguimiento } from '../Services/pedidos.js';

const codigo = ref('');
const pedido = ref(null);
const cargando = ref(false);
const error = ref('');
const estados = {
    pendiente_cotizacion: 'Pendiente de cotización',
    cotizacion_enviada: 'Cotización enviada',
    cotizacion_rechazada: 'Cotización rechazada',
    pago_completado: 'Pago completado',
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
function precio(pedido, valor) {
    if (pedido.tipo_pedido === 'personalizado' &&
        (pedido.estado === 'pendiente_cotizacion' ||
         (pedido.estado === 'cancelado' && Number(pedido.total) === 0))) {
        return pedido.estado === 'cancelado' ? 'Sin cotización' : 'Por cotizar';
    }
    return moneda(valor);
}

function anticipo(pedido) {
    if (pedido.tipo_pedido !== 'personalizado') return 'No aplica';
    switch (pedido.estado) {
        case 'pendiente_cotizacion': return 'Por cotizar';
        case 'cotizacion_enviada': return 'Pendiente de aceptación';
        case 'cotizacion_rechazada':
        case 'cancelado': return 'No aplica';
        default: return moneda(pedido.anticipo_requerido);
    }
}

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
function recorrido(p) {
 const especial=p.tipo_pedido==='personalizado'
 const etapas=especial?['Cotización','Anticipo','Proveedor','En tienda','Listo','Entregado']:['Pedido recibido','Listo para entrega','Entregado']
 const pasos=especial?{pendiente_cotizacion:0,cotizacion_enviada:0,pendiente_pago:1,anticipo_recibido:1,solicitado_proveedor:2,recibido_tienda:3,listo_entrega:4,entregado:5}:{pendiente_pago:0,pago_completado:0,listo_entrega:1,entregado:2}
 const ayuda={
 pendiente_cotizacion:'La tienda está preparando el precio de tu pedido.',
 cotizacion_enviada:'Entrá a Mis pedidos para revisar y responder la cotización.',
 pendiente_pago:especial?'Revisá el anticipo requerido y los pagos en verificación en Mis pedidos.':'En Mis pedidos podés consultar tus abonos y registrar un pago.',
 anticipo_recibido:'El siguiente paso es solicitar tu producto al proveedor.',
 solicitado_proveedor:'La tienda espera recibir tu producto del proveedor.',
 recibido_tienda:'Tu producto llegó a la tienda. Falta que esté listo para la entrega.',
 pago_completado:'Tu pago está completo. Esperá la confirmación de que tu pedido está listo.',
 listo_entrega:especial?'Coordiná la entrega con la tienda y verificá que el pago esté completo.':'Ya podés coordinar la entrega con la tienda.',
 entregado:'La tienda registró la entrega. Podés consultar tus pagos en Mis pedidos.',
 cancelado:'Este pedido se canceló. Si tenés dudas, comunicate con la tienda.',
 cotizacion_rechazada:'La cotización fue rechazada. Podés consultar otras opciones en la tienda.'
 }
 return {etapas,actual:pasos[p.estado]??-1,ayuda:ayuda[p.estado]||'Consultá con la tienda para conocer el siguiente paso.'}
}
const ruta=computed(()=>pedido.value?recorrido(pedido.value):null)
</script>

<template>
    <main class="min-h-screen ruta-yoly p-4 sm:p-8">
        <div class="max-w-3xl mx-auto space-y-6">
            <RouterLink to="/tienda" class="inline-flex items-center gap-2 text-pink-600"><ArrowLeft :size="18" /> Volver a la tienda</RouterLink>
            <img :src="negocio.logo" :alt="negocio.nombre" class="marca"/>
            <section class="tarjeta rounded-3xl border border-pink-100 shadow-sm p-5 sm:p-8">
                <div class="text-center mb-6">
                    <div v-if="!pedido" class="mx-auto w-16 h-16 rounded-full bg-pink-100 text-pink-600 flex items-center justify-center mb-4"><Package :size="30"/></div>
                    <h1 class="text-2xl font-bold text-gray-800">Seguí tu pedido</h1>
                    <p class="text-gray-500 mt-2">Ingresá tu código de seguimiento para conocer el estado de tu compra.</p>
                </div>
                <form @submit.prevent="buscarPedido" class="space-y-3">
                    <label for="codigo" class="block text-sm font-medium text-gray-700">Código de seguimiento</label>
                    <input id="codigo" v-model="codigo" @input="pedido=null;error=''" maxlength="12" required :disabled="cargando" autocomplete="off" placeholder="ABC123XYZ456" class="w-full uppercase rounded-xl border border-pink-200 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-pink-300" />
                    <button :disabled="cargando" class="w-full rounded-xl bg-[#98104c] text-white py-3 flex items-center justify-center gap-2 hover:bg-[#7e103f] disabled:opacity-50"><LoaderCircle v-if="cargando" class="animate-spin" :size="20"/><Search v-else :size="20"/>{{ cargando ? 'Consultando...' : 'Consultar pedido' }}</button>
                </form>
                <p v-if="error" role="alert" class="mt-4 rounded-xl bg-red-50 p-3 text-red-700">{{ error }}</p>
            </section>
            <section v-if="pedido" class="tarjeta rounded-3xl border border-pink-100 shadow-sm p-5 sm:p-8 space-y-6" aria-live="polite">
                <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-sm text-gray-500">Código de seguimiento</p><h2 class="font-bold text-xl text-gray-800">{{ pedido.codigo_seguimiento }}</h2></div><span v-if="ruta.actual>=0" class="paso">Etapa {{ruta.actual+1}} de {{ruta.etapas.length}}</span></div>
                <div class="avance" :class="{finalizado:pedido.estado==='entregado',cerrado:ruta.actual<0}">
                    <div class="estado"><Package :size="23"/><h3>{{ nombreEstado(pedido.estado) }}</h3></div>
                    <p>{{ ruta.ayuda }}</p>
                    <ol v-if="ruta.actual>=0" aria-label="Avance de la entrega">
                        <li v-for="(paso,i) in ruta.etapas" :key="paso" :class="{hecho:i<ruta.actual,actual:i===ruta.actual}" :aria-current="i===ruta.actual?'step':undefined">
                            <b><Check v-if="i<ruta.actual || pedido.estado==='entregado'" :size="17"/><template v-else>{{i+1}}</template></b>
                            <span>{{paso}}</span>
                        </li>
                    </ol>
                    <div class="entrega" v-if="ruta.actual>=0 && pedido.estado!=='entregado'"><CalendarDays :size="18"/> Entrega prevista · {{fecha(pedido.fecha_entrega_prevista)}}</div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div v-for="dato in [['Tipo de pedido', pedido.tipo_pedido === 'personalizado' ? 'Personalizado' : 'Normal'], ['Fecha del pedido', fechaLocalPedido(pedido.fecha_pedido)], ['Total', precio(pedido, pedido.total)], ['Anticipo requerido', anticipo(pedido)]]" :key="dato[0]" class="rounded-xl bg-pink-50 p-4"><p class="text-sm text-gray-500">{{ dato[0] }}</p><p class="font-semibold text-gray-800">{{ dato[1] }}</p></div>
                </div>
                <div><h3 class="font-bold text-gray-800 mb-3">Productos del pedido</h3><p v-if="!pedido.detalles?.length" class="text-sm text-gray-500">No hay productos registrados todavía.</p><div v-for="(detalle,i) in pedido.detalles" :key="i" class="flex justify-between gap-3 border-b border-pink-100 py-3"><div><p class="font-medium text-gray-800">{{ detalle.nombre_producto }}</p><p class="text-sm text-gray-500">{{ detalle.cantidad }} × {{ precio(pedido, detalle.precio_unitario) }}</p></div><span class="font-semibold text-gray-800">{{ precio(pedido, detalle.subtotal) }}</span></div></div>
                <div v-if="pedido.cuotas?.length"><h3 class="font-bold text-gray-800 mb-3">Cuotas</h3><p v-if="!pedido.cuotas?.length" class="text-sm text-gray-500">No hay cuotas registradas.</p><div v-for="(cuota,i) in pedido.cuotas" :key="i" class="flex flex-wrap justify-between gap-3 border-b border-pink-100 py-3"><div><p class="font-medium text-gray-800">Cuota {{ cuota.numero_cuota }}</p><p class="text-sm text-gray-500">Vence: {{ fecha(cuota.fecha_vencimiento) }}</p></div><div class="text-right"><p class="font-semibold text-gray-800">{{ moneda(cuota.monto) }}</p><p class="text-sm text-pink-700">{{ nombreEstado(cuota.estado) }}</p></div></div></div>
                <p class="text-xs text-gray-500">La fecha de entrega es estimada. No compartás tu código de seguimiento con otras personas.</p>
            </section>
        </div>
    </main>
</template>
<style scoped>
.ruta-yoly{background:#fdf4f8;color:#492238;overflow-wrap:anywhere}
.marca{display:block;margin:12px auto 24px;width:195px;height:68px;object-fit:contain}
.tarjeta{background:#fff9fc;border-color:#eed6e3}
.ruta-yoly h1,.estado h3{font:bold clamp(24px,4vw,32px)/1.2 Georgia,serif;color:#562039}
.ruta-yoly input{background:#fef1f7;color:#512039;letter-spacing:.08em}
.paso{background:#eee5fa;color:#663889;border-radius:24px;padding:7px 14px;font-weight:600;font-size:14px}
.avance{--vino:#99134e;background:#f9e3ee;padding:22px;border-radius:20px}
.finalizado{background:#e2f5ed;--vino:#18624e}
.cerrado{background:#ffe6eb}
.estado,.entrega{display:flex;align-items:center;gap:9px;color:var(--vino)}
.estado h3{font-size:24px;color:inherit}
.avance p{margin-top:9px;font-size:15px}
.entrega{font-size:14px;font-weight:600;padding-top:16px;border-top:1px solid #a94b782e}
ol{display:flex;padding:0;list-style:none;margin:24px 0 14px}
li{flex:1;position:relative;display:flex;align-items:center;flex-direction:column;text-align:center;gap:7px;font-size:13px;color:#614454}
li:not(:last-child)::after{content:"";position:absolute;top:15px;left:50%;width:100%;height:2px;background:#cfb6c7}
li.hecho::after{background:var(--vino)}
li b{display:grid;place-items:center;position:relative;z-index:1;width:32px;height:32px;border-radius:50%;background:#fff6fb;border:1px solid #c7aabb}
.hecho b,.actual b{background:var(--vino);border-color:var(--vino);color:white}
.actual{font-weight:bold;color:var(--vino)}
.actual b{outline:3px solid #ffffffb0}
@media(max-width:640px){
.avance{padding:16px}
ol{flex-direction:column;margin:16px 0}
li{flex-direction:row;gap:14px;font-size:14px}
li:not(:last-child){padding-bottom:12px}
li:not(:last-child)::after{left:15px;top:16px;height:100%;width:2px}
}
</style>
