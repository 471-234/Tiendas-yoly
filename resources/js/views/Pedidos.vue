<script setup>
import ReciboPago from './ReciboPago.vue'
function fechaLocalPedido(valor) {
    if (!valor || !/Z$|[+-]\d\d:\d\d$/.test(valor)) return fecha(valor)
    const instante = new Date(valor)
    if (Number.isNaN(instante.getTime())) return fecha(valor)
    const local = new Intl.DateTimeFormat('sv-SE', {timeZone:'America/Tegucigalpa'}).format(instante)
    return local.split('-').reverse().join('/')
}

import PlanCuotas from './PlanCuotas.vue';
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { registrarPago, confirmarPago, rechazarPago } from '../Services/pagos.js';
import { RouterLink, useRoute } from 'vue-router';
import CuentasPorCobrar from './CuentasPorCobrar.vue';
const rutaActual = useRoute();
const enCobros = computed(() => rutaActual.query.vista === 'cobros');
import { usarDescargaComprobante } from '../Services/comprobantes.js';
const { descargando, errorDescarga, descargarComprobante } = usarDescargaComprobante();
import { ArrowLeft, Search, Eye, X, ShoppingBag, Clock, Package, CheckCircle2, LoaderCircle, Wallet, Truck, PackageOpen, PackageCheck, XCircle, RefreshCw, CalendarDays, Save, Download } from 'lucide-vue-next';
import {
    actualizarEstadoPedido,
    listarPedidos,
    obtenerPedido,
    obtenerFinanzasPedido,
    obtenerResumenPedidos,
    actualizarFechaEntrega,
    obtenerReferenciaImagen,
    cotizarPedido,
    cancelarPedido
} from '../Services/pedidos.js';

