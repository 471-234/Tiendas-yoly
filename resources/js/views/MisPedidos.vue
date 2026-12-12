<script setup>
import {ref as refNegocio,onMounted as montarNegocio} from 'vue'
import apiNegocio from '../Services/auth.js'
const negocio=refNegocio({nombre:'Tienda Yoly',eslogan:'Moda y mucho más',logo:'/imagenes/logo-yoly.png'})
montarNegocio(async()=>{
 try{negocio.value=(await apiNegocio.get('/negocio')).data}catch{ /* Conservar identidad original si no hay conexión */ }
})

import ReciboPago from './ReciboPago.vue'
function fechaLocalPedido(valor) {
    if (!valor || !/Z$|[+-]\d\d:\d\d$/.test(valor)) return fecha(valor)
    const instante = new Date(valor)
    if (Number.isNaN(instante.getTime())) return fecha(valor)
    const local = new Intl.DateTimeFormat('sv-SE', {timeZone:'America/Tegucigalpa'}).format(instante)
    return local.split('-').reverse().join('/')
}

import PlanCuotas from './PlanCuotas.vue';
import { ref, computed, onMounted, nextTick } from 'vue';
import { registrarPago } from '../Services/pagos.js';
import { RouterLink } from 'vue-router';
import { usarDescargaComprobante } from '../Services/comprobantes.js';
const { descargando, errorDescarga, descargarComprobante } = usarDescargaComprobante();

import {
    ArrowLeft,
    ShoppingBag,
    Search,
    Eye,
    X,
    Package,
    CalendarDays,
    LoaderCircle,
    RefreshCw,
    CreditCard,
    Download,
    XCircle
} from 'lucide-vue-next';
import {
    listarPedidos,
    obtenerPedido,
    obtenerFinanzasPedido,
    aceptarCotizacion,
    rechazarCotizacion,
    cancelarPedido,
    consultarTerminosAnticipo,
    aceptarTerminosAnticipo
} from '../Services/pedidos.js';

// VARIABLES
const pedidos = ref([]);
const busqueda = ref('');
const filtroEstado = ref('');
const cargando = ref(false);
const error = ref('');

const modalAbierto = ref(false);
const pedidoSeleccionado = ref(null);
const finanzas = ref(null);
const cargandoDetalle = ref(false);
const errorDetalle = ref('');
const errorFinanzas = ref('');

let solicitudDetalle = 0;

// ESTADOS DE LOS PEDIDOS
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
    cancelado: 'Cancelado'
};

// MOSTRAR ESTADO
function nombreEstado(estado) {
    return estados[estado] || estado;
}

// COLORES DE LOS ESTADOS
function claseEstado(estado) {
    const colores = {
        pendiente_cotizacion: 'bg-yellow-100 text-yellow-700',
        cotizacion_enviada: 'bg-purple-100 text-purple-700',
        cotizacion_rechazada: 'bg-red-100 text-red-700',
        pago_completado: 'bg-green-100 text-green-700',
        pendiente_pago: 'bg-yellow-100 text-yellow-700',
        anticipo_recibido: 'bg-blue-100 text-blue-700',
        solicitado_proveedor: 'bg-purple-100 text-purple-700',
        recibido_tienda: 'bg-indigo-100 text-indigo-700',
        listo_entrega: 'bg-cyan-100 text-cyan-700',
        entregado: 'bg-green-100 text-green-700',
        cancelado: 'bg-red-100 text-red-700'
    };

    return colores[estado] || 'bg-gray-100 text-gray-600';
}

// FORMATO DE MONEDA
function moneda(valor) {
    return new Intl.NumberFormat('es-HN', {
        style: 'currency',
        currency: 'HNL'
    }).format(Number(valor || 0));
}

// FORMATO DE FECHA
function fecha(valor) {
    if (!valor) return 'Por definir';

    const partes = valor.slice(0, 10).split('-');

    return `${partes[2]}/${partes[1]}/${partes[0]}`;
}

// TIPO DE PEDIDO
function tipoPedido(tipo) {
    return tipo === 'personalizado'
        ? 'Personalizado'
        : 'Normal';
}

// CONSULTAR LOS PEDIDOS DEL CLIENTE
async function cargarPedidos() {
    cargando.value = true;
    error.value = '';

    try {
        const respuesta = await listarPedidos();

        pedidos.value = Array.isArray(respuesta)
            ? respuesta
            : respuesta.data || [];

    } catch (e) {
        error.value =
            e.response?.data?.message ||
            'No se pudieron cargar tus pedidos.';
    } finally {
        cargando.value = false;
    }
}

// BUSCAR Y FILTRAR PEDIDOS
const pedidosFiltrados = computed(() => {
    const texto = busqueda.value.trim().toLowerCase();

    return pedidos.value.filter(pedido => {
        const coincideBusqueda =
            !texto ||
            String(pedido.id).includes(texto) ||
            String(pedido.codigo_seguimiento || '')
                .toLowerCase()
                .includes(texto);

        const coincideEstado =
            !filtroEstado.value ||
            pedido.estado === filtroEstado.value;

        return coincideBusqueda && coincideEstado;
    });
});

// CONTADORES
const totalPedidos = computed(() => pedidos.value.length);

const pedidosActivos = computed(() =>
    pedidos.value.filter(p =>
        !['entregado', 'cancelado', 'cotizacion_rechazada'].includes(p.estado)
    ).length
);

const pedidosEntregados = computed(() =>
    pedidos.value.filter(p =>
        p.estado === 'entregado'
    ).length
);

// INFORMACIÓN FINANCIERA
const totalPagado = computed(() => {
    if (finanzas.value?.total_pagado != null) return Number(finanzas.value.total_pagado);
    const pagos = finanzas.value?.pagos ??
        pedidoSeleccionado.value?.pagos ?? [];

    return pagos
        .filter(p => p.estado === 'confirmado')
        .reduce((total, p) => total + Number(p.monto || 0), 0);
});

const saldoPendiente = computed(() => {
    if (finanzas.value?.saldo_pendiente != null) return Number(finanzas.value.saldo_pendiente);
    return Math.max(
        0,
        Number(pedidoSeleccionado.value?.total || 0)
        - totalPagado.value
    );
});

const cuotasPedido = computed(() =>
    finanzas.value?.cuotas ??
    pedidoSeleccionado.value?.cuotas ?? []
);

const pagosPedido = computed(() =>
    finanzas.value?.pagos ??
    pedidoSeleccionado.value?.pagos ?? []
);

    // CONSULTAR DETALLES DE UN PEDIDO
    async function verPedido(pedido) {
            if (
        consultandoTerminos.value ||
        procesandoTerminos.value
    ) return;

    modalTerminos.value = false;
    terminosAnticipo.value = null;
    terminosAceptados.value = false;
    errorTerminos.value = '';

    modalCancelacion.value = false;
    motivoCancelacion.value = '';
    errorCancelacion.value = '';
    mensajeCancelacion.value = '';

    confirmacion.value = null;
    const solicitud = ++solicitudDetalle;
    errorCotizacion.value = ''; mensajeCotizacion.value = '';
    errorDescarga.value = '';
    formularioPagoAbierto.value = false; errorPago.value = ''; mensajePago.value = '';

    modalAbierto.value = true;
    pedidoSeleccionado.value = null;
    finanzas.value = null;
    errorDetalle.value = '';
    errorFinanzas.value = '';
    cargandoDetalle.value = true;

    try {
        const resultados = await Promise.allSettled([
            obtenerPedido(pedido.id),
            obtenerFinanzasPedido(pedido.id)
        ]);

        if (solicitud !== solicitudDetalle) return;

        if (resultados[0].status === 'fulfilled') {
            const respuesta = resultados[0].value;

            pedidoSeleccionado.value =
                respuesta.pedido ??
                respuesta.data ??
                respuesta;
        } else {
            errorDetalle.value =
                resultados[0].reason?.response?.data?.message ||
                'No se pudo consultar el pedido.';
        }

        if (resultados[1].status === 'fulfilled') {
            const respuesta = resultados[1].value;

            finanzas.value = respuesta.pedido;
            if (!finanzas.value) {
                errorFinanzas.value = 'La respuesta financiera no contiene los datos del pedido.';
            }
        } else {
            errorFinanzas.value =
                'No se pudo cargar el resumen financiero.';
        }

    } finally {
        if (solicitud === solicitudDetalle) {
            cargandoDetalle.value = false;
        }
    }
}

// CERRAR VENTANA DE DETALLES
function cerrarModal() {
        if (
        consultandoTerminos.value ||
        procesandoTerminos.value
    ) return;

    if (modalTerminos.value) {
        cerrarModalTerminos();
        return;
    }

    if (
        procesandoPago.value ||
        procesandoCotizacion.value ||
        procesandoCancelacion.value ||
        confirmacion.value
    ) return;

    if (modalCancelacion.value) {
        cerrarModalCancelacion();
        return;
    }

    solicitudDetalle++;

    modalAbierto.value = false;
    pedidoSeleccionado.value = null;
    finanzas.value = null;
    cargandoDetalle.value = false;
    errorDetalle.value = '';
    errorFinanzas.value = '';
}

