<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { Users, UserCheck, UserRound, Search, Eye, Pencil, Trash2, X, ArrowLeft, LoaderCircle } from 'lucide-vue-next';
import { listarClientes, obtenerCliente, actualizarCliente, eliminarCliente } from '../Services/clientes.js';

const clientes = ref([]);
const busqueda = ref('');
const filtro = ref('todos');
const cargando = ref(false);
const ocupado = ref(false);
const error = ref('');
const mensaje = ref('');
const errorModal = ref('');
const modal = ref('');
const seleccionado = ref(null);
const formulario = ref({});
const registrados = computed(() => clientes.value.filter(c => c.user_id != null).length);
const filtrados = computed(() => clientes.value.filter(c => {
    const texto = `${c.nombre} ${c.apellido} ${c.email || ''} ${c.telefono || ''}`.toLowerCase();
    return texto.includes(busqueda.value.trim().toLowerCase()) &&
        (filtro.value === 'todos' || (filtro.value === 'registrados' ? c.user_id != null : c.user_id == null));
}));
const errorApi = (e, defecto) => Object.values(e.response?.data?.errors || {}).flat().join(' ') || e.response?.data?.mensaje || e.response?.data?.message || defecto;
const cargar = async () => {
    cargando.value = true;
    error.value = '';
    try { clientes.value = await listarClientes(); }
    catch (e) { error.value = errorApi(e, 'No se pudieron cargar los clientes.'); }
    finally { cargando.value = false; }
};
const abrir = async (tipo, cliente) => {
    if (tipo === 'editar' && cliente.user_id != null) return;
    seleccionado.value = cliente;
    errorModal.value = '';
    mensaje.value = '';
    modal.value = tipo;
    if (tipo === 'editar') {
        formulario.value = { nombre: cliente.nombre, apellido: cliente.apellido, telefono: cliente.telefono, email: cliente.email || '', direccion: cliente.direccion || '' };
    }
    if (tipo === 'ver') {
        ocupado.value = true;
        try { seleccionado.value = await obtenerCliente(cliente.id); }
        catch (e) { errorModal.value = errorApi(e, 'No se pudo consultar el cliente.'); }
        finally { ocupado.value = false; }
    }
};
const cerrar = () => { if (!ocupado.value) modal.value = ''; };
const guardar = async () => {
    if (ocupado.value) return;
    if (!seleccionado.value || seleccionado.value.user_id != null) {
        errorModal.value = 'El cliente registrado debe actualizar su propio perfil.';
        return;
    }
    errorModal.value = '';
    const datos = { ...formulario.value };
    for (const campo of Object.keys(datos)) datos[campo] = datos[campo].trim();
    if (!datos.nombre || !datos.apellido || !datos.telefono) { errorModal.value = 'Completa el nombre, apellido y teléfono.'; return; }
    datos.email = datos.email || null;
    datos.direccion = datos.direccion || null;
    ocupado.value = true;
    try {
        const respuesta = await actualizarCliente(seleccionado.value.id, datos);
        mensaje.value = respuesta.mensaje;
        modal.value = '';
        await cargar();
    } catch (e) { errorModal.value = errorApi(e, 'No se pudo actualizar el cliente.'); }
    finally { ocupado.value = false; }
};
const borrar = async () => {
    if (ocupado.value) return;
    ocupado.value = true;
    errorModal.value = '';
    try {
        const respuesta = await eliminarCliente(seleccionado.value.id);
        mensaje.value = respuesta.mensaje;
        modal.value = '';
        await cargar();
    } catch (e) { errorModal.value = errorApi(e, 'No se pudo eliminar el cliente.'); }
    finally { ocupado.value = false; }
};
const moneda = valor => Number(valor).toLocaleString('es-HN', { style: 'currency', currency: 'HNL' });
onMounted(cargar);
</script>

