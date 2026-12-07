<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowLeft, Search, Eye, X, ShoppingBag, Clock, Package, CheckCircle2, LoaderCircle, Wallet, Truck, PackageOpen, PackageCheck, XCircle, RefreshCw, CalendarDays, Save } from 'lucide-vue-next';
import { listarPedidos, obtenerPedido, obtenerFinanzasPedido, obtenerResumenPedidos, actualizarFechaEntrega } from '../Services/pedidos.js';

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
const estados = {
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
const cantidadEstado = estado => datosResumen.value?.resumen?.[estado] ?? 0;
const resumen = computed(() => [
    { nombre: 'Total de pedidos', cantidad: datosResumen.value?.total_pedidos ?? 0, icono: ShoppingBag },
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
    const actual = ++solicitud;
    fechaEntrega.value = ''; errorFecha.value = ''; mensajeFecha.value = '';
    modal.value = true; detalle.value = null; finanzas.value = null;
    errorDetalle.value = ''; errorFinanzas.value = ''; cargandoDetalle.value = true;
    const [d, f] = await Promise.allSettled([obtenerPedido(p.id), obtenerFinanzasPedido(p.id)]);
    if (actual !== solicitud) return;
    if (d.status === 'fulfilled') {
        detalle.value = d.value;
        fechaEntrega.value = String(d.value.fecha_entrega_prevista || '').slice(0, 10);
    }
    else errorDetalle.value = mensajeError(d.reason, 'No se pudo consultar el pedido.');
    if (f.status === 'fulfilled') finanzas.value = f.value.pedido;
    else errorFinanzas.value = mensajeError(f.reason, 'No se pudieron consultar las finanzas.');
    cargandoDetalle.value = false;
}
async function guardarFechaEntrega() {
    if (!puedeEditarFecha.value || guardandoFecha.value) return;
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
function cerrar() { if (guardandoFecha.value) return; solicitud++; modal.value = false; }
onMounted(cargarPedidos);
</script>

<template>
    <main class="min-h-screen bg-[#FFF8FC] p-4 sm:p-6 lg:p-10">
        <div class="max-w-7xl mx-auto space-y-6">
            <RouterLink to="/inicio" class="inline-flex items-center gap-2 text-pink-600 text-sm"><ArrowLeft :size="18" /> Volver al panel</RouterLink>
            <div><h1 class="text-3xl font-bold text-gray-800">Pedidos</h1><p class="text-gray-500 mt-1">Consulta general de pedidos de Tienda Yoly.</p></div>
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
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm text-left whitespace-nowrap">
                        <thead class="bg-pink-50 text-gray-600"><tr><th v-for="h in ['Pedido','Cliente','Tipo','Fecha','Entrega','Total','Estado','Acción']" :key="h" class="p-3">{{ h }}</th></tr></thead>
                        <tbody><tr v-for="p in filtrados" :key="p.id" class="border-b border-pink-50"><td class="p-3"><p class="font-semibold">#{{ p.id }}</p><p class="text-xs text-gray-500">{{ p.codigo_seguimiento }}</p></td><td class="p-3">{{ nombreCliente(p) }}</td><td class="p-3">{{ tipo(p) }}</td><td class="p-3">{{ fecha(p.fecha_pedido) }}</td><td class="p-3">{{ fecha(p.fecha_entrega_prevista) }}</td><td class="p-3 font-medium">{{ moneda(p.total) }}</td><td class="p-3"><span :class="claseEstado(p.estado)" class="px-2 py-1 rounded-lg text-xs">{{ nombreEstado(p.estado) }}</span></td><td class="p-3"><button @click="verPedido(p)" class="text-pink-600 flex items-center gap-1" :aria-label="`Ver pedido ${p.id}`"><Eye :size="19" /> Ver</button></td></tr></tbody>
                    </table>
                    <p v-if="!filtrados.length" class="text-center text-gray-500 py-10">No hay pedidos que coincidan con la búsqueda.</p>
                    <p class="text-xs text-gray-500 mt-4">Mostrando {{ filtrados.length }} de {{ pedidos.length }} pedidos.</p>
                </div>
            </section>
        </div>
        <Teleport to="body">
            <div v-if="modal" @click.self="cerrar" @keydown.esc="cerrar" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <section role="dialog" aria-modal="true" aria-label="Detalles del pedido" class="bg-white rounded-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto p-5 sm:p-7 space-y-5">
                    <header class="flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">Detalles del pedido <span v-if="detalle">#{{ detalle.id }}</span></h2><button @click="cerrar" :disabled="guardandoFecha" aria-label="Cerrar" class="p-2 text-gray-500"><X :size="24"/></button></header>
                    <div v-if="cargandoDetalle" class="flex justify-center gap-2 py-10 text-gray-500"><LoaderCircle class="animate-spin"/> Cargando información...</div>
                    <p v-else-if="errorDetalle" class="text-red-600" role="alert">{{ errorDetalle }}</p>
                    <template v-else-if="detalle">
                        <div class="grid sm:grid-cols-2 gap-3 bg-pink-50 rounded-xl p-4 text-sm">
                            <p><strong>Cliente:</strong> {{ nombreCliente(detalle) }}</p><p><strong>Código:</strong> {{ detalle.codigo_seguimiento }}</p><p><strong>Tipo:</strong> {{ tipo(detalle) }}</p><p><strong>Estado:</strong> {{ nombreEstado(detalle.estado) }}</p><p><strong>Fecha del pedido:</strong> {{ fecha(detalle.fecha_pedido) }}</p><p><strong>Entrega prevista:</strong> {{ fecha(detalle.fecha_entrega_prevista) }}</p><p v-if="detalle.motivo_cancelacion" class="sm:col-span-2"><strong>Motivo de cancelación:</strong> {{ detalle.motivo_cancelacion }}</p>
                        </div>
                        <section class="border border-pink-100 rounded-xl p-4 space-y-3">
                            <h3 class="flex items-center gap-2 font-bold text-gray-800"><CalendarDays :size="20" class="text-pink-500" /> Programar entrega</h3>
                            <form v-if="puedeEditarFecha" @submit.prevent="guardarFechaEntrega" class="space-y-3">
                                <label for="fecha-entrega" class="block text-sm text-gray-600">Fecha prevista de entrega</label>
                                <div class="flex flex-col sm:flex-row gap-3">
                                    <input id="fecha-entrega" v-model="fechaEntrega" type="date" :min="hoy" required :disabled="guardandoFecha" @input="mensajeFecha = ''; errorFecha = ''" class="border border-pink-200 rounded-xl p-3 text-sm flex-1" />
                                    <button type="submit" :disabled="guardandoFecha || !fechaEntrega" class="flex items-center justify-center gap-2 bg-pink-500 hover:bg-pink-600 text-white rounded-xl px-4 py-3 text-sm disabled:opacity-50">
                                        <LoaderCircle v-if="guardandoFecha" :size="18" class="animate-spin" /><Save v-else :size="18" /> {{ guardandoFecha ? 'Guardando...' : 'Guardar fecha' }}
                                    </button>
                                </div>
                                <p class="text-xs text-gray-500">La fecha se reflejará en el seguimiento, la agenda y el calendario al consultarlos nuevamente.</p>
                                <p v-if="errorFecha" role="alert" class="text-sm text-red-600">{{ errorFecha }}</p>
                                <p v-if="mensajeFecha" role="status" class="text-sm text-green-700">{{ mensajeFecha }}</p>
                            </form>
                            <p v-else class="text-sm text-gray-500">No se puede modificar la fecha de un pedido entregado o cancelado.</p>
                        </section>
                        <h3 class="font-bold text-gray-800">Productos solicitados</h3>
                        <div v-for="d in detalle.detalles || []" :key="d.id" class="flex justify-between gap-3 border-b border-pink-100 pb-3 text-sm"><div><p class="font-medium">{{ d.nombre_producto || 'Producto' }}</p><p class="text-gray-500">{{ d.cantidad }} × {{ moneda(d.precio_unitario) }}</p></div><strong>{{ moneda(d.subtotal) }}</strong></div>
                        <p v-if="!detalle.detalles?.length" class="text-gray-500 text-sm">Sin productos registrados.</p>
                        <h3 class="font-bold text-gray-800">Información financiera</h3>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
                            <div class="bg-pink-50 p-3 rounded-xl">Total<p class="font-bold">{{ moneda(detalle.total) }}</p></div><div class="bg-pink-50 p-3 rounded-xl">Anticipo requerido<p class="font-bold">{{ moneda(detalle.anticipo_requerido) }}</p></div>
                            <template v-if="finanzas"><div class="bg-green-50 p-3 rounded-xl">Pagado confirmado<p class="font-bold">{{ moneda(finanzas.total_pagado) }}</p></div><div class="bg-amber-50 p-3 rounded-xl">Saldo pendiente<p class="font-bold">{{ moneda(finanzas.saldo_pendiente) }}</p></div></template>
                        </div>
                        <p v-if="errorFinanzas" class="text-red-600 text-sm" role="alert">{{ errorFinanzas }}</p>
                        <template v-if="finanzas">
                            <h3 class="font-bold">Cuotas</h3><div v-for="c in finanzas.cuotas || []" :key="c.id" class="border-b border-pink-100 pb-3 text-sm"><p class="font-medium">Cuota {{ c.numero_cuota }} — {{ moneda(c.monto) }}</p><p class="text-gray-500">Vence: {{ fecha(c.fecha_vencimiento) }} · {{ c.estado }}</p><p>Pagado: {{ moneda(c.total_pagado) }} · Saldo: {{ moneda(c.saldo_pendiente) }}</p></div><p v-if="!finanzas.cuotas?.length" class="text-gray-500 text-sm">Sin cuotas registradas.</p>
                            <h3 class="font-bold">Pagos registrados</h3><div v-for="p in finanzas.pagos || []" :key="p.id" class="flex justify-between gap-2 border-b border-pink-100 pb-3 text-sm"><div><p>{{ p.metodo_pago || p.metodo || 'Pago' }} · {{ fecha(p.fecha_pago) }}</p><p class="text-gray-500">{{ p.estado }}</p></div><strong>{{ moneda(p.monto) }}</strong></div><p v-if="!finanzas.pagos?.length" class="text-gray-500 text-sm">Sin pagos registrados.</p>
                        </template>
                    </template>
                    <button @click="cerrar" :disabled="guardandoFecha" class="w-full bg-pink-500 hover:bg-pink-600 text-white rounded-xl py-3 font-medium">Cerrar</button>
                </section>
            </div>
        </Teleport>
    </main>
</template>