// CARGAR AL INGRESAR A LA PÁGINA
import { useRoute as rutaAvisos } from 'vue-router'
import { nextTick as tickAviso } from 'vue'
const destinoAviso = rutaAvisos()
onMounted(async () => {
    await cargarPedidos()
    const id = destinoAviso.query.aviso
    if (!id) return
    const pedido = pedidos.value.find(p => String(p.id) === id)
    if (!pedido) return
    await verPedido(pedido)
    const pago = destinoAviso.query.pago
    if (pago !== 'seccion' && (!pago || !/^\d+$/.test(pago))) return
    await tickAviso()
    const fila = document.getElementById('abono-aviso-' + pago)
    const objetivo = fila || document.getElementById('pagos-aviso')
    if (objetivo) {
        objetivo.scrollIntoView({block:'center', inline:'nearest'})
        objetivo.focus({preventScroll:true})
        objetivo.animate?.([{backgroundColor:'#f7cce2'}, {backgroundColor:'transparent'}], 2400)
    }
});

// TÉRMINOS Y CONDICIONES DEL ANTICIPO 
const modalTerminos = ref(false);
const terminosAnticipo = ref(null);
const terminosAceptados = ref(false);
const consultandoTerminos = ref(false);
const procesandoTerminos = ref(false);
const errorTerminos = ref('');