<template>
    <div class="min-h-screen bg-[#FFF8FC] p-4 sm:p-6 lg:p-10">
        <RouterLink to="/inicio" class="inline-flex items-center gap-2 text-pink-600 mb-6"><ArrowLeft :size="18" /> Volver al panel</RouterLink>
        <h1 class="text-3xl font-bold text-gray-800">Clientes</h1>
        <p class="text-gray-500 mt-1 mb-6">Administra los clientes de Tienda Yoly.</p>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-2xl border border-pink-100 p-5"><Users class="text-pink-600 mb-2"/><p class="text-gray-500">Total de clientes</p><p class="text-3xl font-bold">{{ clientes.length }}</p></div>
            <div class="bg-white rounded-2xl border border-green-100 p-5"><UserCheck class="text-green-600 mb-2"/><p class="text-gray-500">Con cuenta</p><p class="text-3xl font-bold text-green-600">{{ registrados }}</p></div>
            <div class="bg-white rounded-2xl border border-purple-100 p-5"><UserRound class="text-purple-600 mb-2"/><p class="text-gray-500">Sin cuenta vinculada</p><p class="text-3xl font-bold text-purple-600">{{ clientes.length - registrados }}</p></div>
        </div>
        <p v-if="mensaje" class="bg-green-50 text-green-700 p-4 rounded-xl mb-4">{{ mensaje }}</p>
        <div class="bg-white border border-pink-100 rounded-2xl p-4 mb-6 grid sm:grid-cols-2 gap-4">
            <div class="relative"><Search :size="20" class="absolute left-3 top-3 text-gray-400"/><input v-model="busqueda" placeholder="Buscar nombre, correo o teléfono..." class="w-full border border-gray-200 rounded-xl pl-10 pr-3 py-3"/></div>
            <select v-model="filtro" class="border border-gray-200 rounded-xl p-3"><option value="todos">Todos los clientes</option><option value="registrados">Con cuenta</option><option value="sin_cuenta">Sin cuenta vinculada</option></select>
        </div>
        <div v-if="cargando" class="flex justify-center gap-2 py-12 text-pink-600"><LoaderCircle class="animate-spin"/> Cargando clientes...</div>
        <div v-else-if="error" class="bg-red-50 text-red-600 rounded-xl p-4">{{ error }} <button @click="cargar" class="underline">Reintentar</button></div>
        <div v-else class="bg-white rounded-2xl border border-pink-100 overflow-x-auto shadow-sm">
            <table class="w-full text-left whitespace-nowrap">
                <thead class="bg-pink-50 text-gray-600 text-sm"><tr><th class="p-4">Cliente</th><th class="p-4">Teléfono</th><th class="p-4">Correo</th><th class="p-4">Tipo</th><th class="p-4">Acciones</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="c in filtrados" :key="c.id" class="hover:bg-pink-50/40">
                        <td class="p-4 font-medium">{{ c.nombre }} {{ c.apellido }}</td><td class="p-4">{{ c.telefono }}</td><td class="p-4">{{ c.email || 'Sin correo' }}</td>
                        <td class="p-4"><span :class="c.user_id != null ? 'bg-green-100 text-green-700' : 'bg-purple-100 text-purple-700'" class="rounded-full px-3 py-1 text-xs">{{ c.user_id != null ? 'Con cuenta' : 'Sin cuenta' }}</span></td>
                        <td class="p-4"><div class="flex gap-2"><button @click="abrir('ver', c)" title="Consultar cliente" aria-label="Consultar cliente" class="p-2 bg-pink-50 text-pink-600 rounded-lg"><Eye :size="18"/></button><button v-if="c.user_id == null" @click="abrir('editar', c)" title="Editar cliente" aria-label="Editar cliente" class="p-2 bg-purple-50 text-purple-600 rounded-lg"><Pencil :size="18"/></button><button @click="abrir('eliminar', c)" title="Eliminar cliente" aria-label="Eliminar cliente" class="p-2 bg-red-50 text-red-600 rounded-lg"><Trash2 :size="18"/></button></div></td>
                    </tr>
                    <tr v-if="!filtrados.length"><td colspan="5" class="p-10 text-center text-gray-500">No se encontraron clientes.</td></tr>
                </tbody>
            </table>
            <p class="p-4 text-sm text-gray-500">Mostrando {{ filtrados.length }} de {{ clientes.length }} clientes.</p>
        </div>
        <Teleport to="body">
            <div v-if="modal" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
                <section role="dialog" aria-modal="true" aria-labelledby="titulo-cliente" class="bg-white rounded-2xl p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-xl">
                    <div class="flex justify-between items-center mb-5"><h2 id="titulo-cliente" class="text-xl font-bold text-gray-800">{{ modal === 'ver' ? 'Información del cliente' : modal === 'editar' ? 'Editar cliente' : 'Eliminar cliente' }}</h2><button @click="cerrar" :disabled="ocupado" aria-label="Cerrar"><X/></button></div>
                    <p v-if="errorModal" class="bg-red-50 text-red-600 rounded-xl p-3 mb-4">{{ errorModal }}</p>
                    <template v-if="modal === 'ver'">
                        <p v-if="ocupado" class="text-pink-600">Cargando información...</p>
                        <div v-else-if="!errorModal" class="space-y-3">
                            <p><strong>Nombre:</strong> {{ seleccionado.nombre }} {{ seleccionado.apellido }}</p><p><strong>Teléfono:</strong> {{ seleccionado.telefono }}</p><p><strong>Correo de contacto:</strong> {{ seleccionado.email || 'No registrado' }}</p><p><strong>Dirección:</strong> {{ seleccionado.direccion || 'No registrada' }}</p><p><strong>Tipo:</strong> {{ seleccionado.user_id != null ? 'Con cuenta' : 'Sin cuenta vinculada' }}</p>
                            <h3 class="font-bold border-t border-pink-100 pt-4">Pedidos del cliente</h3>
                            <p v-if="!seleccionado.pedidos?.length" class="text-gray-500">No tiene pedidos registrados.</p>
                            <div v-for="pedido in seleccionado.pedidos || []" :key="pedido.id" class="border border-pink-100 rounded-xl p-3"><p class="font-medium">Pedido #{{ pedido.id }}</p><p class="text-sm text-gray-600">Estado: {{ pedido.estado }} · Total: {{ moneda(pedido.total) }}</p><p class="text-sm text-gray-500">Seguimiento: {{ pedido.codigo_seguimiento || 'Sin código' }}</p></div>
                        </div>
                    </template>
                    <form v-else-if="modal === 'editar'" @submit.prevent="guardar" class="space-y-4">
                        <label class="block">Nombre<input v-model="formulario.nombre" required maxlength="255" class="block w-full border border-gray-200 rounded-xl p-3 mt-1"/></label>
                        <label class="block">Apellido<input v-model="formulario.apellido" required maxlength="255" class="block w-full border border-gray-200 rounded-xl p-3 mt-1"/></label>
                        <label class="block">Teléfono<input v-model="formulario.telefono" type="tel" required maxlength="20" class="block w-full border border-gray-200 rounded-xl p-3 mt-1"/></label>
                        <label class="block">Correo de contacto<input v-model="formulario.email" type="email" maxlength="255" class="block w-full border border-gray-200 rounded-xl p-3 mt-1"/></label>
                        <p v-if="seleccionado.user_id != null" class="text-sm text-gray-500">El correo de contacto no modifica el correo de inicio de sesión.</p>
                        <label class="block">Dirección<textarea v-model="formulario.direccion" rows="3" class="block w-full border border-gray-200 rounded-xl p-3 mt-1"/></label>
                        <div class="flex justify-end gap-3"><button type="button" @click="cerrar" :disabled="ocupado" class="border rounded-xl px-4 py-2">Cancelar</button><button type="submit" :disabled="ocupado" class="bg-pink-600 text-white rounded-xl px-4 py-2 disabled:opacity-50">{{ ocupado ? 'Guardando...' : 'Guardar cambios' }}</button></div>
                    </form>
                    <template v-else>
                        <p>¿Deseas eliminar a <strong>{{ seleccionado.nombre }} {{ seleccionado.apellido }}</strong>?</p>
                        <p v-if="seleccionado.user_id != null" class="text-sm text-amber-700 mt-3">Por ahora no se permite eliminar desde esta pantalla un cliente con cuenta vinculada, hasta definir qué hacer con su cuenta de acceso.</p>
                        <p v-else class="text-sm text-gray-500 mt-3">No se podrá eliminar si tiene pedidos registrados.</p>
                        <div class="flex justify-end gap-3 mt-5"><button @click="cerrar" :disabled="ocupado" class="border rounded-xl px-4 py-2">Cancelar</button><button @click="borrar" :disabled="ocupado || seleccionado.user_id != null" class="bg-red-600 text-white rounded-xl px-4 py-2 disabled:opacity-50">{{ ocupado ? 'Eliminando...' : 'Eliminar' }}</button></div>
                    </template>
                </section>
            </div>
        </Teleport>
    </div>
</template>
