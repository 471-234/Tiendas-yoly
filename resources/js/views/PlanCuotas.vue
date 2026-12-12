<script setup>
import { computed, ref } from 'vue'
import api from '../Services/auth.js'
const props = defineProps({pedido:Object, finanzas:Object, admin:Boolean})
const emit = defineEmits(['actualizar'])
const abierto = ref(false), ocupado = ref(false), error = ref(''), acepta = ref(false)
const cent = n => Math.round(Number(n || 0)*100)
const dinero = n => 'L ' + (n/100).toFixed(2)
const hoy = new Intl.DateTimeFormat('sv-SE',{timeZone:'America/Tegucigalpa'}).format(new Date())
const saldo = computed(()=>cent(props.finanzas.saldo_pendiente))
const pendiente = computed(()=>props.finanzas.pagos.filter(p=>p.estado==='pendiente_verificacion').reduce((s,p)=>s+cent(p.monto),0))
const base = computed(()=>Math.min(saldo.value,cent(props.finanzas.total)-(props.pedido.tipo_pedido==='personalizado'?cent(props.finanzas.anticipo_requerido):0)))
const activo = computed(()=>saldo.value>0 && (props.pedido.estado!=='entregado' || props.pedido.tipo_pedido==='normal') && !['cancelado','pendiente_cotizacion','cotizacion_enviada','cotizacion_rechazada'].includes(props.pedido.estado))
const filas = ref([])
function repartir(n) {
    const valor = Math.floor(base.value/n)
    filas.value = Array.from({length:n},(_,i)=>({monto:((valor+(i<base.value%n?1:0))/100).toFixed(2),fecha:filas.value[i]?.fecha||''}))
    acepta.value=false
}
const falta = computed(()=>base.value-filas.value.reduce((s,f)=>s+cent(f.monto),0))
const valido = computed(()=>filas.value.length && !falta.value && filas.value.every((f,i)=>cent(f.monto)>0 && /^\d+(\.\d{1,2})?$/.test(String(f.monto)) && f.fecha>=hoy && (!i || f.fecha>filas.value[i-1].fecha)))
const vencidas = computed(()=>props.finanzas.cuotas.filter(c=>Number(c.saldo_pendiente)>0 && c.fecha_vencimiento?.slice(0,10)<hoy).length)
async function guardar(){
    if(ocupado.value || !activo.value || (props.admin ? pendiente.value>=saldo.value : (!valido.value || !acepta.value || pendiente.value))) return
    ocupado.value=true
    error.value=''
    try {
        const ruta=props.admin?'recordatorio-pago':'plan-cuotas'
        await api.post('/pedidos/'+props.pedido.id+'/'+ruta,props.admin?{}:{cuotas:filas.value})
        emit('actualizar',props.pedido)
    } catch(e) {
        error.value=e.response?.data?.message || 'No pudimos guardar. Actualizá el pedido antes de reintentar.'
    } finally { ocupado.value=false }
}
</script>
<template>
<section v-if="activo" class="plan">
    <h4>{{ admin ? 'Seguimiento de abonos' : 'Organizá tus pagos' }}</h4>
    <p v-if="pedido.estado==='entregado'" class="aviso"><strong>Producto entregado · Saldo pendiente {{ dinero(saldo) }}</strong><br>Los abonos se descuentan cuando la administradora los confirma.</p>
    <p v-if="vencidas && pendiente<saldo">Cuotas con fecha vencida y saldo pendiente · {{ vencidas }}</p>
    <p v-if="finanzas.recordatorio_pago && pendiente<saldo" role="status" class="aviso">
        <strong>{{ admin ? 'Recordatorio publicado en Mis pedidos' : 'Mensaje de Tienda Yoly' }}</strong>
        · {{ finanzas.recordatorio_pago.slice(0,10).split('-').reverse().join('/') }}
        <template v-if="!admin"><br>Te recordamos que tenés un saldo por abonar. Podés registrar un pago por el monto que elijás. Si necesitás más tiempo, comunicate con la tienda.</template>
    </p>
    <p v-if="finanzas.plan_cliente">Cada abono confirmado cubre primero el anticipo pendiente, si corresponde, y luego las cuotas en orden de vencimiento.</p>
    <template v-if="admin && pendiente<saldo">
        <button v-if="!abierto" @click="abierto=true" type="button">Recordar pago</button>
        <div v-else><p>¿Publicar un aviso en el detalle de este pedido para la clienta?</p>
            <button type="button" :disabled="ocupado" @click="guardar">Publicar aviso</button>
            <button type="button" :disabled="ocupado" class="suave" @click="abierto=false">Volver</button>
        </div>
    </template>
    <p v-else-if="pendiente>=saldo">El saldo está en revisión. No hace falta registrar otro pago.</p>
    <template v-else-if="!admin && !finanzas.cuotas.length">
        <p>Podés abonar cualquier cantidad o elegir las fechas y montos de tus cuotas.</p>
        <p v-if="pendiente">Cuando revisemos tu comprobante podrás organizar el saldo restante.</p>
        <template v-else-if="base>0">
            <button v-if="!abierto" type="button" @click="repartir(Math.min(2,base)); abierto=true">Crear mi plan de cuotas</button>
            <div v-else>
                <p>Por distribuir · <strong>{{ dinero(base) }}</strong></p>
                <p v-if="saldo>base">El anticipo pendiente de {{ dinero(saldo-base) }} se paga aparte del plan.</p>
                <p>Elegí fechas en orden, desde hoy y sin repetir. Al cambiar la cantidad de cuotas se reparten los montos por igual.</p>
                <fieldset :disabled="ocupado" @input="acepta=false">
                    <div v-for="(f,i) in filas" :key="i" class="fila">
                        <label>Cuota {{ i+1 }} en L<input type="number" min="0.01" step="0.01" v-model="f.monto"></label>
                        <label>Vencimiento<input type="date" :min="hoy" v-model="f.fecha"></label>
                    </div>
                    <button type="button" class="suave" :disabled="filas.length<=1" @click="repartir(filas.length-1)">Quitar última</button>
                    <button type="button" class="suave" :disabled="filas.length>=Math.min(base,120)" @click="repartir(filas.length+1)">Agregar cuota</button>
                </fieldset>
                <p v-if="falta" role="status">{{ falta>0?'Falta distribuir':'Exceso' }} · {{ dinero(Math.abs(falta)) }}</p>
                <label><input type="checkbox" v-model="acepta" :disabled="!valido || ocupado"> Revisé las fechas y los montos. Entiendo que el plan queda fijo al guardarlo.</label>
                <div><button type="button" :disabled="!valido || !acepta || ocupado" @click="guardar">Guardar plan</button>
                <button type="button" class="suave" :disabled="ocupado" @click="abierto=false">Volver</button></div>
            </div>
        </template>
    </template>
    <p v-if="error" role="alert">{{ error }}</p>
</section>
</template>
<style scoped>
.plan{background:#f3ebff;border:1px solid #e8d6f3;border-radius:18px;color:#53233f;padding:18px;margin:14px 0;font-size:15px}
h4{font:600 1.35rem 'Bodoni Moda',Georgia,serif}p{margin:8px 0}.aviso{background:#fff0df;padding:12px;border-radius:12px}
.fila{display:flex;gap:12px;flex-wrap:wrap;margin:12px 0}.fila label{flex:1 1 145px;min-width:0}
.fila input{display:block;width:100%;min-width:0;border:1px solid #d5a8bf;background:#fff9fc;border-radius:10px;padding:10px}
button{background:#ad1058;color:white;border-radius:12px;padding:11px 15px;margin:8px 8px 8px 0;font-weight:600}
.suave{background:#ffe6f1;color:#861344;border:1px solid #d49db9}button:disabled{opacity:.5}input{accent-color:#ac1059}fieldset{min-width:0}
</style>