// GESTIÓN DE PAGOS 
const procesandoPago = ref(false);
const formularioPagoAbierto = ref(false);
const errorPago = ref('');
const mensajePago = ref('');
const formularioPago = ref({});
const hoyPago = () => new Intl.DateTimeFormat('en-CA', {timeZone:'America/Tegucigalpa',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
const centavosPago = n => Math.round(Number(n || 0) * 100);
const pagosReservados = computed(() => (finanzas.value?.pagos || []).filter(p => p.estado === 'pendiente_verificacion').reduce((s,p) => s + centavosPago(p.monto),0));
const disponiblePago = computed(() => Math.max(0, centavosPago(finanzas.value?.saldo_pendiente) - pagosReservados.value)/100);
const cuotasDisponibles = computed(() => (finanzas.value?.cuotas || []).map(c => ({...c, disponible: Math.max(0, centavosPago(c.saldo_pendiente) - (finanzas.value?.pagos || []).filter(p => String(p.cuota_id) === String(c.id) && p.estado === 'pendiente_verificacion').reduce((s,p)=>s+centavosPago(p.monto),0))/100})).filter(c=>c.disponible>0));
const limitePago = computed(() => formularioPago.value.cuota_id ? Math.min(disponiblePago.value, cuotasDisponibles.value.find(c=>String(c.id)===String(formularioPago.value.cuota_id))?.disponible || 0) : disponiblePago.value);
const cotizacionBloqueada = computed(() => pedidoSeleccionado.value?.tipo_pedido === 'personalizado' && ['pendiente_cotizacion', 'cotizacion_enviada', 'cotizacion_rechazada'].includes(pedidoSeleccionado.value.estado));
const puedeRegistrarPago = computed(() => !!finanzas.value && !!pedidoSeleccionado.value && pedidoSeleccionado.value.estado !== 'cancelado' && !cotizacionBloqueada.value && !procesandoCotizacion.value && disponiblePago.value > 0);
const procesandoCotizacion = ref(false);
const errorCotizacion = ref('');
const mensajeCotizacion = ref('');
const confirmacion = ref(null);
const anticipoFaltante = computed(() => Math.max(0, centavosPago(pedidoSeleccionado.value?.anticipo_requerido) - centavosPago(totalPagado.value)) / 100);
function solicitarCotizacion(aceptar) {
    if (procesandoCotizacion.value || procesandoPago.value || confirmacion.value || pedidoSeleccionado.value?.estado !== 'cotizacion_enviada') return;
    confirmacion.value = { tipo: aceptar ? 'aceptar' : 'rechazar', id: pedidoSeleccionado.value.id, monto: Number(pedidoSeleccionado.value.total) };
}
function cancelarConfirmacion() { confirmacion.value = null; }
async function confirmarAccion() {
    const accion = confirmacion.value;
    confirmacion.value = null;
    if (!accion || accion.id !== pedidoSeleccionado.value?.id) return;
    if (accion.tipo === 'pago') await guardarPago(true);
    else await responderCotizacion(accion.tipo === 'aceptar');
}
async function responderCotizacion(aceptar) {
    const pedido = pedidoSeleccionado.value;
    if (!pedido || pedido.tipo_pedido !== 'personalizado' || pedido.estado !== 'cotizacion_enviada' || procesandoCotizacion.value || procesandoPago.value) return;
    procesandoCotizacion.value = true;
    errorCotizacion.value = ''; mensajeCotizacion.value = '';
    try {
        const respuesta = await (aceptar ? aceptarCotizacion(pedido.id) : rechazarCotizacion(pedido.id));
        await verPedido({ id: pedido.id });
        await cargarPedidos();
        mensajeCotizacion.value = respuesta.message || (aceptar ? 'Cotización aceptada.' : 'Cotización rechazada.');
    } catch (e) {
        errorCotizacion.value = errorOperacionPago(e);
    } finally {
        procesandoCotizacion.value = false;
    }
}
// VERIFICAR TÉRMINOS ANTES DE REGISTRAR UN PAGO
const formularioNuevo = ref(null);
async function reintentarPago() {
    if (!formularioPagoAbierto.value) await abrirFormularioPago();
    await nextTick();
    formularioNuevo.value?.scrollIntoView({block: 'center'});
}

async function abrirFormularioPago() {

    if (
        !puedeRegistrarPago.value ||
        procesandoPago.value ||
        consultandoTerminos.value ||
        procesandoTerminos.value ||
        modalTerminos.value ||
        modalCancelacion.value ||
        procesandoCancelacion.value ||
        confirmacion.value
    ) return;

    errorPago.value = '';
    mensajePago.value = '';

    const pedido = pedidoSeleccionado.value;

    // PEDIDOS NORMALES O CON ANTICIPO COMPLETADO
    if (
        pedido.tipo_pedido !== 'personalizado' ||
        anticipoFaltante.value <= 0
    ) {
        mostrarFormularioPago();
        return;
    }

    // CONSULTAR TÉRMINOS DEL ANTICIPO
    consultandoTerminos.value = true;

    try {

        const respuesta = await consultarTerminosAnticipo(pedido.id);

        if (pedidoSeleccionado.value?.id !== pedido.id) return;

        // SI YA ACEPTÓ, CONTINUAR AL PAGO
        if (respuesta.aceptado === true) {
            mostrarFormularioPago();
            return;
        }

        // MOSTRAR VENTANA DE TÉRMINOS
        terminosAnticipo.value = respuesta;
        terminosAceptados.value = false;
        errorTerminos.value = '';
        modalTerminos.value = true;

    } catch (e) {

        errorPago.value = errorOperacionPago(e);

    } finally {

        consultandoTerminos.value = false;

    }
}

// MOSTRAR FORMULARIO DE TRANSFERENCIA
const cuentasBanco=refNegocio(null)
const falloBanco=refNegocio(false)
let consultaBanco=0
async function consultarBancos(){
 const id=++consultaBanco
 cuentasBanco.value=null;falloBanco.value=false
 try{
  const r=await apiNegocio.get('/negocio/cuentas')
  if(id===consultaBanco)cuentasBanco.value=r.data
 }catch{if(id===consultaBanco)falloBanco.value=true}
}
function mostrarFormularioPago() {

    if (!puedeRegistrarPago.value) return;

    errorPago.value = '';
    mensajePago.value = '';

    formularioPago.value = {
        monto: '',
        cuota_id: '',
        metodo_pago: 'transferencia',
        fecha_pago: hoyPago(),
        referencia: '',
        comprobante_archivo: null
    };

    consultarBancos()
    formularioPagoAbierto.value = true;
}

// CERRAR MODAL DE TÉRMINOS
function cerrarModalTerminos() {

    if (procesandoTerminos.value) return;

    modalTerminos.value = false;
    terminosAceptados.value = false;
    terminosAnticipo.value = null;
    errorTerminos.value = '';
}

// REGISTRAR ACEPTACIÓN DE TÉRMINOS
async function confirmarTerminosAnticipo() {

    if (
        !terminosAceptados.value ||
        !terminosAnticipo.value ||
        !pedidoSeleccionado.value ||
        !puedeRegistrarPago.value ||
        procesandoTerminos.value
    ) return;

    const id = pedidoSeleccionado.value.id;

    if (terminosAnticipo.value.pedido_id !== id) return;

    procesandoTerminos.value = true;
    errorTerminos.value = '';

    try {

        await aceptarTerminosAnticipo(
            id,
            terminosAnticipo.value.version
        );

        if (pedidoSeleccionado.value?.id !== id) return;

        modalTerminos.value = false;
        terminosAceptados.value = false;
        terminosAnticipo.value = null;

        mostrarFormularioPago();

    } catch (e) {

        errorTerminos.value = errorOperacionPago(e);

    } finally {

        procesandoTerminos.value = false;

    }
}
import { watch as observarPago, onBeforeUnmount as alSalirPago } from 'vue'
import {Landmark as BancoIcono, Copy as CopiarIcono, UploadCloud as SubirIcono, FileText as DocumentoIcono} from 'lucide-vue-next'
const entradaPago=ref(null), vistaPago=ref(''), esPdfPago=ref(false), avisoArchivo=ref('')
const copiaPago=ref(null)
let tiempoCopia
async function copiarCuenta(c,i){
 const numero=String(c.numero).trim()
 let ok=false
 try{await navigator.clipboard.writeText(numero);ok=true}catch{
  const el=formularioNuevo.value?.querySelector('[data-numero="'+i+'"]')
  if(el){
   const rango=document.createRange()
   rango.selectNodeContents(el)
   const seleccion=window.getSelection()
   seleccion?.removeAllRanges()
   seleccion?.addRange(rango)
  }
 }
 clearTimeout(tiempoCopia)
 copiaPago.value={i,ok}
 tiempoCopia=setTimeout(()=>copiaPago.value=null,ok?2400:7000)
}
function liberarPago(){
 if(vistaPago.value)URL.revokeObjectURL(vistaPago.value)
 vistaPago.value=''
 avisoArchivo.value=''
}
function quitarArchivo(){
 liberarPago()
 formularioPago.value.comprobante_archivo=null
 if(entradaPago.value)entradaPago.value.value=''
}
function seleccionarComprobante(e){
 const f=e.target.files?.[0]
 if(!f){quitarArchivo();return}
 liberarPago()
 errorPago.value=''
 const tipo={pdf:'application/pdf',jpg:'image/jpeg',jpeg:'image/jpeg',png:'image/png'}[f.name.split('.').pop().toLowerCase()]
 if(!/\.(jpe?g|png|pdf)$/i.test(f.name)||!f.size||f.size>5242880||(f.type&&f.type!==tipo)){
  quitarArchivo()
  avisoArchivo.value='Elegí una imagen JPG o PNG, o un PDF de hasta 5 MB.'
  return
 }
 formularioPago.value.comprobante_archivo=f
 esPdfPago.value=tipo==='application/pdf'
 vistaPago.value=URL.createObjectURL(new Blob([f],{type:tipo}))
}
observarPago(formularioNuevo,el=>{
 if(!el){quitarArchivo();copiaPago.value=null;clearTimeout(tiempoCopia)}
})
alSalirPago(()=>{liberarPago();clearTimeout(tiempoCopia)})
function errorOperacionPago(e) { return Object.values(e.response?.data?.errors || {}).flat().join(' ') || e.response?.data?.message || 'No se pudo completar la operación. Actualizá el pedido antes de reintentar.'; }
async function guardarPago(confirmado = false) {
    if (procesandoPago.value || !puedeRegistrarPago.value) return;
    errorPago.value = ''; mensajePago.value = '';
    const f = formularioPago.value;
    if (!/^\d+(\.\d{1,2})?$/.test(String(f.monto)) || Number(f.monto)<=0 || centavosPago(f.monto)>centavosPago(limitePago.value)) { errorPago.value='Ingresá un monto válido dentro del saldo disponible.'; return; }
    if (!f.fecha_pago || f.fecha_pago > hoyPago()) { errorPago.value='Seleccioná una fecha válida.'; return; }
    if (true && !f.comprobante_archivo) { errorPago.value='Adjuntá el comprobante.'; return; }
    if (f.comprobante_archivo && (f.comprobante_archivo.size > 5120*1024 || !/\.(jpe?g|png|pdf)$/i.test(f.comprobante_archivo.name))) { errorPago.value='Seleccioná un JPG, PNG o PDF de hasta 5 MB.'; return; }
    const id = pedidoSeleccionado.value.id;
    if (confirmado !== true) {
        confirmacion.value = { tipo: 'pago', id, monto: Number(f.monto) };
        return;
    }
    procesandoPago.value = true;
    try {
        const r = await registrarPago({...f,metodo_pago:'transferencia',pedido_id:id});
        formularioPagoAbierto.value = false;
        await verPedido({id}); await cargarPedidos();
        mensajePago.value = r.message || 'Pago registrado.';
    } catch(e) { errorPago.value = errorOperacionPago(e); }
    finally { procesandoPago.value = false; }
}
// CANCELACIÓN DE PEDIDOS - RF30 Y RF31

const modalCancelacion = ref(false);
const motivoCancelacion = ref('');
const procesandoCancelacion = ref(false);
const errorCancelacion = ref('');
const mensajeCancelacion = ref('');

// RESTRICCIONES DE CANCELACIÓN
const motivoBloqueoCancelacion = computed(() => {

    const pedido = pedidoSeleccionado.value;

    if (!pedido) {
        return 'No hay un pedido seleccionado.';
    }

    if (pedido.estado === 'cancelado') {
        return 'Este pedido ya está cancelado.';
    }

    if (pedido.estado === 'entregado') {
        return 'No se puede cancelar un pedido entregado.';
    }

    if (!finanzas.value || !Array.isArray(finanzas.value.pagos)) {
        return 'No se pudo verificar la información financiera.';
    }

    const tieneConfirmados = pagosPedido.value.some(
        p => p.estado === 'confirmado'
    );

    const tienePendientes = pagosPedido.value.some(
        p => p.estado === 'pendiente_verificacion'
    );

    if (pedido.tipo_pedido === 'normal' && tieneConfirmados) {
        return 'No se permite cancelar ni solicitar reembolso después de realizar el depósito.';
    }

    if (tienePendientes) {
        return 'Tu pedido tiene pagos pendientes de verificación.';
    }

    if (pedido.tipo_pedido === 'personalizado' && tieneConfirmados) {
        return 'Tu pedido tiene pagos confirmados. Comunicate con la administración.';
    }

    const estadosBloqueados = [
        'pago_completado',
        'anticipo_recibido',
        'solicitado_proveedor',
        'recibido_tienda',
        'listo_entrega'
    ];

    if (estadosBloqueados.includes(pedido.estado)) {
        return 'No podés cancelar un pedido que ya está en proceso.';
    }

    if (pedido.tipo_pedido === 'normal') {
        return 'Para cancelar este pedido, comunicate con la administradora e indicá tu código de seguimiento.';
    }

    return '';
});

// VERIFICAR SI PUEDE CANCELAR
const puedeCancelarPedido = computed(() =>
    !!pedidoSeleccionado.value &&
    !motivoBloqueoCancelacion.value &&
    !cargandoDetalle.value
);

// ABRIR VENTANA DE CANCELACIÓN
function abrirModalCancelacion() {
        if (
        consultandoTerminos.value ||
        procesandoTerminos.value ||
        modalTerminos.value
    ) return;

    if (
        !puedeCancelarPedido.value ||
        procesandoPago.value ||
        procesandoCotizacion.value ||
        procesandoCancelacion.value ||
        confirmacion.value
    ) return;

    formularioPagoAbierto.value = false;
    motivoCancelacion.value = '';
    errorCancelacion.value = '';
    mensajeCancelacion.value = '';
    modalCancelacion.value = true;
}

// CERRAR VENTANA DE CANCELACIÓN
function cerrarModalCancelacion() {

    if (procesandoCancelacion.value) return;

    modalCancelacion.value = false;
    motivoCancelacion.value = '';
    errorCancelacion.value = '';
}

// CONFIRMAR CANCELACIÓN
async function confirmarCancelacionPedido() {

    if (
        !puedeCancelarPedido.value ||
        procesandoCancelacion.value ||
        procesandoPago.value ||
        procesandoCotizacion.value ||
        confirmacion.value
    ) return;

    errorCancelacion.value = '';

    const motivo = motivoCancelacion.value.trim();

    if (!motivo || motivo.length > 1000) {
        errorCancelacion.value =
            'Ingresá un motivo válido de cancelación.';
        return;
    }

    const id = pedidoSeleccionado.value.id;

    procesandoCancelacion.value = true;

    try {

        const respuesta = await cancelarPedido(id, motivo);

        pedidoSeleccionado.value = {
            ...pedidoSeleccionado.value,
            estado: 'cancelado',
            motivo_cancelacion: motivo
        };

        pedidos.value = pedidos.value.map(p =>
            p.id === id
                ? {
                    ...p,
                    estado: 'cancelado',
                    motivo_cancelacion: motivo
                }
                : p
        );

        modalCancelacion.value = false;
        motivoCancelacion.value = '';

        await verPedido({ id });
        await cargarPedidos();

        mensajeCancelacion.value =
            respuesta.message || 'Tu pedido fue cancelado correctamente.';

    } catch (e) {

        errorCancelacion.value = errorOperacionPago(e);

    } finally {

        procesandoCancelacion.value = false;

    }
}

</script>

<template>
    <div class="min-h-screen bg-pink-50">

        <!-- ENCABEZADO -->
        <header class="bg-white border-b border-pink-100 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 py-5
                        flex items-center justify-between">

                <RouterLink
                    to="/tienda"
                    class="flex items-center gap-2 text-pink-600
                           font-medium hover:text-pink-800"
                >
                    <ArrowLeft :size="20" />
                    Volver a la tienda
                </RouterLink>

                <span class="font-bold text-xl text-pink-600">
                    {{negocio.nombre}}
                </span>

            </div>
        </header>

        <main class="max-w-7xl mx-auto px-4 py-8">

            <!-- TÍTULO -->
            <div class="flex flex-wrap items-center
                        justify-between gap-4 mb-8">

                <div>
                    <h1 class="text-3xl font-bold text-gray-800
                               flex items-center gap-3">
                        <ShoppingBag class="text-pink-500" />
                        Mis pedidos
                    </h1>

                    <p class="text-gray-500 mt-2">
                        Consultá el historial y estado de tus compras.
                    </p>
                </div>

                <button
                    @click="cargarPedidos"
                    :disabled="cargando"
                    class="flex items-center gap-2 bg-white
                           border border-pink-200 text-pink-600
                           px-4 py-2 rounded-xl hover:bg-pink-100
                           disabled:opacity-50"
                >
                    <RefreshCw
                        :size="18"
                        :class="{ 'animate-spin': cargando }"
                    />
                    Actualizar
                </button>

            </div>

            <!-- TARJETAS DE RESUMEN -->
            <div class="resumen-yoly grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">

                <div class="bg-white rounded-2xl p-5
                            border border-pink-100 shadow-sm">
                    <p class="text-gray-500 text-sm">
                        Total de pedidos
                    </p>
                    <p class="text-3xl font-bold text-pink-600 mt-2">
                        {{ totalPedidos }}
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-5
                            border border-pink-100 shadow-sm">
                    <p class="text-gray-500 text-sm">
                        Pedidos activos
                    </p>
                    <p class="text-3xl font-bold text-blue-600 mt-2">
                        {{ pedidosActivos }}
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-5
                            border border-pink-100 shadow-sm">
                    <p class="text-gray-500 text-sm">
                        Pedidos entregados
                    </p>
                    <p class="text-3xl font-bold text-green-600 mt-2">
                        {{ pedidosEntregados }}
                    </p>
                </div>

            </div>

            <!-- BUSCADOR Y FILTROS -->
            <div class="bg-white rounded-2xl p-4 mb-6
                        border border-pink-100
                        flex flex-col md:flex-row gap-4">

                <div class="relative flex-1">
                    <Search
                        :size="20"
                        class="absolute left-3 top-3 text-gray-400"
                    />

                    <input
                        v-model="busqueda"
                        type="text"
                        placeholder="Buscar por código o número de pedido..."
                        class="w-full border border-gray-200 rounded-xl
                               pl-10 pr-4 py-3 outline-none
                               focus:border-pink-400"
                    />
                </div>

                <select
                    v-model="filtroEstado"
                    aria-label="Filtrar por estado"
                    class="border border-gray-200 rounded-xl
                           px-4 py-3 outline-none
                           focus:border-pink-400"
                >
                    <option value="">Todos los estados</option>

                    <option
                        v-for="(nombre, valor) in estados"
                        :key="valor"
                        :value="valor"
                    >
                        {{ nombre }}
                    </option>
                </select>

            </div>

            <!-- CARGANDO -->
            <div
                v-if="cargando"
                class="flex flex-col items-center py-16 text-pink-600"
            >
                <LoaderCircle :size="35" class="animate-spin mb-3" />
                Cargando tus pedidos...
            </div>

            <!-- ERROR -->
            <div
                v-else-if="error"
                class="bg-red-50 border border-red-200
                       text-red-600 p-4 rounded-xl"
            >
                {{ error }}
            </div>

            <!-- SIN PEDIDOS -->
            <div
                v-else-if="pedidosFiltrados.length === 0"
                class="bg-white rounded-2xl border border-pink-100
                       text-center py-16 px-4"
            >
                <ShoppingBag
                    :size="55"
                    class="mx-auto text-pink-300 mb-4"
                />

                <h2 class="text-xl font-semibold text-gray-700">
                    {{ pedidos.length === 0
                        ? 'Todavía no tenés pedidos'
                        : 'No encontramos pedidos' }}
                </h2>

                <p class="text-gray-500 mt-2 mb-6">
                    {{ pedidos.length === 0
                        ? 'Tus compras aparecerán aquí cuando realicés un pedido.'
                        : 'Probá con otro código o estado.' }}
                </p>

                <RouterLink
                    to="/tienda"
                    class="inline-block bg-pink-600 text-white
                           px-6 py-3 rounded-xl hover:bg-pink-700"
                >
                    Ir a la tienda
                </RouterLink>
            </div>

            <!-- LISTADO DE PEDIDOS -->
            <div
                v-else
                class="grid grid-cols-1 lg:grid-cols-2 gap-5"
            >
                <article
                    v-for="pedido in pedidosFiltrados"
                    :key="pedido.id"
                    class="bg-white rounded-2xl p-5
                           border border-pink-100 shadow-sm"
                >

                    <div class="flex flex-wrap items-center
                                justify-between gap-3 mb-4">

                        <h2 class="font-bold text-gray-800 text-lg">
                            Pedido #{{ pedido.id }}
                        </h2>

                        <span
                            :class="claseEstado(pedido.estado)"
                            class="px-3 py-1 rounded-full
                                   text-xs font-semibold"
                        >
                            {{ nombreEstado(pedido.estado) }}
                        </span>

                    </div>

                    <div class="space-y-3 text-sm text-gray-600">

                        <p class="flex items-center gap-2">
                            <Package :size="17" class="text-pink-500" />
                            Pedido {{ tipoPedido(pedido.tipo_pedido) }}
                        </p>

                        <p class="flex items-center gap-2">
                            <CalendarDays
                                :size="17"
                                class="text-pink-500"
                            />
                            Fecha del pedido:
                            {{ fechaLocalPedido(pedido.fecha_pedido) }}
                        </p>

                        <p>
                            <strong>Entrega prevista:</strong>
                            {{ fecha(pedido.fecha_entrega_prevista) }}
                        </p>

                        <p class="bg-pink-50 rounded-lg p-3 break-all">
                            Código:
                            <strong class="text-pink-700">
                                {{ pedido.codigo_seguimiento }}
                            </strong>
                        </p>

                    </div>

                    <div class="border-t border-gray-100 mt-5 pt-4
                                flex flex-wrap items-center
                                justify-between gap-3">

                        <div>
                            <p class="text-sm text-gray-500">
                                Total del pedido
                            </p>

                            <p class="text-xl font-bold text-pink-600">
                                {{ moneda(pedido.total) }}
                            </p>
                        </div>

                        <button
                            @click="verPedido(pedido)"
                            class="flex items-center gap-2
                                   bg-pink-100 text-pink-700
                                   px-4 py-2 rounded-xl
                                   hover:bg-pink-200"
                        >
                            <Eye :size="18" />
                            Ver detalles
                        </button>

                    </div>

                </article>
            </div>

        </main>

        <!-- MODAL DE DETALLES -->
        <Teleport to="body">

            <div
                v-if="modalAbierto"
                @click.self="cerrarModal"
                class="fixed inset-0 z-50 bg-black/50
                       flex items-center justify-center p-4"
            >

                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label="Detalles del pedido"
                    class="bg-white rounded-2xl w-full max-w-3xl
                           max-h-[90vh] overflow-y-auto shadow-xl"
                >

                    <!-- ENCABEZADO DEL MODAL -->
                    <div class="sticky top-0 bg-white z-10
                                border-b border-pink-100 p-5
                                flex justify-between items-center">

                        <h2 class="text-xl font-bold text-gray-800">
                            Detalles del pedido
                        </h2>

                        <button
                            @click="cerrarModal"
                            aria-label="Cerrar detalles"
                            class="text-gray-500 hover:text-pink-600"
                        >
                            <X :size="24" />
                        </button>

                    </div>

                    <div class="p-5">

                        <!-- CARGANDO DETALLES -->
                        <div
                            v-if="cargandoDetalle"
                            class="text-center py-12 text-pink-600"
                        >
                            <LoaderCircle
                                :size="30"
                                class="animate-spin mx-auto mb-3"
                            />
                            Cargando información...
                        </div>

                        <!-- ERROR DETALLES -->
                        <div
                            v-else-if="errorDetalle"
                            class="bg-red-50 text-red-600
                                   rounded-xl p-4"
                        >
                            {{ errorDetalle }}
                        </div>

                        <div v-else-if="pedidoSeleccionado">

                            <!-- INFORMACIÓN GENERAL -->
                            <div class="bg-pink-50 rounded-xl p-4 mb-6">

                                <div class="flex flex-wrap
                                            justify-between gap-3 mb-4">

                                    <h3 class="font-bold text-gray-800">
                                        Pedido #{{ pedidoSeleccionado.id }}
                                    </h3>

                                    <span
                                        :class="claseEstado(
                                            pedidoSeleccionado.estado
                                        )"
                                        class="px-3 py-1 rounded-full text-xs"
                                    >
                                        {{ nombreEstado(
                                            pedidoSeleccionado.estado
                                        ) }}
                                    </span>

                                </div>

                                <div class="grid grid-cols-1
                                            sm:grid-cols-2 gap-3
                                            text-sm text-gray-700">

                                    <p>
                                        <strong>Tipo:</strong>
                                        {{ tipoPedido(
                                            pedidoSeleccionado.tipo_pedido
                                        ) }}
                                    </p>

                                    <p>
                                        <strong>Fecha:</strong>
                                        {{ fechaLocalPedido(
                                            pedidoSeleccionado.fecha_pedido
                                        ) }}
                                    </p>

                                    <p>
                                        <strong>Entrega prevista:</strong>
                                        {{ fecha(
                                            pedidoSeleccionado.fecha_entrega_prevista
                                        ) }}
                                    </p>

                                    <p class="break-all">
                                        <strong>Código:</strong>
                                        {{ pedidoSeleccionado.codigo_seguimiento }}
                                    </p>

                                    <p
                                        v-if="pedidoSeleccionado.motivo_cancelacion"
                                        class="sm:col-span-2 text-red-600"
                                    >
                                        <strong>Motivo de cancelación:</strong>
                                        {{ pedidoSeleccionado.motivo_cancelacion }}
                                    </p>

                                </div>
                            </div>
                            <!-- CANCELACIÓN DEL PEDIDO -->
<section class="border border-pink-100 rounded-xl p-4 mb-6 space-y-3">

    <h3 class="flex items-center gap-2 font-bold text-gray-800">

        <XCircle :size="20" class="text-pink-500" />

        Cancelación del pedido

    </h3>

    <!-- MENSAJE DE ÉXITO -->
    <p
        v-if="mensajeCancelacion"
        role="status"
        class="bg-green-50 text-green-700 rounded-xl p-3 text-sm"
    >
        {{ mensajeCancelacion }}
    </p>

    <!-- PEDIDO CANCELADO -->
    <div
        v-if="pedidoSeleccionado.estado === 'cancelado'"
        class="bg-red-50 rounded-xl p-4 space-y-2"
    >

        <p class="font-semibold text-red-700">
            Tu pedido está cancelado
        </p>

        <p class="text-sm text-gray-700">
            <strong>Motivo:</strong>

            {{ pedidoSeleccionado.motivo_cancelacion
                || 'Sin motivo registrado.' }}
        </p>

    </div>

    <!-- CANCELACIÓN DISPONIBLE -->
    <template v-else-if="puedeCancelarPedido">

        <p class="text-sm text-gray-500">
            Podés cancelar tu pedido indicando el motivo
            correspondiente.
        </p>

        <button
            type="button"
            @click="abrirModalCancelacion"
            :disabled="
                procesandoPago ||
                procesandoCotizacion ||
                procesandoCancelacion ||
                modalCancelacion ||
                !!confirmacion
            "
            class="inline-flex items-center gap-2
                   border border-red-300 text-red-600
                   hover:bg-red-50 rounded-xl px-4 py-3
                   text-sm font-semibold disabled:opacity-50"
        >

            <XCircle :size="18" />

            Cancelar mi pedido

        </button>

    </template>

    <!-- CANCELACIÓN NO DISPONIBLE -->
    <div
        v-else
        class="bg-amber-50 text-amber-800 rounded-xl p-3 text-sm"
    >

        <p class="font-semibold mb-1">
            Cancelación no disponible
        </p>

        {{ motivoBloqueoCancelacion }}

    </div>

</section>

                            <!-- PRODUCTOS -->
                            <h3 class="font-bold text-gray-800
                                       mb-3 flex items-center gap-2">
                                <Package
                                    :size="20"
                                    class="text-pink-500"
                                />
                                Productos del pedido
                            </h3>

                            <div
                                v-if="!pedidoSeleccionado.detalles?.length"
                                class="text-gray-500 text-sm mb-6"
                            >
                                No hay productos registrados.
                            </div>

                            <div v-else class="space-y-3 mb-6">

                                <div
                                    v-for="detalle in pedidoSeleccionado.detalles"
                                    :key="detalle.id"
                                    class="border border-gray-200
                                           rounded-xl p-4"
                                >
                                    <p class="font-semibold text-gray-800">
                                        {{ detalle.nombre_producto ||
                                           detalle.producto?.nombre ||
                                           'Producto solicitado' }}
                                    </p>

                                    <p class="text-sm text-gray-500 mt-1">
                                        {{ detalle.descripcion }}
                                    </p>

                                    <div class="flex flex-wrap
                                                justify-between gap-2
                                                mt-3 text-sm">

                                        <span>
                                            Cantidad: {{ detalle.cantidad }}
                                        </span>

                                        <span>
                                            Precio:
                                            {{ moneda(detalle.precio_unitario) }}
                                        </span>

                                        <strong class="text-pink-600">
                                            {{ moneda(detalle.subtotal) }}
                                        </strong>

                                    </div>
                                </div>

                            </div>

                            <!-- COTIZACIÓN DEL PEDIDO PERSONALIZADO -->
                            <section v-if="pedidoSeleccionado.tipo_pedido === 'personalizado'" class="border border-pink-200 bg-pink-50 rounded-xl p-4 mb-6 space-y-3">
                                <h3 class="font-bold text-pink-800">Cotización del pedido</h3>
                                <p v-if="mensajeCotizacion" role="status" class="text-green-700 text-sm">{{ mensajeCotizacion }}</p>
                                <p v-if="errorCotizacion" role="alert" class="text-red-700 text-sm">{{ errorCotizacion }}</p>
                                <p v-if="pedidoSeleccionado.estado === 'pendiente_cotizacion'" class="text-sm text-gray-700">Estamos preparando tu cotización. Todavía no debés realizar pagos.</p>
                                <template v-else-if="pedidoSeleccionado.estado === 'cotizacion_enviada'">
                                    <p class="text-sm text-gray-700">Revisá los precios de los productos antes de responder.</p>
                                    <p>Total cotizado: <strong>{{ moneda(pedidoSeleccionado.total) }}</strong></p>
                                    <p>Anticipo estimado (50 %): <strong>{{ moneda(Math.round(Number(pedidoSeleccionado.total || 0) * 100 / 2) / 100) }}</strong></p>
                                    <p class="text-xs text-gray-600">El anticipo será requerido al aceptar la cotización.</p>
                                    <div class="flex flex-wrap gap-3">
                                        <button type="button" @click="solicitarCotizacion(true)" :disabled="procesandoCotizacion" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-xl disabled:opacity-50">Aceptar cotización</button>
                                        <button type="button" @click="solicitarCotizacion(false)" :disabled="procesandoCotizacion" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-xl disabled:opacity-50">Rechazar cotización</button>
                                    </div>
                                    <p v-if="procesandoCotizacion" class="text-sm">Procesando respuesta...</p>
                                </template>
                                <p v-else-if="pedidoSeleccionado.estado === 'cotizacion_rechazada'" class="text-red-700 text-sm">Rechazaste esta cotización. No se pueden registrar pagos.</p>
                                <p v-else-if="Number(pedidoSeleccionado.anticipo_requerido) > 0" class="text-sm text-gray-700">Anticipo requerido (50 %): <strong>{{ moneda(pedidoSeleccionado.anticipo_requerido) }}</strong></p>
                            </section>

                            <!-- RESUMEN FINANCIERO -->
                            <h3 class="font-bold text-gray-800
                                       mb-3 flex items-center gap-2">
                                <CreditCard
                                    :size="20"
                                    class="text-pink-500"
                                />
                                Resumen financiero
                            </h3>

                            <p
                                v-if="errorFinanzas"
                                class="bg-yellow-50 text-yellow-700
                                       text-sm p-3 rounded-lg mb-3"
                            >
                                {{ errorFinanzas }}
                                Se muestra la información disponible del pedido.
                            </p>

                            <div class="grid grid-cols-2 gap-3 mb-6">

                                <div class="bg-gray-50 rounded-xl p-4">
                                    <p class="text-xs text-gray-500">
                                        Total
                                    </p>
                                    <p class="font-bold text-gray-800 mt-1">
                                        {{ moneda(pedidoSeleccionado.total) }}
                                    </p>
                                </div>

                                <div class="bg-blue-50 rounded-xl p-4">
                                    <p class="text-xs text-blue-600">
                                        Anticipo requerido
                                    </p>
                                    <p class="font-bold text-blue-700 mt-1">
                                        {{ moneda(
                                            pedidoSeleccionado.anticipo_requerido
                                        ) }}
                                    </p>
                                </div>

                                <div class="bg-green-50 rounded-xl p-4">
                                    <p class="text-xs text-green-600">
                                        Total pagado y confirmado
                                    </p>
                                    <p class="font-bold text-green-700 mt-1">
                                        {{ moneda(totalPagado) }}
                                    </p>
                                </div>

                                <div class="bg-pink-50 rounded-xl p-4">
                                    <p class="text-xs text-pink-600">
                                        {{ pedidoSeleccionado.estado === 'cancelado'
                                            ? 'Diferencia histórica'
                                            : cotizacionBloqueada ? 'Monto no exigible' : 'Saldo pendiente' }}
                                    </p>
                                    <p class="font-bold text-pink-700 mt-1">
                                        {{ moneda(saldoPendiente) }}
                                    </p>
                                </div>

                            </div>

                            <p
                                v-if="pedidoSeleccionado.estado === 'cancelado'"
                                class="text-sm text-gray-500 mb-5"
                            >
                                Este pedido está cancelado. Los montos mostrados
                                corresponden a su historial y no representan
                                una nueva solicitud de pago.
                            </p>

                            <PlanCuotas v-if="finanzas && pedidoSeleccionado" :key="pedidoSeleccionado.id" :pedido="pedidoSeleccionado" :finanzas="finanzas" @actualizar="verPedido" />
<!-- CUOTAS -->
                            <h3 class="font-bold text-gray-800 mb-3">
                                Cuotas del pedido
                            </h3>

                            <p
                                v-if="cuotasPedido.length === 0"
                                class="text-sm text-gray-500 mb-6"
                            >
                                No hay cuotas registradas.
                            </p>

                            <div v-else class="overflow-x-auto mb-6">

                                <table class="w-full text-sm text-left">

                                    <thead class="bg-pink-50 text-gray-700">
                                        <tr>
                                            <th class="p-3">Cuota</th>
                                            <th class="p-3">Monto</th>
                                            <th class="p-3">Pagado</th>
                                            <th class="p-3">Saldo</th>
                                            <th class="p-3">Vencimiento</th>
                                            <th class="p-3">Estado</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <tr
                                            v-for="cuota in cuotasPedido"
                                            :key="cuota.id"
                                            class="border-b border-gray-100"
                                        >
                                            <td class="p-3">
                                                #{{ cuota.numero_cuota }}
                                            </td>
                                            <td class="p-3">
                                                {{ moneda(cuota.monto) }}
                                            </td>
                                            <td class="p-3">{{ cuota.total_pagado == null ? 'No disponible' : moneda(cuota.total_pagado) }}</td>
                                            <td class="p-3">{{ cuota.saldo_pendiente == null ? 'No disponible' : moneda(cuota.saldo_pendiente) }}</td>
                                            <td class="p-3">
                                                {{ fecha(cuota.fecha_vencimiento) }}
                                            </td>
                                            <td class="p-3 capitalize">
                                                {{ cuota.estado?.replaceAll('_', ' ') }}
                                            </td>
                                        </tr>
                                    </tbody>

                                </table>
                            </div>

                            <section class="border border-pink-100 rounded-xl p-4 space-y-3 mb-5">
    <p v-if="finanzas && !cotizacionBloqueada && pedidoSeleccionado.estado !== 'cancelado'" class="text-sm">Pendiente de verificar: <strong>{{ moneda(pagosReservados / 100) }}</strong> · Disponible para registrar: <strong class="text-pink-700">{{ moneda(disponiblePago) }}</strong></p>
    <p v-if="cotizacionBloqueada" class="text-sm text-gray-600">Los pagos solo se habilitan cuando la cotización ha sido aceptada.</p>
    <p v-if="!cotizacionBloqueada && pedidoSeleccionado.tipo_pedido === 'personalizado' && pedidoSeleccionado.estado !== 'cancelado' && Number(pedidoSeleccionado.anticipo_requerido) > 0" class="bg-blue-50 text-blue-800 rounded-lg p-3 text-sm">{{ anticipoFaltante > 0 ? 'Falta confirmar del anticipo: ' + moneda(anticipoFaltante) : 'Anticipo completado' }}</p>
    <p v-if="mensajePago" role="status" class="text-green-700 text-sm">{{ mensajePago }}</p>
    <p v-if="errorPago" role="alert" class="text-red-600 text-sm">{{ errorPago }}</p>
    <button
    v-if="puedeRegistrarPago && !formularioPagoAbierto"
    type="button"
    @click="abrirFormularioPago"
    :disabled="
        procesandoPago ||
        consultandoTerminos ||
        procesandoTerminos ||
        modalTerminos ||
        modalCancelacion ||
        procesandoCancelacion ||
        !!confirmacion
    "
    class="bg-pink-600 hover:bg-pink-700
           text-white rounded-xl px-4 py-2
           disabled:opacity-50
           flex items-center gap-2"
>

    <LoaderCircle
        v-if="consultandoTerminos"
        :size="18"
        class="animate-spin"
    />

    {{ consultandoTerminos
        ? 'Consultando términos...'
        : '+ Registrar pago' }}

</button>
    <form ref="formularioNuevo" v-if="formularioPagoAbierto && puedeRegistrarPago" @submit.prevent="guardarPago" class="abono-yoly space-y-3">
        <div class="bancos-yoly">
          <h4><BancoIcono :size="21"/> Cuentas para transferencia</h4>
          <p v-if="falloBanco" role="alert">No pudimos consultar las cuentas. <button type="button" @click="consultarBancos" class="underline">Reintentar</button></p>
          <p v-else-if="!cuentasBanco">Consultando cuentas…</p>
          <p v-else-if="!cuentasBanco.length">Consultá los datos de transferencia con la tienda.</p>
          <template v-else>
           <article v-for="(c,i) in cuentasBanco" :key="i">
            <div><strong>{{c.banco}}</strong> · {{c.tipo}}</div>
            <p>Titular · {{c.titular}}</p>
            <div class="numero-yoly">
             <b :data-numero="i">{{c.numero}}</b>
             <button type="button" @click="copiarCuenta(c,i)" :aria-label="'Copiar número de cuenta de '+c.banco">
              <CopiarIcono :size="16"/>{{copiaPago?.i===i && copiaPago.ok?'Copiado':'Copiar número'}}
             </button>
            </div>
            <span role="status" v-if="copiaPago?.i===i">{{copiaPago.ok?'Número copiado.':'Seleccioná el número y usá la opción Copiar del dispositivo.'}}</span>
           </article>
           <small>Verificá el titular antes de transferir.</small>
          </template>
        </div>
        <fieldset :disabled="procesandoPago " class="grid sm:grid-cols-2 gap-3">
            <label v-if="!finanzas?.plan_cliente && finanzas?.cuotas?.length" class="text-sm">Cuota (opcional)<select v-model="formularioPago.cuota_id" class="block w-full border rounded-lg p-2"><option value="">Pago general del pedido</option><option v-for="c in cuotasDisponibles" :key="c.id" :value="c.id">Cuota {{ c.numero_cuota }} — {{ moneda(c.disponible) }}</option></select></label>
            <label class="text-sm">Monto (L)<input v-model="formularioPago.monto" type="number" min="0.01" :max="limitePago" step="0.01" required class="block w-full border rounded-lg p-2"/><span class="text-xs text-gray-500">Máximo: {{ moneda(limitePago) }}</span></label>
            <label class="text-sm">Método de pago<input type="text" value="Transferencia bancaria" readonly class="block w-full border rounded-lg p-2 bg-gray-50 text-gray-700"/></label>
            <label class="text-sm">Fecha de pago<input v-model="formularioPago.fecha_pago" type="date" :max="hoyPago()" required class="block w-full border rounded-lg p-2"/></label>
            <label class="text-sm sm:col-span-2">Referencia (opcional)<input v-model="formularioPago.referencia" maxlength="255" class="block w-full border rounded-lg p-2"/></label>
            <div class="adjunto-yoly">
              <strong>Comprobante de pago (obligatorio)</strong>
              <label class="elegir-yoly">
               <input ref="entradaPago" type="file" accept=".jpg,.jpeg,.png,.pdf" required @change="seleccionarComprobante"/>
               <SubirIcono :size="22"/>{{vistaPago?'Cambiar comprobante':'Elegir comprobante'}}
              </label>
              <small>JPG, PNG o PDF · Máximo 5 MB</small>
              <p v-if="avisoArchivo" role="alert">{{avisoArchivo}}</p>
              <div v-if="vistaPago" class="previa-yoly">
                <p>{{formularioPago.comprobante_archivo?.name}}</p>
                <img v-if="!esPdfPago" :src="vistaPago" alt="Vista previa del comprobante" @error="quitarArchivo();avisoArchivo='No se pudo leer la imagen. Elegí otra.'"/>
                <template v-else>
                 <a :href="vistaPago" target="_blank" rel="noopener noreferrer"><DocumentoIcono :size="18"/>Abrir PDF en otra pestaña</a>
                 <iframe :src="vistaPago" title="Vista previa del comprobante PDF"></iframe>
                </template>
                <button type="button" @click="quitarArchivo">Quitar archivo</button>
              </div>
            </div>
        </fieldset>
        <p class="text-xs text-gray-500">El pago quedará pendiente de verificación.</p>
        <div class="flex flex-wrap gap-2"><button type="submit" :disabled="procesandoPago " class="bg-pink-600 text-white rounded-xl px-4 py-2 disabled:opacity-50">{{ procesandoPago ? 'Guardando...' : 'Registrar pago' }}</button><button type="button" :disabled="procesandoPago" @click="formularioPagoAbierto = false" class="border rounded-xl px-4 py-2">Cancelar</button></div>
    </form>
</section>
<!-- PAGOS -->
                            <h3 tabindex="-1" id="pagos-aviso" class="font-bold text-gray-800 mb-3">
                                Historial de pagos
                            </h3>

                            <p
                                v-if="pagosPedido.length === 0"
                                class="text-sm text-gray-500"
                            >
                                No hay pagos registrados.
                            </p>

                            <div v-else class="overflow-x-auto">

                                <table class="w-full text-sm text-left">

                                    <thead class="bg-pink-50 text-gray-700">
                                        <tr>
                                            <th class="p-3">Fecha</th>
                                            <th class="p-3">Monto</th>
                                            <th class="p-3">Método</th>
                                            <th class="p-3">Estado</th>
                                            <th class="p-3">Comprobante</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <tr
                                            v-for="pago in pagosPedido" tabindex="-1" :id="'abono-aviso-' + pago.id" 
                                            :key="pago.id"
                                            class="border-b border-gray-100"
                                        >
                                            <td class="p-3">
                                                {{ fecha(pago.fecha_pago) }}
                                            </td>

                                            <td class="p-3">
                                                {{ moneda(pago.monto) }}
                                            </td>

                                            <td class="p-3 capitalize">
                                                {{ pago.metodo_pago?.replaceAll('_', ' ') }}
                                            </td>

                                            <td
                                                class="p-3 capitalize"
                                                :class="{
                                                    'text-green-600':
                                                        pago.estado === 'confirmado',
                                                    'text-red-600':
                                                        pago.estado === 'rechazado',
                                                    'text-yellow-600':
                                                        pago.estado === 'pendiente_verificacion'
                                                }"
                                            >
                                                {{ pago.estado?.replaceAll('_', ' ') }}
                                                <div v-if="pago.estado === 'rechazado'" class="motivo-yoly">
                                                    <strong>Motivo:</strong> {{ pago.motivo_rechazo || 'Sin motivo registrado.' }}
                                                    <button v-if="puedeRegistrarPago" type="button" @click="reintentarPago"
                                                        :disabled="procesandoPago || consultandoTerminos || procesandoTerminos">
                                                        Registrar otro pago
                                                    </button>
                                                </div>
                                            </td>
                                            <td class="p-3"><button v-if="pago.comprobante" type="button" @click="descargarComprobante(pago)" :disabled="descargando !== null" class="inline-flex items-center gap-1 text-pink-600 hover:text-pink-800 disabled:opacity-50 whitespace-nowrap"><LoaderCircle v-if="descargando === pago.id" :size="16" class="animate-spin"/><Download v-else :size="16"/> {{ descargando === pago.id ? 'Descargando...' : 'Descargar transferencia' }}</button><span v-else class="text-gray-500 text-xs">Sin archivo adjunto</span><ReciboPago v-if="pago.estado === 'confirmado'" :key="pago.id" :pago-id="pago.id" /></td>

                                        </tr>
                                    </tbody>

                                </table>
                                <p v-if="errorDescarga" role="alert" class="text-sm text-red-600 mt-2">{{ errorDescarga }}</p>

                            </div>

                        </div>
                    </div>

                    <!-- BOTÓN CERRAR -->
                    <div class="border-t border-gray-100 p-5 flex justify-end">
                        <button
                            @click="cerrarModal"
                            class="bg-pink-600 text-white px-6 py-2
                                   rounded-xl hover:bg-pink-700"
                        >
                            Cerrar
                        </button>
                    </div>

                </div>
            </div>

            <div v-if="confirmacion" class="fixed inset-0 z-[70] bg-black/50 flex items-center justify-center p-4" @click.self="cancelarConfirmacion" @keydown.esc.stop="cancelarConfirmacion">
                <section role="alertdialog" aria-modal="true" aria-labelledby="titulo-confirmacion" class="bg-white rounded-2xl p-6 w-full max-w-sm text-center space-y-4 shadow-xl">
                    <CreditCard class="mx-auto text-pink-600" :size="40" />
                    <h2 id="titulo-confirmacion" class="text-xl font-bold text-gray-800">{{ confirmacion.tipo === 'pago' ? '¿Confirmar registro del pago?' : confirmacion.tipo === 'aceptar' ? '¿Aceptar cotización?' : '¿Rechazar cotización?' }}</h2>
                    <div class="bg-pink-50 rounded-xl p-4">
                        <p class="text-sm text-gray-600">{{ confirmacion.tipo === 'pago' ? 'Transferencia bancaria' : 'Total cotizado' }}</p>
                        <p class="text-2xl font-bold text-pink-600">{{ moneda(confirmacion.monto) }}</p>
                        <p v-if="confirmacion.tipo === 'aceptar'" class="mt-2 text-sm">Anticipo (50 %): <strong>{{ moneda(Math.round(centavosPago(confirmacion.monto) / 2) / 100) }}</strong></p>
                    </div>
                    <p class="text-sm text-gray-600">{{ confirmacion.tipo === 'pago' ? 'Tu comprobante será enviado a la administradora para su verificación.' : confirmacion.tipo === 'aceptar' ? 'Al aceptar se habilitarán los pagos de tu pedido.' : 'Al rechazar, no podrás realizar pagos de esta cotización.' }}</p>
                    <div class="flex gap-3">
                        <button type="button" @click="cancelarConfirmacion" class="flex-1 border rounded-xl p-3">Cancelar</button>
                        <button type="button" @click="confirmarAccion" :class="confirmacion.tipo === 'rechazar' ? 'bg-red-600' : confirmacion.tipo === 'aceptar' ? 'bg-green-600' : 'bg-pink-600'" class="flex-1 text-white rounded-xl p-3">{{ confirmacion.tipo === 'pago' ? 'Confirmar pago' : confirmacion.tipo === 'aceptar' ? 'Aceptar' : 'Rechazar' }}</button>
                    </div>
                </section>
            </div>
            <!-- MODAL DE CANCELACIÓN DEL CLIENTE -->