const preciosCotizacion = ref({});
const enviandoCotizacion = ref(false);
const errorCotizacion = ref('');
const mensajeCotizacion = ref('');
const estadosSinAceptar = ['pendiente_cotizacion', 'cotizacion_enviada', 'cotizacion_rechazada'];
const puedeCotizar = computed(() => detalle.value?.tipo_pedido === 'personalizado' && detalle.value?.estado === 'pendiente_cotizacion');
const bloqueaPago = computed(() => detalle.value?.estado === 'cancelado' || (detalle.value?.tipo_pedido === 'personalizado' && estadosSinAceptar.includes(detalle.value.estado)));
const totalCotizacion = computed(() => (detalle.value?.detalles || []).reduce((s, d) => s + Math.round((Number(preciosCotizacion.value[d.id]) || 0) * 100) * Number(d.cantidad), 0) / 100);
async function enviarCotizacion() {
    if (!puedeCotizar.value || enviandoCotizacion.value || procesandoPago.value || guardandoFecha.value) return;
    errorCotizacion.value = ''; mensajeCotizacion.value = '';
    const detalles = (detalle.value.detalles || []).map(d => ({id: d.id, precio_unitario: Number(preciosCotizacion.value[d.id])}));
    if (!detalles.length || detalles.some(d => !Number.isFinite(d.precio_unitario) || d.precio_unitario < 0.01 || d.precio_unitario > 999999.99 || !/^\d+(\.\d{1,2})?$/.test(String(preciosCotizacion.value[d.id])))) {
        errorCotizacion.value = 'Ingresá un precio válido para cada producto.'; return;
    }
    const id = detalle.value.id;
    enviandoCotizacion.value = true;
    try {
        const r = await cotizarPedido(id, { detalles });
        await verPedido({id});
        await cargarPedidos();
        mensajeCotizacion.value = r.message || 'Cotización enviada correctamente.';
    } catch (e) {
        errorCotizacion.value = Object.values(e.response?.data?.errors || {}).flat().join(' ') || mensajeError(e, 'No se pudo enviar la cotización.');
    } finally { enviandoCotizacion.value = false; }
}
const pedidos = ref([]);
const datosResumen = ref(null);
const errorResumen = ref('');
const busqueda = ref('');
const filtroEstado = ref('');
const filtroTipo = ref('');
const cargando = ref(false);
const error = ref('');
const modal = ref(false);
const detalle = ref(null);
const finanzas = ref(null);
const cargandoDetalle = ref(false);
const errorDetalle = ref('');
const errorFinanzas = ref('');
const fechaEntrega = ref('');
const guardandoFecha = ref(false);
const errorFecha = ref('');
const mensajeFecha = ref('');
const puedeEditarFecha = computed(() => detalle.value && !['entregado', 'cancelado'].includes(detalle.value.estado));
const hoy = computed(() => new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Tegucigalpa', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date()));
let solicitud = 0;
const imagenesReferencia = ref({});
function limpiarReferencias() {
    Object.values(imagenesReferencia.value).forEach(r => {
        if (r.url) URL.revokeObjectURL(r.url);
    });
    imagenesReferencia.value = {};
}
async function cargarReferencia(pedidoId, detalleId, actual = solicitud) {
    const anterior = imagenesReferencia.value[detalleId]?.url;
    if (anterior) URL.revokeObjectURL(anterior);
    imagenesReferencia.value[detalleId] = { cargando: true };
    let url;
    try {
        const blob = await obtenerReferenciaImagen(pedidoId, detalleId);
        if (actual !== solicitud) return;
        if (!(blob instanceof Blob) || !blob.size || !['image/jpeg', 'image/png', 'image/webp'].includes(blob.type)) {
            throw new Error('La API no devolvió una imagen válida.');
        }
        url = URL.createObjectURL(blob);
        const prueba = new Image();
        prueba.src = url;
        await prueba.decode();
        if (actual !== solicitud) return;
        imagenesReferencia.value[detalleId] = { url };
        url = null;
    } catch (e) {
        const estado = e.response?.status;
        console.error('Error de fotografía de referencia', { pedidoId, detalleId, estado, mensaje: e.message });
        if (actual === solicitud) imagenesReferencia.value[detalleId] = {
            error: estado ? `No se pudo cargar la fotografía (HTTP ${estado}).` : 'No se pudo abrir la fotografía. Revisá la respuesta de la API.'
        };
    } finally {
        if (url) URL.revokeObjectURL(url);
    }
}
function errorImagenReferencia(detalleId) {
    const url = imagenesReferencia.value[detalleId]?.url;
    if (url) URL.revokeObjectURL(url);
    imagenesReferencia.value[detalleId] = { error: 'El navegador no pudo mostrar la fotografía.' };
}
onBeforeUnmount(() => { solicitud++; limpiarReferencias(); });
const enlaceSeguro = valor => {
    try { const url = new URL(valor); return ['http:', 'https:'].includes(url.protocol) ? url.href : null; }
    catch { return null; }
};
const estados = {
    pago_completado: 'Pago completado',
    pendiente_cotizacion: 'Pendiente de cotización',
    cotizacion_enviada: 'Cotización enviada',
    cotizacion_rechazada: 'Cotización rechazada',
    pendiente_pago: 'Pendiente de pago', anticipo_recibido: 'Anticipo recibido',
    solicitado_proveedor: 'Solicitado al proveedor', recibido_tienda: 'Recibido en tienda',
    listo_entrega: 'Listo para entrega', entregado: 'Entregado', cancelado: 'Cancelado'
};
const nombreEstado = e => estados[e] || e || 'Sin estado';
const nombreCliente = p => [p.cliente?.nombre, p.cliente?.apellido].filter(Boolean).join(' ') || 'Sin cliente';
const moneda = n => Number(n ?? 0).toLocaleString('es-HN', { style: 'currency', currency: 'HNL' });
const fecha = f => f ? String(f).slice(0,10).split('-').reverse().join('/') : 'Por confirmar';
const tipo = p => p.tipo_pedido === 'personalizado' ? 'Personalizado' : 'Normal';
const claseEstado = e => e === 'entregado' ? 'bg-green-100 text-green-700' : e === 'cancelado' ? 'bg-red-100 text-red-700' : e === 'pendiente_pago' ? 'bg-amber-100 text-amber-700' : 'bg-purple-100 text-purple-700';
const mensajeError = (e, defecto) => e.response?.data?.mensaje || e.response?.data?.message || defecto;
async function cargarPedidos() {
    if (cargando.value) return;
    cargando.value = true;
    error.value = '';
    errorResumen.value = '';
    datosResumen.value = null;
    try {
        const [lista, resumenApi] = await Promise.allSettled([
            listarPedidos(), obtenerResumenPedidos()
        ]);
        if (lista.status === 'fulfilled') pedidos.value = lista.value;
        else error.value = mensajeError(lista.reason, 'No se pudieron cargar los pedidos.');
        if (resumenApi.status === 'fulfilled') datosResumen.value = resumenApi.value;
        else errorResumen.value = mensajeError(resumenApi.reason, 'No se pudo cargar el resumen.');
    } finally { cargando.value = false; }
}
const filtrados = computed(() => {
    const texto = busqueda.value.trim().toLowerCase();
    return pedidos.value.filter(p => `${p.id} ${p.codigo_seguimiento || ''} ${nombreCliente(p)}`.toLowerCase().includes(texto)
        && (!filtroEstado.value || p.estado === filtroEstado.value)
        && (!filtroTipo.value || p.tipo_pedido === filtroTipo.value));
});
// Contadores obtenidos directamente de la API.
function estadoFinanciero(p) {
    if (['pendiente_cotizacion','cotizacion_enviada','cotizacion_rechazada'].includes(p.estado)) return 'Sin cotización aceptada';
    if (!Array.isArray(p.pagos)) return 'No disponible';
    const confirmado = p.pagos.filter(x => x.estado === 'confirmado').reduce((s,x) => s + centavosPago(x.monto), 0);
    const pendiente = p.pagos.some(x => x.estado === 'pendiente_verificacion');
    if (centavosPago(p.total) > 0 && confirmado >= centavosPago(p.total)) return 'Pagado';
    if (confirmado > 0) return 'Pago parcial';
    if (pendiente) return 'Por verificar';
    if (p.pagos.some(x => x.estado === 'rechazado')) return 'Pago rechazado';
    return centavosPago(p.total) > 0 ? 'Sin pagar' : 'Sin monto';
}
const nombreEstadoPago = e => ({ pendiente_verificacion: 'Pendiente de verificación', confirmado: 'Confirmado', rechazado: 'Rechazado' }[e] || e);
const claseEstadoPago = e => e === 'rechazado' ? 'text-red-600 font-semibold' : e === 'confirmado' ? 'text-green-700 font-semibold' : 'text-amber-700';
const cantidadEstado = estado => datosResumen.value?.resumen?.[estado] ?? 0;
const resumen = computed(() => [
    { nombre: 'Total de pedidos', cantidad: datosResumen.value?.total_pedidos ?? 0, icono: ShoppingBag },
    { nombre: 'Pagos completados', cantidad: cantidadEstado('pago_completado'), icono: CheckCircle2 },
    { nombre: 'Pendientes de pago', cantidad: cantidadEstado('pendiente_pago'), icono: Clock },
    { nombre: 'En proceso', cantidad: ['anticipo_recibido', 'solicitado_proveedor', 'recibido_tienda', 'listo_entrega'].reduce((total, estado) => total + Number(cantidadEstado(estado)), 0), icono: Package },
    { nombre: 'Anticipo recibido', cantidad: cantidadEstado('anticipo_recibido'), icono: Wallet },
    { nombre: 'Solicitados al proveedor', cantidad: cantidadEstado('solicitado_proveedor'), icono: Truck },
    { nombre: 'Recibidos en tienda', cantidad: cantidadEstado('recibido_tienda'), icono: PackageOpen },
    { nombre: 'Listos para entrega', cantidad: cantidadEstado('listo_entrega'), icono: PackageCheck },
    { nombre: 'Entregados', cantidad: cantidadEstado('entregado'), icono: CheckCircle2 },
    { nombre: 'Cancelados', cantidad: cantidadEstado('cancelado'), icono: XCircle }
]);
async function verPedido(p) {
    avisoEstado.value = '';
    errorEstado.value = '';
    modalCancelacion.value = false;
    motivoCancelacion.value = '';
    errorCancelacion.value = '';
    mensajeCancelacion.value = '';
    const actual = ++solicitud;
    preciosCotizacion.value = {}; errorCotizacion.value = ''; mensajeCotizacion.value = '';
    limpiarReferencias();
    errorDescarga.value = '';
    formularioPagoAbierto.value = false; errorPago.value = ''; mensajePago.value = '';
    fechaEntrega.value = ''; errorFecha.value = ''; mensajeFecha.value = '';
    modal.value = true; detalle.value = null; finanzas.value = null;
    errorDetalle.value = ''; errorFinanzas.value = ''; cargandoDetalle.value = true;
    const [d, f] = await Promise.allSettled([obtenerPedido(p.id), obtenerFinanzasPedido(p.id)]);
    if (actual !== solicitud) return;
    if (d.status === 'fulfilled') {
        detalle.value = d.value;
        preciosCotizacion.value = Object.fromEntries((d.value.detalles || []).map(item => [item.id, '']));
        for (const item of d.value.detalles || []) {
            if (item.referencia_imagen) cargarReferencia(d.value.id, item.id, actual);
        }
        fechaEntrega.value = String(d.value.fecha_entrega_prevista || '').slice(0, 10);
    }
    else errorDetalle.value = mensajeError(d.reason, 'No se pudo consultar el pedido.');
    if (f.status === 'fulfilled') finanzas.value = f.value.pedido;
    else errorFinanzas.value = mensajeError(f.reason, 'No se pudieron consultar las finanzas.');
    cargandoDetalle.value = false;
}
async function guardarFechaEntrega() {
    if (!puedeEditarFecha.value || guardandoFecha.value || procesandoPago.value || enviandoCotizacion.value) return;
    errorFecha.value = ''; mensajeFecha.value = '';
    if (!fechaEntrega.value || fechaEntrega.value < hoy.value) {
        errorFecha.value = 'Seleccione una fecha válida, igual o posterior a hoy.';
        return;
    }
    const id = detalle.value.id;
    guardandoFecha.value = true;
    try {
        const respuesta = await actualizarFechaEntrega(id, fechaEntrega.value);
        const nuevaFecha = respuesta.pedido.fecha_entrega_prevista;
        detalle.value = { ...detalle.value, fecha_entrega_prevista: nuevaFecha };
        pedidos.value = pedidos.value.map(p => p.id === id ? { ...p, fecha_entrega_prevista: nuevaFecha } : p);
        fechaEntrega.value = String(nuevaFecha).slice(0, 10);
        mensajeFecha.value = respuesta.message || 'Fecha guardada correctamente.';
    } catch (e) {
        errorFecha.value = e.response?.data?.errors?.fecha_entrega_prevista?.[0] || mensajeError(e, 'No se pudo guardar la fecha.');
    } finally { guardandoFecha.value = false; }
}
function cerrar() {
    if (cambiandoEstado.value) return;

    if (
        guardandoFecha.value ||
        procesandoPago.value ||
        enviandoCotizacion.value ||
        procesandoCancelacion.value
    ) return;

    if (modalCancelacion.value) {
        cerrarModalCancelacion();
        return;
    }

    cancelarConfirmacion();

    solicitud++;
    limpiarReferencias();

    modal.value = false;
}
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

// GESTIÓN DE PAGOS RF45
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
const puedeRegistrarPago = computed(() => !!finanzas.value && !!detalle.value && !bloqueaPago.value && disponiblePago.value > 0);
function abrirFormularioPago() {
    if (!puedeRegistrarPago.value || procesandoPago.value) return;
    errorPago.value = ''; mensajePago.value = '';
    formularioPago.value = {monto:'', cuota_id:'', metodo_pago:'efectivo', fecha_pago:hoyPago(), referencia:'', comprobante_archivo:null};
    formularioPagoAbierto.value = true;
}
function seleccionarComprobante(e) { formularioPago.value.comprobante_archivo = e.target.files?.[0] || null; }
function errorOperacionPago(e) { return Object.values(e.response?.data?.errors || {}).flat().join(' ') || e.response?.data?.message || 'No se pudo completar la operación. Actualizá el pedido antes de reintentar.'; }
async function guardarPago() {
    if (guardandoFecha.value || procesandoPago.value || !puedeRegistrarPago.value) return;
    errorPago.value = ''; mensajePago.value = '';
    const f = formularioPago.value;
    if (!/^\d+(\.\d{1,2})?$/.test(String(f.monto)) || Number(f.monto)<=0 || centavosPago(f.monto)>centavosPago(limitePago.value)) { errorPago.value='Ingresá un monto válido dentro del saldo disponible.'; return; }
    if (!f.fecha_pago || f.fecha_pago > hoyPago()) { errorPago.value='Seleccioná una fecha válida.'; return; }
    if (false && !f.comprobante_archivo) { errorPago.value='Adjuntá el comprobante.'; return; }
    if (f.comprobante_archivo && (f.comprobante_archivo.size > 5120*1024 || !/\.(jpe?g|png|pdf)$/i.test(f.comprobante_archivo.name))) { errorPago.value='Seleccioná un JPG, PNG o PDF de hasta 5 MB.'; return; }
    const id = detalle.value.id;
    procesandoPago.value = true;
    try {
        const r = await registrarPago({...f,pedido_id:id});
        formularioPagoAbierto.value = false;
        await verPedido({id}); await cargarPedidos();
        mensajePago.value = r.message || 'Pago registrado.';
    } catch(e) { errorPago.value = errorOperacionPago(e); }
    finally { procesandoPago.value = false; }
}

const confirmacionPago = ref(null);
function cancelarConfirmacion() { confirmacionPago.value = null; }
function solicitarConfirmacion(pago, confirmar) {
    if (procesandoPago.value || guardandoFecha.value) return;
    confirmacionPago.value = { pago, confirmar, motivo: '' };
}
async function aceptarConfirmacion() {
    const accion = confirmacionPago.value;
    if (!accion || (!accion.confirmar && !accion.motivo.trim())) return;
    confirmacionPago.value = null;
    await procesarPago(accion.pago, accion.confirmar === true, accion.motivo.trim());
}
async function procesarPago(pago, confirmar, motivo) {
    if (procesandoPago.value || guardandoFecha.value || pago.estado !== 'pendiente_verificacion' || (confirmar && bloqueaPago.value)) return;
    const id = detalle.value.id;
    procesandoPago.value = true; errorPago.value = ''; mensajePago.value = '';
    try {
        const r = await (confirmar ? confirmarPago(pago.id) : rechazarPago(pago.id, motivo));
        await verPedido({id});
        await cargarPedidos();
        if (errorDetalle.value || errorFinanzas.value) {
            errorPago.value = 'La operación se realizó, pero no se pudo actualizar toda la información. Volvé a abrir el pedido.';
        }
        mensajePago.value = r?.message || (confirmar ? 'Pago confirmado correctamente.' : 'Pago rechazado correctamente.');
    } catch(e) { errorPago.value = errorOperacionPago(e); }
    finally { procesandoPago.value = false; }
}
// CANCELACIÓN DE PEDIDOS - RF30 Y RF31

const modalCancelacion = ref(false);
const motivoCancelacion = ref('');
const procesandoCancelacion = ref(false);
const errorCancelacion = ref('');
const mensajeCancelacion = ref('');

const motivoBloqueoCancelacion = computed(() => {

    if (!detalle.value) {
        return 'No hay un pedido seleccionado.';
    }

    if (['entregado', 'cancelado'].includes(detalle.value.estado)) {
        return 'No se puede cancelar un pedido entregado o cancelado.';
    }

    if (!finanzas.value || !Array.isArray(finanzas.value.pagos)) {
        return 'No se pudo verificar la información financiera.';
    }

    const pagos = finanzas.value.pagos;

    const tieneConfirmados = pagos.some(
        p => p.estado === 'confirmado'
    );

    const tienePendientes = pagos.some(
        p => p.estado === 'pendiente_verificacion'
    );

    if (detalle.value.tipo_pedido === 'normal' && tieneConfirmados) {
        return 'No se permite cancelar ni solicitar reembolso después del depósito.';
    }

    if (tienePendientes) {
        return 'El pedido tiene pagos pendientes de verificación.';
    }

    if (detalle.value.tipo_pedido === 'personalizado' && tieneConfirmados) {
        return 'El pedido personalizado tiene pagos confirmados.';
    }

    const estadosBloqueados = [
        'pago_completado',
        'anticipo_recibido',
        'solicitado_proveedor',
        'recibido_tienda',
        'listo_entrega'
    ];

    if (estadosBloqueados.includes(detalle.value.estado)) {
        return 'No se puede cancelar un pedido que ya está en proceso.';
    }

    return '';
});

const puedeCancelarPedido = computed(() =>
    !!detalle.value &&
    !motivoBloqueoCancelacion.value &&
    !cargandoDetalle.value
);

function abrirModalCancelacion() {

    if (
        !puedeCancelarPedido.value ||
        procesandoPago.value ||
        guardandoFecha.value ||
        enviandoCotizacion.value ||
        procesandoCancelacion.value ||
        confirmacionPago.value
    ) return;

    formularioPagoAbierto.value = false;
    motivoCancelacion.value = '';
    errorCancelacion.value = '';
    mensajeCancelacion.value = '';
    modalCancelacion.value = true;
}

function cerrarModalCancelacion() {

    if (procesandoCancelacion.value) return;

    modalCancelacion.value = false;
    motivoCancelacion.value = '';
    errorCancelacion.value = '';
}

async function confirmarCancelacionPedido() {

    if (
        !puedeCancelarPedido.value ||
        procesandoCancelacion.value ||
        procesandoPago.value ||
        guardandoFecha.value ||
        enviandoCotizacion.value
    ) return;

    errorCancelacion.value = '';

    const motivo = motivoCancelacion.value.trim();

    if (!motivo || motivo.length > 1000) {
        errorCancelacion.value =
            'Ingresá un motivo válido de cancelación.';
        return;
    }

    const id = detalle.value.id;

    procesandoCancelacion.value = true;

    try {

        const respuesta = await cancelarPedido(id, motivo);

        detalle.value = {
            ...detalle.value,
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
            respuesta.message || 'Pedido cancelado correctamente.';

        if (errorDetalle.value || errorFinanzas.value) {
            mensajeCancelacion.value +=
                ' Volvé a abrir el pedido para actualizar la información.';
        }

    } catch (e) {

        errorCancelacion.value =
            Object.values(e.response?.data?.errors || {})
                .flat()
                .join(' ') ||
            mensajeError(e, 'No se pudo cancelar el pedido.');

    } finally {
        procesandoCancelacion.value = false;
    }
}
const cambiandoEstado = ref(false);
const avisoEstado = ref('');
const errorEstado = ref('');

function pasoPedido(p, f) {
    if (!p) return null;
    const ruta = p.tipo_pedido === 'normal'
        ? [p.estado === 'pendiente_pago' ? 'pendiente_pago' : 'pago_completado', 'listo_entrega', 'entregado']
        : ['anticipo_recibido', 'solicitado_proveedor', 'recibido_tienda', 'listo_entrega', 'entregado'];
    const i = ruta.indexOf(p.estado);
    if (i < 0 || !ruta[i + 1]) return null;
    const estado = ruta[i + 1];
    const normal = p.tipo_pedido === 'normal';
    const completo = estado === 'entregado';
    const total = centavosPago(p.total);
    const requerido = normal ? 0 : completo ? total : Math.max(Math.ceil(total/2), centavosPago(p.anticipo_requerido));
    const pagado = centavosPago(f?.total_pagado);
    const valido = f?.total_pagado != null && Number.isFinite(pagado) &&
        total > 0 && (normal || requerido > 0) && Number(f.id) === Number(p.id);
    const falta = Math.max(0, requerido - pagado);
    const bloqueo = !valido ? 'No se pudo verificar el pago. Volvé a abrir el pedido.'
        : falta ? `Faltan ${moneda(falta / 100)} para completar el ${completo ? 'pago' : 'anticipo'}. Solo cuentan los pagos confirmados.` : '';
    return { estado, bloqueo };
}

const paso = computed(() => pasoPedido(detalle.value, finanzas.value));
const ocupadoEstado = computed(() => cambiandoEstado.value || procesandoPago.value ||
    enviandoCotizacion.value || guardandoFecha.value || procesandoCancelacion.value ||
    modalCancelacion.value || !!confirmacionPago.value || formularioPagoAbierto.value);

const dialogoEstado = ref(null);
const cambioPendiente = ref(null);

function avanzarPedido() {
    if (ocupadoEstado.value || !paso.value || paso.value.bloqueo || dialogoEstado.value?.open) return;
    cambioPendiente.value = { id: detalle.value.id, destino: paso.value.estado };
    dialogoEstado.value.showModal();
}

function volverEstado() {
    cambioPendiente.value = null;
    dialogoEstado.value?.close();
}

async function confirmarEstado() {
    if (!cambioPendiente.value || ocupadoEstado.value) return;
    const { id, destino } = cambioPendiente.value;
    volverEstado();
    if (detalle.value?.id !== id || paso.value?.estado !== destino || paso.value.bloqueo) return;
    cambiandoEstado.value = true;
    let fallo = '';
    try {
        try {
            await actualizarEstadoPedido(id, destino);
        } catch (e) {
            fallo = mensajeError(e, 'No se pudo confirmar el cambio. Verificá el estado antes de reintentar.');
        }
        await verPedido({ id });
        await cargarPedidos();
        if (detalle.value?.id === id) {
            errorEstado.value = fallo;
            if (!fallo) avisoEstado.value = 'Estado actualizado a «' + nombreEstado(destino) + '».';
        }
    } finally {
        cambiandoEstado.value = false;
    }
}

</script>

<template>
    <main class="min-h-screen bg-[#FFF8FC] p-4 sm:p-6 lg:p-10">
        <div class="max-w-7xl mx-auto space-y-6">
            <RouterLink to="/inicio" class="inline-flex items-center gap-2 text-pink-600 text-sm"><ArrowLeft :size="18" /> Volver al panel</RouterLink>
            <div class="flex flex-wrap justify-between gap-3 items-center">
                <h1 class="text-3xl font-bold text-[#54233f]" style="font-family:'Bodoni Moda',Georgia,serif">{{ enCobros ? 'Cuentas por cobrar' : 'Pedidos' }}</h1>
                <RouterLink :to="enCobros ? '/pedidos' : '/pedidos?vista=cobros'" class="rounded-xl bg-pink-100 text-pink-900 px-4 py-3">{{ enCobros ? 'Ver pedidos' : 'Cuentas por cobrar' }}</RouterLink>
            </div>
            <template v-if="enCobros">
                <button type="button" @click="cargarPedidos" :disabled="cargando" class="text-pink-800 inline-flex items-center gap-2"><RefreshCw :size="17"/>Actualizar saldos</button>
                <p v-if="cargando" role="status">Consultando saldos…</p>
                <p v-else-if="error" role="alert">{{error}}</p>
                <CuentasPorCobrar v-else :pedidos="pedidos" @abrir="verPedido"/>
            </template>
            <template v-else>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-gray-800">Resumen de pedidos</h2>
                <button @click="cargarPedidos" :disabled="cargando" class="inline-flex items-center gap-2 rounded-xl bg-pink-50 px-4 py-2 text-sm text-pink-600 disabled:opacity-50"><RefreshCw :size="18" :class="{ 'animate-spin': cargando }" /> Actualizar</button>
            </div>
            <p v-if="cargando" class="text-sm text-gray-500">Cargando resumen...</p>
            <p v-else-if="errorResumen" role="alert" class="text-sm text-red-600">{{ errorResumen }}</p>
            <div v-else-if="datosResumen" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <article v-for="r in resumen" :key="r.nombre" class="bg-white border border-pink-100 rounded-2xl p-4">
                    <component :is="r.icono" class="text-pink-500 mb-3" :size="24" />
                    <p class="text-sm text-gray-500">{{ r.nombre }}</p><p class="text-2xl font-bold text-gray-800">{{ r.cantidad }}</p>
                </article>
            </div>
            <section class="bg-white rounded-2xl border border-pink-100 p-4 sm:p-6 space-y-4">
                <div class="grid sm:grid-cols-3 gap-3">
                    <label class="flex items-center gap-2 border border-pink-100 rounded-xl px-3"><Search :size="18" class="text-pink-500"/><input v-model="busqueda" aria-label="Buscar pedidos" placeholder="Cliente, código o ID" class="w-full py-3 outline-none text-sm" /></label>
                    <select v-model="filtroEstado" aria-label="Estado" class="border border-pink-100 rounded-xl p-3 text-sm"><option value="">Todos los estados</option><option v-for="(nombre, valor) in estados" :key="valor" :value="valor">{{ nombre }}</option></select>
                    <select v-model="filtroTipo" aria-label="Tipo" class="border border-pink-100 rounded-xl p-3 text-sm"><option value="">Todos los tipos</option><option value="normal">Normal</option><option value="personalizado">Personalizado</option></select>
                </div>
                <p v-if="cargando" class="py-10 text-center text-gray-500">Cargando pedidos...</p>
                <div v-else-if="error" class="text-red-600 p-4" role="alert">{{ error }} <button @click="cargarPedidos" class="underline ml-2">Reintentar</button></div>
                <div v-else class="lista-yoly overflow-x-auto">
                    <table class="w-full text-sm text-left whitespace-nowrap">
                        <thead class="bg-pink-50 text-gray-600"><tr><th v-for="h in ['Pedido','Cliente','Tipo','Fecha','Entrega','Total','Estado','Estado del pago','Acción']" :key="h" class="p-3">{{ h }}</th></tr></thead>
                        <tbody><tr v-for="p in filtrados" :key="p.id" class="border-b border-pink-50"><td data-label="Pedido" class="p-3"><p class="font-semibold">#{{ p.id }}</p><p class="text-xs text-gray-500">{{ p.codigo_seguimiento }}</p></td><td data-label="Cliente" class="p-3">{{ nombreCliente(p) }}</td><td data-label="Tipo" class="p-3">{{ tipo(p) }}</td><td data-label="Fecha" class="p-3">{{ fechaLocalPedido(p.fecha_pedido) }}</td><td data-label="Entrega" class="p-3">{{ fecha(p.fecha_entrega_prevista) }}</td><td data-label="Total" class="p-3 font-medium">{{ moneda(p.total) }}</td><td data-label="Estado" class="p-3"><span :class="claseEstado(p.estado)" class="px-2 py-1 rounded-lg text-xs">{{ nombreEstado(p.estado) }}</span></td><td data-label="Estado del pago" class="p-3"><span class="rounded-lg px-2 py-1 text-xs" :class="estadoFinanciero(p) === 'Pagado' ? 'bg-green-100 text-green-700' : estadoFinanciero(p) === 'Pago rechazado' ? 'bg-red-100 text-red-700' : 'bg-amber-50 text-gray-700'">{{ estadoFinanciero(p) }}</span></td><td data-label="Acción" class="p-3"><button @click="verPedido(p)" class="text-pink-600 flex items-center gap-1" :aria-label="`Ver pedido ${p.id}`"><Eye :size="19" /> Ver</button></td></tr></tbody>
                    </table>
                    <p v-if="!filtrados.length" class="text-center text-gray-500 py-10">No hay pedidos que coincidan con la búsqueda.</p>
                    <p class="text-xs text-gray-500 mt-4">Mostrando {{ filtrados.length }} de {{ pedidos.length }} pedidos.</p>
                </div>
            </section>
            </template>
        </div>
        <Teleport to="body">
            <div v-if="modal" @click.self="cerrar" @keydown.esc="cerrar" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <section :inert="cambiandoEstado" role="dialog" aria-modal="true" aria-label="Detalles del pedido" class="bg-white rounded-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto p-5 sm:p-7 space-y-5">
                    <header class="flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">Detalles del pedido <span v-if="detalle">#{{ detalle.id }}</span></h2><button @click="cerrar" :disabled="enviandoCotizacion || procesandoPago || guardandoFecha" aria-label="Cerrar" class="p-2 text-gray-500"><X :size="24"/></button></header>
                    <div v-if="cargandoDetalle" class="flex justify-center gap-2 py-10 text-gray-500"><LoaderCircle class="animate-spin"/> Cargando información...</div>
                    <p v-else-if="errorDetalle" class="text-red-600" role="alert">{{ errorDetalle }}</p>
                    <template v-else-if="detalle">
                        <div class="grid sm:grid-cols-2 gap-3 bg-pink-50 rounded-xl p-4 text-sm">
                            <p><strong>Cliente:</strong> {{ nombreCliente(detalle) }}</p><p><strong>Código:</strong> {{ detalle.codigo_seguimiento }}</p><p><strong>Tipo:</strong> {{ tipo(detalle) }}</p><p><strong>Estado:</strong> {{ nombreEstado(detalle.estado) }}</p><p><strong>Fecha del pedido:</strong> {{ fechaLocalPedido(detalle.fecha_pedido) }}</p><p><strong>Entrega prevista:</strong> {{ fecha(detalle.fecha_entrega_prevista) }}</p><p v-if="detalle.motivo_cancelacion" class="sm:col-span-2"><strong>Motivo de cancelación:</strong> {{ detalle.motivo_cancelacion }}</p>
                        </div>
                        <section v-if="paso || avisoEstado || errorEstado" class="rounded-xl border border-pink-100 p-4 space-y-3 text-sm">
                            <h3 class="flex items-center gap-2 font-bold text-gray-800">
                                <Truck :size="20" class="text-pink-500"/> Estado del pedido
                            </h3>
                            <p v-if="avisoEstado" role="status" class="text-green-700">{{ avisoEstado }}</p>
                            <p v-if="errorEstado" role="alert" class="text-red-700">{{ errorEstado }}</p>
                            <template v-if="paso">
                                <p>Próximo estado · <strong>{{ nombreEstado(paso.estado) }}</strong></p>
                                <p v-if="paso.bloqueo" class="rounded-xl bg-amber-50 p-3 text-amber-900">{{ paso.bloqueo }}</p>
                                <p v-else-if="formularioPagoAbierto">Cerrá el formulario de pago para continuar.</p>
                                <button type="button" @click="avanzarPedido" :disabled="ocupadoEstado || !!paso.bloqueo"
                                    class="rounded-xl bg-pink-600 px-4 py-3 text-white disabled:opacity-50 disabled:cursor-not-allowed">
                                    {{ cambiandoEstado ? 'Actualizando…' : paso.estado === 'entregado' ? 'Confirmar entrega' : 'Marcar como ' + nombreEstado(paso.estado).toLowerCase() }}
                                </button>
                            </template>
                        </section>
                        <section class="border border-pink-100 rounded-xl p-4 space-y-3">
                            <h3 class="flex items-center gap-2 font-bold text-gray-800"><CalendarDays :size="20" class="text-pink-500" /> Programar entrega</h3>
                            <form v-if="puedeEditarFecha" @submit.prevent="guardarFechaEntrega" class="space-y-3">
                                <label for="fecha-entrega" class="block text-sm text-gray-600">Fecha prevista de entrega</label>
                                <div class="flex flex-col sm:flex-row gap-3">
                                    <input id="fecha-entrega" v-model="fechaEntrega" type="date" :min="hoy" required :disabled="enviandoCotizacion || procesandoPago || guardandoFecha" @input="mensajeFecha = ''; errorFecha = ''" class="border border-pink-200 rounded-xl p-3 text-sm flex-1" />
                                    <button type="submit" :disabled="enviandoCotizacion || procesandoPago || guardandoFecha || !fechaEntrega" class="flex items-center justify-center gap-2 bg-pink-500 hover:bg-pink-600 text-white rounded-xl px-4 py-3 text-sm disabled:opacity-50">
                                        <LoaderCircle v-if="guardandoFecha" :size="18" class="animate-spin" /><Save v-else :size="18" /> {{ guardandoFecha ? 'Guardando...' : 'Guardar fecha' }}
                                    </button>
                                </div>
                                <p class="text-xs text-gray-500">La fecha se reflejará en el seguimiento, la agenda y el calendario al consultarlos nuevamente.</p>
                                <p v-if="errorFecha" role="alert" class="text-sm text-red-600">{{ errorFecha }}</p>
                                <p v-if="mensajeFecha" role="status" class="text-sm text-green-700">{{ mensajeFecha }}</p>
                            </form>
                            <p v-else class="text-sm text-gray-500">No se puede modificar la fecha de un pedido entregado o cancelado.</p>
                        </section>
                        <!-- GESTIÓN DE CANCELACIÓN RF30 Y RF31 -->
<section class="border border-pink-100 rounded-xl p-4 space-y-3">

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
    <template v-if="detalle.estado === 'cancelado'">

        <div class="bg-red-50 rounded-xl p-4 space-y-2">

            <p class="font-semibold text-red-700">
                Pedido cancelado
            </p>

            <p class="text-sm text-gray-700">
                <strong>Motivo:</strong>
                {{ detalle.motivo_cancelacion || 'Sin motivo registrado.' }}
            </p>

        </div>

    </template>

    <!-- PERMITIR CANCELACIÓN -->
    <template v-else-if="puedeCancelarPedido">

        <p class="text-sm text-gray-500">
            Podés cancelar este pedido indicando el motivo correspondiente.
        </p>

        <button
            type="button"
            @click="abrirModalCancelacion"
            :disabled="
                procesandoPago ||
                guardandoFecha ||
                enviandoCotizacion ||
                procesandoCancelacion ||
                modalCancelacion ||
                !!confirmacionPago
            "
            class="inline-flex items-center gap-2 border border-red-300
                   text-red-600 hover:bg-red-50 rounded-xl px-4 py-3
                   text-sm font-semibold disabled:opacity-50"
        >
            <XCircle :size="18" />
            Cancelar pedido
        </button>

    </template>

    <!-- CANCELACIÓN BLOQUEADA -->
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
                        <h3 class="font-bold text-gray-800">Productos solicitados</h3>
                        <div v-for="d in detalle.detalles || []" :key="d.id" class="border-b border-pink-100 pb-4 text-sm space-y-3">
                            <div class="flex justify-between gap-3">
                                <div><p class="font-medium">{{ d.nombre_producto || 'Producto' }}</p><p class="text-gray-500">{{ d.cantidad }} × {{ moneda(d.precio_unitario) }}</p></div>
                                <strong>{{ moneda(d.subtotal) }}</strong>
                            </div>
                            <template v-if="detalle.tipo_pedido === 'personalizado'">
                                <p v-if="d.descripcion" class="whitespace-pre-wrap break-words"><strong>Descripción:</strong> {{ d.descripcion }}</p>
                                <div v-if="d.referencia_imagen" class="bg-pink-50 rounded-xl p-3 space-y-2">
                                    <p class="font-semibold">Fotografía de referencia</p>
                                    <p v-if="imagenesReferencia[d.id]?.cargando">Cargando fotografía...</p>
                                    <img v-else-if="imagenesReferencia[d.id]?.url" :src="imagenesReferencia[d.id].url" @error="errorImagenReferencia(d.id)" alt="Fotografía de referencia del producto" class="w-full max-h-72 object-contain rounded-lg bg-white" />
                                    <div v-else-if="imagenesReferencia[d.id]?.error" class="text-red-600">{{ imagenesReferencia[d.id].error }} <button type="button" class="underline" @click="cargarReferencia(detalle.id, d.id)">Reintentar</button></div>
                                </div>
                                <p v-else class="text-gray-500">Sin fotografía de referencia.</p>
                                <a v-if="enlaceSeguro(d.enlace_referencia)" :href="enlaceSeguro(d.enlace_referencia)" target="_blank" rel="noopener noreferrer" class="text-pink-600 underline break-all">Abrir enlace de referencia</a>
                            </template>
                        </div>
                        <p v-if="!detalle.detalles?.length" class="text-gray-500 text-sm">Sin productos registrados.</p>
                        <p v-if="mensajeCotizacion" role="status" class="text-green-700 text-sm">{{ mensajeCotizacion }}</p>
                        <section v-if="puedeCotizar" class="border border-pink-200 rounded-xl p-4 space-y-3">
                            <h3 class="font-bold text-gray-800">Registrar cotización</h3>
                            <p class="text-sm text-gray-500">Ingresá el precio unitario de cada producto solicitado.</p>
                            <form @submit.prevent="enviarCotizacion" class="space-y-3">
                                <fieldset :disabled="enviandoCotizacion || procesandoPago || guardandoFecha" class="space-y-3">
                                    <div v-for="d in detalle.detalles || []" :key="d.id" class="border-b border-pink-100 pb-3">
                                        <p class="font-medium">{{ d.nombre_producto || 'Producto' }} · Cantidad: {{ d.cantidad }}</p>
                                        <label class="block text-sm mt-2">Precio unitario (L)
                                            <input v-model="preciosCotizacion[d.id]" type="number" min="0.01" max="999999.99" step="0.01" required class="block w-full border border-pink-200 rounded-xl p-2" />
                                        </label>
                                        <p class="text-sm mt-2">Subtotal: {{ moneda(Math.round((Number(preciosCotizacion[d.id]) || 0) * 100) * d.cantidad / 100) }}</p>
                                    </div>
                                </fieldset>
                                <div class="bg-pink-50 rounded-xl p-3">
                                    <p class="font-bold">Total: {{ moneda(totalCotizacion) }}</p>
                                    <p class="text-sm">Anticipo estimado (50 %): {{ moneda(totalCotizacion / 2) }}</p>
                                    <p class="text-xs text-gray-500">El anticipo será requerido cuando el cliente acepte.</p>
                                </div>
                                <p v-if="errorCotizacion" role="alert" class="text-red-600 text-sm">{{ errorCotizacion }}</p>
                                <button type="submit" :disabled="enviandoCotizacion || procesandoPago || guardandoFecha || !detalle.detalles?.length" class="w-full bg-pink-600 text-white rounded-xl p-3 disabled:opacity-50">{{ enviandoCotizacion ? 'Enviando...' : 'Enviar cotización al cliente' }}</button>
                            </form>
                        </section>
                        <p v-if="detalle.estado === 'cotizacion_enviada'" class="bg-amber-50 text-amber-800 rounded-xl p-3 text-sm">Cotización enviada. Esperando respuesta del cliente.</p>
                        <p v-if="detalle.estado === 'cotizacion_rechazada'" class="bg-red-50 text-red-700 rounded-xl p-3 text-sm">El cliente rechazó la cotización.</p>
                        <h3 class="font-bold text-gray-800">Información financiera</h3>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
                            <div class="bg-pink-50 p-3 rounded-xl">Total<p class="font-bold">{{ moneda(detalle.total) }}</p></div><div class="bg-pink-50 p-3 rounded-xl">Anticipo requerido<p class="font-bold">{{ moneda(detalle.anticipo_requerido) }}</p></div>
                            <template v-if="finanzas"><div class="bg-green-50 p-3 rounded-xl">Pagado confirmado<p class="font-bold">{{ moneda(finanzas.total_pagado) }}</p></div><div class="bg-amber-50 p-3 rounded-xl">Saldo pendiente<p class="font-bold">{{ moneda(finanzas.saldo_pendiente) }}</p></div></template>
                        </div>
                        <p v-if="errorFinanzas" class="text-red-600 text-sm" role="alert">{{ errorFinanzas }}</p>
                        <template v-if="finanzas">
                            <PlanCuotas v-if="finanzas && detalle" :key="detalle.id" :pedido="detalle" :finanzas="finanzas" admin @actualizar="verPedido" />
<h3 class="font-bold">Cuotas</h3><div v-for="c in finanzas.cuotas || []" :key="c.id" class="border-b border-pink-100 pb-3 text-sm"><p class="font-medium">Cuota {{ c.numero_cuota }} — {{ moneda(c.monto) }}</p><p class="text-gray-500">Vence: {{ fecha(c.fecha_vencimiento) }} · {{ c.estado }}</p><p>Pagado: {{ moneda(c.total_pagado) }} · Saldo: {{ moneda(c.saldo_pendiente) }}</p></div><p v-if="!finanzas.cuotas?.length" class="text-gray-500 text-sm">Sin cuotas registradas.</p>
                            <section class="border border-pink-100 rounded-xl p-4 space-y-3 mb-5">
    <p v-if="finanzas && !bloqueaPago" class="text-sm">Pendiente de verificar: <strong>{{ moneda(pagosReservados / 100) }}</strong> · Disponible para registrar: <strong class="text-pink-700">{{ moneda(disponiblePago) }}</strong></p>
    <p v-if="bloqueaPago && detalle.estado !== 'cancelado'" class="text-sm text-amber-700">Los pagos se habilitarán cuando el cliente acepte la cotización.</p>
    <p v-if="mensajePago" role="status" class="text-green-700 text-sm">{{ mensajePago }}</p>
    <p v-if="errorPago" role="alert" class="text-red-600 text-sm">{{ errorPago }}</p>
    <button v-if="puedeRegistrarPago && !formularioPagoAbierto" type="button" @click="abrirFormularioPago" :disabled="enviandoCotizacion || procesandoPago || guardandoFecha" class="bg-pink-600 text-white rounded-xl px-4 py-2 disabled:opacity-50">+ Registrar pago</button>
    <form v-if="formularioPagoAbierto" @submit.prevent="guardarPago" class="space-y-3">
        <fieldset :disabled="enviandoCotizacion || procesandoPago || guardandoFecha" class="grid sm:grid-cols-2 gap-3">
            <label v-if="!finanzas?.plan_cliente && finanzas?.cuotas?.length" class="text-sm">Cuota (opcional)<select v-model="formularioPago.cuota_id" class="block w-full border rounded-lg p-2"><option value="">Pago general del pedido</option><option v-for="c in cuotasDisponibles" :key="c.id" :value="c.id">Cuota {{ c.numero_cuota }} — {{ moneda(c.disponible) }}</option></select></label>
            <label class="text-sm">Monto (L)<input v-model="formularioPago.monto" type="number" min="0.01" :max="limitePago" step="0.01" required class="block w-full border rounded-lg p-2"/><span class="text-xs text-gray-500">Máximo: {{ moneda(limitePago) }}</span></label>
            <label class="text-sm">Método de pago<select v-model="formularioPago.metodo_pago" class="block w-full border rounded-lg p-2"><option value="transferencia">Transferencia bancaria</option><option value="efectivo">Efectivo</option></select></label>
            <label class="text-sm">Fecha de pago<input v-model="formularioPago.fecha_pago" type="date" :max="hoyPago()" required class="block w-full border rounded-lg p-2"/></label>
            <label class="text-sm sm:col-span-2">Referencia (opcional)<input v-model="formularioPago.referencia" maxlength="255" class="block w-full border rounded-lg p-2"/></label>
            <label class="text-sm sm:col-span-2">Comprobante (opcional)<input type="file" accept=".jpg,.jpeg,.png,.pdf"  @change="seleccionarComprobante" class="block w-full border rounded-lg p-2"/><span class="text-xs text-gray-500">JPG, PNG o PDF · Máximo 5 MB</span></label>
        </fieldset>
        <p class="text-xs text-gray-500">El pago quedará pendiente de verificación.</p>
        <div class="flex flex-wrap gap-2"><button type="submit" :disabled="enviandoCotizacion || procesandoPago || guardandoFecha" class="bg-pink-600 text-white rounded-xl px-4 py-2 disabled:opacity-50">{{ procesandoPago ? 'Guardando...' : 'Registrar pago' }}</button><button type="button" :disabled="procesandoPago" @click="formularioPagoAbierto = false" class="border rounded-xl px-4 py-2">Cancelar</button></div>
    </form>
</section>
<h3 tabindex="-1" id="pagos-aviso" class="font-bold">Pagos registrados</h3><div v-for="p in finanzas.pagos || []" tabindex="-1" :id="'abono-aviso-' + p.id"  :key="p.id" class="flex justify-between gap-2 border-b border-pink-100 pb-3 text-sm"><div><p>{{ p.metodo_pago || p.metodo || 'Pago' }} · {{ fecha(p.fecha_pago) }}</p><p :class="claseEstadoPago(p.estado)">{{ nombreEstadoPago(p.estado) }}</p><p v-if="p.referencia" class="text-xs text-gray-500">Referencia: {{ p.referencia }}</p><p v-if="p.estado === 'rechazado'" class="motivo-yoly"><strong>Motivo:</strong> {{ p.motivo_rechazo || 'Sin motivo registrado.' }}</p><div v-if="p.estado === 'pendiente_verificacion'" class="flex flex-wrap gap-2 mt-2"><button type="button" @click="solicitarConfirmacion(p,true)" :disabled="enviandoCotizacion || procesandoPago || guardandoFecha || bloqueaPago" class="bg-green-100 text-green-800 rounded-lg px-3 py-2 disabled:opacity-50">Confirmar</button><button type="button" @click="solicitarConfirmacion(p,false)" :disabled="enviandoCotizacion || procesandoPago || guardandoFecha" class="bg-red-100 text-red-800 rounded-lg px-3 py-2 disabled:opacity-50">Rechazar</button></div></div><div class="text-right space-y-2"><strong>{{ moneda(p.monto) }}</strong><div><button v-if="p.comprobante" type="button" @click="descargarComprobante(p)" :disabled="descargando !== null" class="inline-flex items-center gap-1 text-pink-600 hover:text-pink-800 disabled:opacity-50 whitespace-nowrap"><LoaderCircle v-if="descargando === p.id" :size="16" class="animate-spin"/><Download v-else :size="16"/> {{ descargando === p.id ? 'Descargando...' : 'Descargar transferencia' }}</button><span v-else class="text-gray-500 text-xs">Sin archivo adjunto</span><ReciboPago v-if="p.estado === 'confirmado'" :key="p.id" :pago-id="p.id" /></div></div></div><p v-if="errorDescarga" role="alert" class="text-sm text-red-600 mt-2">{{ errorDescarga }}</p><p v-if="!finanzas.pagos?.length" class="text-gray-500 text-sm">Sin pagos registrados.</p>
                        </template>
                    </template>
                    <button @click="cerrar" :disabled="enviandoCotizacion || procesandoPago || guardandoFecha" class="w-full bg-pink-500 hover:bg-pink-600 text-white rounded-xl py-3 font-medium">Cerrar</button>
                </section>
            </div>
            <div v-if="confirmacionPago" class="fixed inset-0 z-[70] bg-black/50 flex items-center justify-center p-4" @click.self="cancelarConfirmacion" @keydown.esc.stop="cancelarConfirmacion">
                <section role="alertdialog" aria-modal="true" aria-labelledby="titulo-confirmacion" class="bg-white rounded-2xl p-6 w-full max-w-sm text-center space-y-4 shadow-xl">
                    <Wallet class="mx-auto text-pink-500" :size="40" />
                    <h2 id="titulo-confirmacion" class="text-xl font-bold">¿{{ confirmacionPago.confirmar ? 'Confirmar' : 'Rechazar' }} pago?</h2>
                    <p class="text-gray-500">Pago #{{ confirmacionPago.pago.id }}</p>
                    <p class="bg-pink-50 rounded-xl p-4 text-2xl font-bold text-pink-600">{{ moneda(confirmacionPago.pago.monto) }}</p>
                    <p class="text-sm text-gray-600">{{ confirmacionPago.confirmar ? 'Se actualizará el saldo del pedido.' : 'El pago no se aplicará al saldo.' }}</p>
                    <div v-if="!confirmacionPago.confirmar" class="campo-motivo">
                        <label for="motivo-rechazo">Motivo del rechazo (obligatorio)</label>
                        <textarea id="motivo-rechazo" v-model="confirmacionPago.motivo" maxlength="500"
                            rows="3" required placeholder="Ejemplo: El monto de la transferencia no se distingue. Enviá una foto más clara."></textarea>
                        <small>El cliente verá este mensaje en Mis pedidos. {{ confirmacionPago.motivo.length }}/500</small>
                    </div>
                    <div class="flex gap-3"><button type="button" autofocus @click.stop="cancelarConfirmacion" class="flex-1 border rounded-xl p-3">Cancelar</button><button type="button" :disabled="procesandoPago || (!confirmacionPago.confirmar && !confirmacionPago.motivo.trim())" @click.stop="aceptarConfirmacion" class="flex-1 bg-pink-600 text-white rounded-xl p-3">{{ confirmacionPago.confirmar ? 'Confirmar' : 'Rechazar' }}</button></div>
                </section>
            </div>
        </Teleport>
        <!-- MODAL DE CANCELACIÓN -->
<div
    v-if="modalCancelacion"
    class="fixed inset-0 z-[80] bg-black/50 flex items-center justify-center p-4"
    @click.self="cerrarModalCancelacion"
    @keydown.esc.stop="cerrarModalCancelacion"
>
    <section
        role="dialog"
        aria-modal="true"
        aria-labelledby="titulo-cancelacion"
        class="bg-white rounded-2xl p-6 w-full max-w-lg space-y-4 shadow-xl"
    >

        <header class="flex items-center justify-between">

            <h2
                id="titulo-cancelacion"
                class="text-xl font-bold text-pink-600 flex items-center gap-2"
            >
                <XCircle :size="25" />
                Cancelar pedido
            </h2>

            <button
                type="button"
                :disabled="procesandoCancelacion"
                @click="cerrarModalCancelacion"
                class="text-gray-500"
                aria-label="Cerrar"
            >
                <X :size="24" />
            </button>

        </header>

        <!-- INFORMACIÓN DEL PEDIDO -->
        <div class="bg-pink-50 rounded-xl p-4 text-sm space-y-2">

            <p>
                <strong>Pedido:</strong> #{{ detalle?.id }}
            </p>

            <p>
                <strong>Cliente:</strong>
                {{ detalle ? nombreCliente(detalle) : '' }}
            </p>

            <p>
                <strong>Total:</strong>
                {{ moneda(detalle?.total) }}
            </p>

        </div>

        <p class="text-sm text-gray-600">
            ¿Estás segura de que deseas cancelar este pedido?
            Esta acción no se puede deshacer.
        </p>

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
                    placeholder="Escribí el motivo de cancelación..."
                    class="w-full border border-pink-200 rounded-xl p-3 outline-none focus:ring-2 focus:ring-pink-300 resize-none text-sm"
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
                    class="flex-1 border rounded-xl p-3 text-gray-600 hover:bg-gray-50"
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
                    class="flex-1 bg-pink-600 hover:bg-pink-700 text-white rounded-xl p-3 font-semibold disabled:opacity-50"
                >
                    {{ procesandoCancelacion
                        ? 'Cancelando...'
                        : 'Confirmar cancelación' }}
                </button>

            </div>

        </form>

    </section>

        </div>
    </main>

    <Teleport to="body">
        <dialog ref="dialogoEstado" class="confirmar-yoly" aria-labelledby="titulo-estado"
            aria-describedby="texto-estado" @cancel.prevent="volverEstado" @click.self="volverEstado">
            <div class="contenido-estado">
                <div class="sello-estado"><Truck :size="26" aria-hidden="true"/></div>
                <p class="marca-estado">Tienda Yoly · Pedido #{{ cambioPendiente?.id }}</p>
                <h2 id="titulo-estado">{{ cambioPendiente?.destino === 'entregado' ? '¿Confirmás la entrega?' : '¿Actualizás el pedido?' }}</h2>
                <p id="texto-estado" v-if="cambioPendiente?.destino === 'entregado'">
                    Confirmá solo si <strong>{{ detalle ? nombreCliente(detalle) : 'el cliente' }}</strong>
                    ya recibió el pedido. Este cambio es definitivo.
                    <strong v-if="detalle?.tipo_pedido === 'normal' && Number(finanzas?.saldo_pendiente) > 0" class="block mt-3 rounded-xl bg-amber-50 p-3 text-amber-900">
                        Entrega con saldo pendiente de {{ moneda(finanzas.saldo_pendiente) }}.
                        La entrega no registra un pago. Podrás seguir confirmando abonos.
                    </strong>
                </p>
                <p id="texto-estado" v-else>
                    El pedido pasará a <strong>{{ nombreEstado(cambioPendiente?.destino) }}</strong>.
                    El cliente verá el nuevo estado al consultar su pedido.
                </p>
                <div class="acciones-estado">
                    <button type="button" autofocus @click="volverEstado">Volver</button>
                    <button type="button" :disabled="ocupadoEstado || !paso || !!paso.bloqueo" @click="confirmarEstado">
                        {{ cambioPendiente?.destino === 'entregado' ? 'Confirmar entrega' : 'Confirmar cambio' }}
                    </button>
                </div>
            </div>
        </dialog>
    </Teleport>
</template>
<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,wght@0,600;1,600&display=swap');

main, [role="dialog"], [role="alertdialog"] {
    background: #fff5fa;
    color: #432337;
    font-variant-numeric: tabular-nums;
}
main h1, main h2, [role="dialog"] h2, [role="alertdialog"] h2 {
    font-family: 'Bodoni Moda', Georgia, serif;
    font-weight: 600;
    color: #61203e;
    line-height: 1.22;
}
main h1 {font-size:clamp(34px,4vw,48px)}
main h2, [role="dialog"] h2, [role="alertdialog"] h2 {font-size:clamp(21px,2vw,27px)}
[role="dialog"] h2 span {font-style:italic;color:#af1256}
[role="dialog"] h3 {color:#6e234b}
.text-gray-500, .text-gray-400 {color:#705769}
main article, main section, [role="dialog"] > section {
    border-color:#f2cfe1;
    box-shadow:0 4px 14px #61203e09;
}
main article {background:#fce4ef}
main article:nth-child(3n+2) {background:#f1e8fc;border-color:#e0ccf6}
main article:nth-child(3n+3) {background:#ffebe6;border-color:#f3d4cb}
main article p:last-child {color:#601e41}
main article:nth-child(3n+2) p:last-child {color:#65368c}
main article:nth-child(3n+2) :deep(svg) {color:#7a409d}
main article:nth-child(3n+3) :deep(svg) {color:#af404a}
main section {background:#fffafd}
main label, select, [role="dialog"] input, textarea {background:white;border-color:#e4bcd2}
main thead {background:#f9d9e9;color:#661638}
main tbody tr {background:white;border-color:#f5dce9}
main tbody tr:nth-child(even) {background:#fbf5ff}
main tbody tr:hover {background:#ffe5f1}
main td:nth-child(6) {color:#97154d;font-weight:600}
[role="dialog"] > .grid.bg-pink-50 {background:#fbe1ee;color:#54213b}
[role="dialog"] > section {background:#fffdfd}
[role="dialog"] > section:first-of-type {background:#f2eaff;border-color:#dfcdf4}
[role="dialog"] > header {border-bottom:1px solid #edcada;padding-bottom:14px}
.text-pink-600 {color:#ae1155}
button.bg-pink-500, button.bg-pink-600 {background:#ba135b;color:white}
button.bg-pink-500:hover:enabled, button.bg-pink-600:hover:enabled {background:#911047}
button:disabled {cursor:not-allowed}
button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
    outline:2px solid #93215c;outline-offset:2px;
}

.confirmar-yoly {position:fixed;inset:0;margin:auto;padding:0;width:min(430px,92vw);max-height:90dvh;overflow:auto;background:#fff8fc;color:#56374a;border:1px solid #f7cfe2;border-radius:22px;box-shadow:0 20px 65px #43182c35}
.confirmar-yoly::backdrop {background:rgba(50,20,42,.48);backdrop-filter:blur(3px)}
.contenido-estado {padding:28px 24px 24px;text-align:center;font-size:15px;line-height:1.6}
.sello-estado {display:grid;place-items:center;margin:0 auto 14px;width:52px;height:52px;border-radius:50%;background:#f1e4ff;color:#872e85}
.marca-estado {font-size:12px;letter-spacing:.09em;text-transform:uppercase;color:#9d174d;font-weight:600}
.confirmar-yoly h2 {font:600 28px/1.2 'Bodoni Moda',Georgia,serif;color:#60213f;margin:9px 0 12px}
.acciones-estado {display:flex;flex-wrap:wrap;gap:10px;margin-top:22px}
.acciones-estado button {flex:1 0 auto;padding:11px 14px;font-size:14px;font-weight:600;border-radius:12px;color:#9d174d;border:1px solid #e5a3c1;background:white;cursor:pointer}
.acciones-estado button:last-child {color:white;background:#b71359;border-color:#b71359}
.acciones-estado button:hover {background:#fce7f3}
.acciones-estado button:last-child:hover {background:#911047}
.acciones-estado button:disabled {opacity:.55;cursor:not-allowed}
[aria-labelledby="titulo-confirmacion"] {max-height:90dvh;overflow-y:auto}
[aria-labelledby="titulo-confirmacion"] button:disabled {opacity:.5;cursor:not-allowed}
.campo-motivo {text-align:left;color:#64213f;font-size:14px}
.campo-motivo textarea {display:block;box-sizing:border-box;width:100%;margin:6px 0;padding:10px;border:1px solid #d9a2bf;border-radius:12px;resize:vertical}
.motivo-yoly {overflow-wrap:anywhere;white-space:pre-wrap;background:#fff1f2;color:#982040;padding:10px;border-radius:10px;margin-top:6px}

@media screen and (max-width:1023px){
.lista-yoly table,.lista-yoly tbody{display:block;width:100%;min-width:0;white-space:normal}
.lista-yoly thead{position:absolute;width:1px;height:1px;clip-path:inset(50%);overflow:hidden}
.lista-yoly tbody{padding:.65rem;background:#fcebf3;border-radius:1rem}
.lista-yoly tbody tr:nth-child(n){display:block;border-radius:1rem;border:1px solid #efd3e0;background:white;padding:.85rem}
.lista-yoly tr+tr{margin-top:.75rem}
.lista-yoly tbody td{display:grid;grid-template-columns:minmax(0,38%) minmax(0,1fr);gap:.5rem;text-align:right;align-items:center;overflow-wrap:anywhere;white-space:normal;padding:.55rem 0;border:0;font-size:.9rem}
.lista-yoly td::before{content:attr(data-label);color:#735261;font-size:.81rem;font-weight:500;text-align:left}
.lista-yoly tbody td:first-child{color:#661d40;font-weight:700;border-bottom:1px solid #f2dbe6;padding-top:.15rem}
.lista-yoly td>span{justify-self:end;max-width:100%;text-align:center}
.lista-yoly tbody td:last-child{border-top:1px solid #f2dbe6;padding-bottom:.1rem}
}

main a.inline-flex.text-pink-600{color:#941047;font-weight:600;text-decoration:none;min-height:44px}
main a.inline-flex.text-pink-600:hover{color:#c31964}
main a.inline-flex.text-pink-600:active{color:#641034}
main h1{font-size:clamp(1.9rem,4vw,2.9rem)}
main article.bg-white.rounded-2xl:nth-child(3n+1){background:#fbe2ed}
main article.bg-white.rounded-2xl:nth-child(3n+2){background:#def5eb}
main article.bg-white.rounded-2xl:nth-child(3n){background:#efe8fd}
.lista-yoly thead{background:#efe8fd;color:#542038}
@media screen and (max-width:1023px){
.lista-yoly tbody td:first-child{display:flex;justify-content:space-between;flex-wrap:wrap;gap:.4rem}
.lista-yoly tbody td:first-child::before,.lista-yoly tbody td:last-child::before{display:none}
.lista-yoly tbody td:last-child{display:block}
.lista-yoly td button{min-height:44px;justify-content:center;width:100%;background:#99134d;color:white;border-radius:.8rem;font-weight:600}
.lista-yoly td button:hover{background:#80103f}
main article.bg-white.rounded-2xl{min-width:0;overflow-wrap:anywhere;padding:.85rem}
}
</style>