<div
    v-if="modalCancelacion"
    class="fixed inset-0 z-[80] bg-black/50
           flex items-center justify-center p-4"
    @click.self="cerrarModalCancelacion"
    @keydown.esc.stop="cerrarModalCancelacion"
>

    <section
        role="dialog"
        aria-modal="true"
        aria-labelledby="titulo-cancelacion"
        class="bg-white rounded-2xl p-6 w-full max-w-lg
               max-h-[90vh] overflow-y-auto space-y-4 shadow-xl"
    >

        <!-- ENCABEZADO -->
        <header class="flex items-center justify-between">

            <h2
                id="titulo-cancelacion"
                class="text-xl font-bold text-pink-600
                       flex items-center gap-2"
            >
                <XCircle :size="25" />

                Cancelar mi pedido
            </h2>

            <button
                type="button"
                aria-label="Cerrar"
                @click="cerrarModalCancelacion"
                :disabled="procesandoCancelacion"
                class="text-gray-500 hover:text-pink-600"
            >
                <X :size="24" />
            </button>

        </header>

        <!-- INFORMACIÓN DEL PEDIDO -->
        <div class="bg-pink-50 rounded-xl p-4 text-sm space-y-2">

            <p>
                <strong>Pedido:</strong>
                #{{ pedidoSeleccionado?.id }}
            </p>

            <p>
                <strong>Tipo:</strong>
                {{ tipoPedido(pedidoSeleccionado?.tipo_pedido) }}
            </p>

            <p>
                <strong>Total:</strong>
                {{ moneda(pedidoSeleccionado?.total) }}
            </p>

        </div>

        <!-- ADVERTENCIA -->
        <div class="bg-amber-50 text-amber-800 rounded-xl p-3 text-sm">

            ¿Estás segura de cancelar tu pedido?
            Esta acción no se puede deshacer.

        </div>

        <!-- FORMULARIO -->
        <form
            @submit.prevent="confirmarCancelacionPedido"
            class="space-y-4"
        >

            <div>

                <label
                    for="motivo-cancelacion"
                    class="block font-semibold text-sm mb-2"
                >
                    Motivo de cancelación
                    <span class="text-red-500">*</span>
                </label>

                <textarea
                    id="motivo-cancelacion"
                    v-model="motivoCancelacion"
                    rows="4"
                    maxlength="1000"
                    required
                    :disabled="procesandoCancelacion"
                    placeholder="Contanos por qué deseas cancelar tu pedido..."
                    class="w-full border border-pink-200
                           rounded-xl p-3 outline-none
                           focus:ring-2 focus:ring-pink-300
                           resize-none text-sm"
                ></textarea>

                <p class="text-xs text-gray-500 text-right mt-1">
                    {{ motivoCancelacion.length }}/1000 caracteres
                </p>

            </div>

            <!-- MENSAJE DE ERROR -->
            <p
                v-if="errorCancelacion"
                role="alert"
                class="bg-red-50 text-red-600 rounded-xl p-3 text-sm"
            >
                {{ errorCancelacion }}
            </p>

            <!-- BOTONES -->
            <div class="flex gap-3">

                <button
                    type="button"
                    @click="cerrarModalCancelacion"
                    :disabled="procesandoCancelacion"
                    class="flex-1 border rounded-xl p-3
                           text-gray-600 hover:bg-gray-50"
                >
                    Volver
                </button>

                <button
                    type="submit"
                    :disabled="
                        procesandoCancelacion ||
                        !motivoCancelacion.trim() ||
                        !puedeCancelarPedido
                    "
                    class="flex-1 bg-pink-600 hover:bg-pink-700
                           text-white rounded-xl p-3 font-semibold
                           disabled:opacity-50"
                >
                    {{ procesandoCancelacion
                        ? 'Cancelando...'
                        : 'Confirmar cancelación' }}
                </button>

            </div>

        </form>

    </section>

</div>
<!-- MODAL DE TÉRMINOS Y CONDICIONES - RF36 -->
<div
    v-if="modalTerminos && terminosAnticipo"
    class="fixed inset-0 z-[90] bg-black/50
           flex items-center justify-center p-4"
    @click.self="cerrarModalTerminos"
    @keydown.esc.stop="cerrarModalTerminos"
>

    <section
        role="dialog"
        aria-modal="true"
        aria-labelledby="titulo-terminos"
        class="bg-white rounded-2xl w-full max-w-lg
               max-h-[90vh] overflow-y-auto shadow-xl"
    >

        <!-- ENCABEZADO -->
        <header class="bg-pink-50 border-b border-pink-100
                       rounded-t-2xl p-5 flex justify-between
                       items-center gap-3">

            <div>
                <h2
                    id="titulo-terminos"
                    class="text-xl font-bold text-pink-700"
                >
                    {{ terminosAnticipo.titulo }}
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Pedido personalizado #{{ terminosAnticipo.pedido_id }}
                </p>
            </div>

            <button
                type="button"
                aria-label="Cerrar términos"
                @click="cerrarModalTerminos"
                :disabled="procesandoTerminos"
                class="text-gray-500 hover:text-pink-600"
            >
                <X :size="24" />
            </button>

        </header>

        <div class="p-5 space-y-5">

            <!-- INFORMACIÓN DEL ANTICIPO -->
            <div class="grid grid-cols-2 gap-3">

                <div class="bg-gray-50 rounded-xl p-4">

                    <p class="text-xs text-gray-500">
                        Total del pedido
                    </p>

                    <p class="text-xl font-bold text-gray-800">
                        {{ moneda(terminosAnticipo.total) }}
                    </p>

                </div>

                <div class="bg-pink-50 rounded-xl p-4">

                    <p class="text-xs text-pink-600">
                        Anticipo requerido (50%)
                    </p>

                    <p class="text-xl font-bold text-pink-700">
                        {{ moneda(terminosAnticipo.anticipo_requerido) }}
                    </p>

                </div>

            </div>

            <!-- ADVERTENCIA -->
            <div class="bg-amber-50 border border-amber-200
                        rounded-xl p-4 text-sm text-amber-800">

                <p class="font-bold mb-1">
                    Información importante
                </p>

                <p>
                    Antes de realizar tu transferencia, leé
                    detenidamente las condiciones de tu
                    pedido personalizado.
                </p>

            </div>

            <!-- CONDICIONES OFICIALES -->
            <div class="space-y-3">

                <h3 class="font-semibold text-gray-800">
                    Condiciones del anticipo
                </h3>

                <div
                    v-for="(condicion, index) in terminosAnticipo.condiciones"
                    :key="index"
                    class="flex items-start gap-3 text-sm
                           text-gray-600"
                >

                    <span class="flex-shrink-0 w-6 h-6
                                 rounded-full bg-pink-100
                                 text-pink-700 flex items-center
                                 justify-center font-semibold">

                        {{ index + 1 }}

                    </span>

                    <p>{{ condicion }}</p>

                </div>

            </div>

            <!-- ACEPTACIÓN -->
            <label class="flex items-start gap-3 p-4
                          border border-pink-200 rounded-xl
                          bg-pink-50 cursor-pointer">

                <input
                    v-model="terminosAceptados"
                    type="checkbox"
                    :disabled="procesandoTerminos"
                    class="w-5 h-5 mt-0.5 accent-pink-600"
                />

                <span class="text-sm font-medium text-gray-700">

                    He leído y acepto los términos y
                    condiciones del anticipo de mi
                    pedido personalizado.

                </span>

            </label>

            

            <!-- MENSAJE DE ERROR -->
            <p
                v-if="errorTerminos"
                role="alert"
                class="bg-red-50 text-red-600
                       rounded-xl p-3 text-sm"
            >
                {{ errorTerminos }}
            </p>

            <!-- BOTONES -->
            <div class="flex gap-3">

                <button
                    type="button"
                    @click="cerrarModalTerminos"
                    :disabled="procesandoTerminos"
                    class="flex-1 border border-gray-200
                           rounded-xl p-3 text-gray-600
                           hover:bg-gray-50"
                >
                    Volver
                </button>

                <button
                    type="button"
                    @click="confirmarTerminosAnticipo"
                    :disabled="!terminosAceptados || procesandoTerminos"
                    class="flex-1 bg-pink-600 hover:bg-pink-700
                           text-white rounded-xl p-3 font-semibold
                           disabled:opacity-50
                           disabled:cursor-not-allowed"
                >
                    {{ procesandoTerminos
                        ? 'Guardando...'
                        : 'Aceptar y continuar' }}
                </button>

            </div>

        </div>

    </section>

</div>
     </Teleport>

    </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Bodoni+Moda:wght@600&display=swap');
main h1, [role="dialog"] h2 {font-family:'Bodoni Moda',Georgia,serif;color:#65213e}
.resumen-yoly > div {background:#fce3ef;border-color:#f4c7de}
.resumen-yoly > div:nth-child(2) {background:#f2eaff;border-color:#e1ccf8}
.resumen-yoly > div:nth-child(3) {background:#e3f7ed;border-color:#c4ecdb}
.resumen-yoly .text-gray-500 {color:#62465a}
[role="dialog"] {background:#fff8fc}
.motivo-yoly {margin-top:6px;min-width:155px;max-width:300px;background:#fff0f3;border-radius:12px;padding:10px;color:#8f1d42;white-space:pre-wrap;overflow-wrap:anywhere;text-transform:none;text-align:left}
.motivo-yoly button {display:block;margin-top:10px;color:#a71152;text-decoration:underline;font-weight:600;cursor:pointer}

.abono-yoly{color:#502139;min-width:0;overflow-wrap:anywhere}
.bancos-yoly{background:#f1e9fb;border:1px solid #e4d4f2;border-radius:18px;padding:16px}
.bancos-yoly h4,.abono-yoly button,.elegir-yoly,.previa-yoly a{display:flex;align-items:center;justify-content:center;gap:8px;font-weight:600}
.bancos-yoly h4{justify-content:flex-start;color:#622155;font-size:17px}
.bancos-yoly article{margin:12px 0;padding:14px;background:#fff7fb;border-radius:14px}
.bancos-yoly p,.abono-yoly small{color:#674959;font-size:14px}
.numero-yoly{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-top:8px}
.numero-yoly b{font-size:21px;letter-spacing:.03em;user-select:all;color:#90114a}
.abono-yoly button{border:1px solid #e6bbd1;border-radius:13px;color:#8c1347;padding:10px 14px;background:#fce4f0;min-height:44px}
.abono-yoly button[type=submit]{background:#98114c;color:white;border-color:#98114c}
.abono-yoly fieldset{min-inline-size:0;grid-template-columns:repeat(2,minmax(0,1fr))}
.abono-yoly fieldset>*{min-width:0;font-weight:600}
.abono-yoly fieldset input:not([type=file]),.abono-yoly select{width:100%;min-width:0;box-sizing:border-box;border:1px solid #ddb5c9;background:#fff6fa;border-radius:12px;padding:11px;margin-top:5px;font-size:16px;font-weight:400;color:#482035}
.abono-yoly input:focus,.abono-yoly select:focus,.elegir-yoly:focus-within{outline:2px solid #9d1451;outline-offset:2px}
.adjunto-yoly{grid-column:1/-1}
.elegir-yoly{position:relative;border:1px dashed #b95182;border-radius:14px;background:#fbe6f0;padding:16px;margin:7px 0;color:#8c1247}
.elegir-yoly input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer}
.previa-yoly{display:grid;grid-template-columns:minmax(0,1fr);justify-items:center;gap:12px;padding:12px;background:#f4ecfd;border-radius:14px;margin-top:10px}
.previa-yoly img{max-width:100%;max-height:320px;object-fit:contain}
.previa-yoly iframe{width:100%;height:300px;border:0}
.previa-yoly a,.adjunto-yoly [role=alert]{color:#901144}
@media(max-width:639px){
.abono-yoly fieldset{grid-template-columns:minmax(0,1fr)}
.abono-yoly button{width:100%}
.bancos-yoly{padding:11px}
.bancos-yoly article{padding:10px}
}
</style>
