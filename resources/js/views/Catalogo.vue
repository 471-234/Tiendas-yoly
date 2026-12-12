<script setup>
import {ref as refNegocio,onMounted as montarNegocio} from 'vue'
import apiNegocio from '../Services/auth.js'
const negocio=refNegocio({nombre:'Tienda Yoly',eslogan:'Moda y mucho más',logo:'/imagenes/logo-yoly.png'})
montarNegocio(async()=>{
 try{negocio.value=(await apiNegocio.get('/negocio')).data}catch{ /* Conservar identidad original si no hay conexión */ }
})

import AvisosYoly from './AvisosYoly.vue'
import CarritoCompras from '../components/CarritoCompras.vue';
import PedidoPersonalizado from '../components/PedidoPersonalizado.vue';
import { watch, ref, computed, onMounted, nextTick, onBeforeUnmount } from 'vue';
import axios from 'axios';
import { obtenerRedesPublicas } from '../Services/redesSociales.js';
import { usuario, token, cerrarSesion, obtenerUsuario, limpiarSesion } from '../Services/auth.js';
import {
    Home, Grid, Tag, Search, ShoppingBag, Menu, X,
    UserRound, ChevronRight, LogIn, LogOut,
    UserRoundPlus, LayoutDashboard, PackageSearch,
    Instagram, Facebook, MessageCircle, Link2, Heart, Music2, Send, Pin, Truck
} from 'lucide-vue-next';

const carrito = ref([]);
const carritoAbierto = ref(false);
const personalizadoAbierto = ref(false);

const cantidadCarrito = computed(() =>
    carrito.value.reduce(
        (total, item) => total + item.unidades,
        0
    )
);

const agregarCarrito = (producto) => {
    if(sincronizando.value)return
    if(token.value && versionBolsa.value===null){cerrarModal();abrirBolsa();return}

    if (
        !producto || usuario.value?.role === 'admin' ||
        producto.estado !== 'disponible' ||
        !(Number(producto.cantidad) > 0)
    ) {
        return;
    }

    const existente = carrito.value.find(
        item => item.id === producto.id
    );

    if (existente) {

        if (existente.unidades < Number(producto.cantidad)) {
            existente.unidades++;
        }

    } else {

        carrito.value.push({
            ...producto,
            unidades: 1
        });
    }

        guardarBolsa();

        cerrarModal();
        carritoAbierto.value = true;
};

const cambiarCantidad = (id, cambio) => {

    const item = carrito.value.find(
        producto => producto.id === id
    );

    if (!item) return;

    const nuevaCantidad = item.unidades + cambio;

    if (
        nuevaCantidad >= 1 &&
        nuevaCantidad <= Number(item.cantidad)
    ) {
        item.unidades = nuevaCantidad;
        guardarBolsa();
    }
};

const eliminarCarrito = (id) => {
    carrito.value = carrito.value.filter(
        item => item.id !== id
    );
    guardarBolsa();
};

const completarCompra = () => {
    carrito.value = [];
    avisoBolsa.value = "";
    if(!token.value)guardarBolsa();
    cargarCatalogo();
};

const cuentaAbierta = ref(false);
const cerrandoSesion = ref(false);
const errorCuenta = ref('');

const salir = async () => {
    cerrandoSesion.value = true;
    errorCuenta.value = '';
    try {
        await cerrarSesion();
        cuentaAbierta.value = false;
    } catch (err) {
        errorCuenta.value = 'No se pudo cerrar sesión. Intenta nuevamente.';
    } finally {
        cerrandoSesion.value = false;
    }
};

const verificarSesion = async () => {
    if (!token.value) return;
    try {
        await obtenerUsuario();
    } catch (err) {
        if (err.response?.status === 401) limpiarSesion();
        else errorCuenta.value = 'No se pudo verificar la sesión.';
    }
};

const busqueda = ref('');
const categoriaActiva = ref('Todos');
const categorias = ref([]);
const productos = ref([]);
const cargando = ref(true);
const error = ref('');
const menuAbierto = ref(false);
function enfocarCatalogo(){
    menuAbierto.value=false
    cuentaAbierta.value=false
    const campo=document.getElementById('buscar-yoly')
    campo?.focus({preventScroll:true})
    nextTick(()=>campo?.scrollIntoView({block:'center'}))
}
const modalAbierto = ref(false);
const productoSeleccionado = ref(null);
const cargandoDetalle = ref(false);
const errorDetalle = ref('');
const imagenSeleccionada = ref(null);
let solicitudDetalle = 0;

function volverVitrina(){
 carritoAbierto.value=false
 menuAbierto.value=false
 nextTick(()=>document.getElementById('catalogo')?.scrollIntoView({block:'start'}))
}
const verProducto = async (producto) => {
    menuAbierto.value=false
    const solicitud = ++solicitudDetalle;
    modalAbierto.value = true;
    cargandoDetalle.value = true;
    errorDetalle.value = '';
    productoSeleccionado.value = null;
    imagenSeleccionada.value = null;
    try {
        const respuesta = await axios.get(`/api/productos/${producto.id}`);
        if (solicitud !== solicitudDetalle) return;
        productoSeleccionado.value = respuesta.data;
        imagenSeleccionada.value = obtenerImagen(productoSeleccionado.value);
    } catch (err) {
        if (solicitud !== solicitudDetalle) return;
        console.error(err);
        errorDetalle.value = 'No se pudo consultar el producto.';
    } finally {
        if (solicitud === solicitudDetalle) cargandoDetalle.value = false;
    }
};

const cerrarModal = () => {
    solicitudDetalle++;
    modalAbierto.value = false;
    productoSeleccionado.value = null;
    imagenSeleccionada.value = null;
};

const cargarCatalogo = async () => {
    cargando.value = true;
    error.value = '';

    try {
        const [respuestaProductos, respuestaCategorias] = await Promise.all([
            axios.get('/api/productos'),
            axios.get('/api/categorias')
        ]);

        productos.value = respuestaProductos.data;
        if (!catalogoListo && Array.isArray(productos.value)) {
            catalogoListo = true;
            recuperarBolsa();
        }
        categorias.value = respuestaCategorias.data.filter(
            categoria => categoria.estado === true
        );

    } catch (err) {
        console.error('Error al cargar el catálogo:', err);
        error.value = 'No se pudo cargar el catálogo. Intenta nuevamente.';
    } finally {
        cargando.value = false;
    }
};

const hayStock = p => p.estado === 'disponible' && Number(p.cantidad) > 0;

const avisoBolsa = ref('')
const claveBolsa = computed(() => {
    if (!token.value) return 'yoly:carrito:v1:invitado'
    const u = usuario.value
    return u?.role === 'cliente' && u.id ? 'yoly:carrito:v1:cliente:' + u.id : null
})
const versionBolsa=ref(null), sincronizando=ref(false), errorBolsa=ref('')
let ciclo=0
const esCliente=computed(()=>!!token.value && usuario.value?.role==='cliente')
function aplicarBolsa(d){
 versionBolsa.value=d.version
 carrito.value=d.items
 avisoBolsa.value=d.ajustado?'Revisá las cantidades. Las existencias cambiaron.':''
}
async function sincronizar(items=null){
 if(!esCliente.value||sincronizando.value)return
 const turno=++ciclo, clave=claveBolsa.value
 sincronizando.value=true
 errorBolsa.value=''
 try{
  let d
  if(items!==null && versionBolsa.value!==null){
   d=(await apiNegocio.put('/carrito',{version:versionBolsa.value,items:items.map(({id,unidades})=>({id,unidades}))})).data
  }else{
   d=(await apiNegocio.get('/carrito')).data
   if(turno!==ciclo)return
   if(d.version===0 && clave){
    let anterior
    try{anterior=JSON.parse(localStorage.getItem(clave)||'[]')}catch{}
    if(Array.isArray(anterior)&&anterior.length&&anterior.every(x=>Number.isSafeInteger(x?.id)&&x.id>0&&Number.isSafeInteger(x.unidades)&&x.unidades>0)){
     d=(await apiNegocio.put('/carrito',{version:0,items:anterior})).data
     try{localStorage.removeItem(clave)}catch{}
    }
   }
  }
  if(turno===ciclo)aplicarBolsa(d)
 }catch(e){
  if(turno!==ciclo)return
  versionBolsa.value=null
  errorBolsa.value='No se pudo sincronizar. Actualizá el carrito antes de continuar.'
  if(e.response?.status===409){
   try{
    const r=await apiNegocio.get('/carrito')
    if(turno===ciclo){
     aplicarBolsa(r.data)
     errorBolsa.value=''
     avisoBolsa.value='El carrito cambió en otro dispositivo. Revisalo y repetí el último cambio si hace falta.'
    }
   }catch{}
  }
 }finally{if(turno===ciclo)sincronizando.value=false}
}
function abrirBolsa(){
 menuAbierto.value=false
 carritoAbierto.value=true
 if(esCliente.value)sincronizar()
}
async function comprarBolsa(){
 if(!esCliente.value||versionBolsa.value===null||sincronizando.value)throw new Error()
 const turno=++ciclo
 sincronizando.value=true
 try{
  const r=await apiNegocio.post('/carrito/confirmar',{version:versionBolsa.value,items:carrito.value.map(p=>({id:p.id,unidades:p.unidades,centavos:Math.round(Number(p.precio)*100)}))})
  if(turno!==ciclo)throw new Error()
  versionBolsa.value++
  return r.data
 }catch(e){
  if(turno===ciclo){
   versionBolsa.value=null
   errorBolsa.value=e.response?.status===409?'El carrito cambió. Actualizalo para revisar los datos.':'Revisá Mis pedidos antes de volver a intentarlo y actualizá el carrito.'
  }
  throw e
 }finally{if(turno===ciclo)sincronizando.value=false}
}
function guardarBolsa() {
    if(token.value){sincronizar(carrito.value);return}
    const clave = claveBolsa.value
    if (!clave) return
    try {
        const lineas = carrito.value.map(({id, unidades}) => ({id, unidades}))
        if (lineas.length) localStorage.setItem(clave, JSON.stringify(lineas))
        else localStorage.removeItem(clave)
    } catch {
        avisoBolsa.value = 'El navegador no pudo guardar los cambios del carrito.'
    }
}
function recuperarBolsa() {
    if(token.value){sincronizar();return}
    const clave = claveBolsa.value
    if (!clave || !Array.isArray(productos.value)) return
    try {
        const datos = JSON.parse(localStorage.getItem(clave) || '[]')
        if (!Array.isArray(datos)) throw new Error()
        const actuales = new Map(productos.value.map(p => [String(p.id),p]))
        const recuperados = []
        let ajuste = false
        for (const item of datos) {
            const id = String(item?.id)
            const p = actuales.get(id)
            if (!p || !hayStock(p) || (p.categoria && p.categoria.estado !== true) ||
                !Number.isSafeInteger(item.unidades) || item.unidades < 1) {
                ajuste = true
                continue
            }
            actuales.delete(id)
            const unidades = Math.min(item.unidades, Number(p.cantidad))
            if (unidades !== item.unidades) ajuste = true
            recuperados.push({...p, unidades})
        }
        carrito.value = recuperados
        if (ajuste) {
            avisoBolsa.value = 'Ajustamos el carrito según las existencias actuales. Revisá las cantidades antes de confirmar.'
            guardarBolsa()
        }
    } catch {
        avisoBolsa.value = 'No se pudo recuperar el carrito guardado en este navegador.'
    }
}
let catalogoListo = false
watch(claveBolsa, () => {
    ciclo++
    versionBolsa.value=null
    sincronizando.value=false
    errorBolsa.value=''
    carritoAbierto.value = false
    carrito.value = []
    avisoBolsa.value = ''
    if (catalogoListo) recuperarBolsa()
}, {flush:'sync'})

const productosFiltrados = computed(() => {
    return productos.value.filter(producto => {
        const categoriaValida =
            !producto.categoria || producto.categoria.estado === true;

        const disponible = ['disponible', 'agotado'].includes(producto.estado);

        const coincideCategoria =
            categoriaActiva.value === 'Todos' ||
            producto.categoria?.id === categoriaActiva.value;

        const texto = busqueda.value.toLowerCase();

        const coincideBusqueda =
            producto.nombre.toLowerCase().includes(texto) ||
            (producto.descripcion || '').toLowerCase().includes(texto);

        return disponible &&
            categoriaValida &&
            coincideCategoria &&
            coincideBusqueda;
    });
});

const obtenerImagen = (producto) => {
    const imagenes = producto.imagenes || [];

    const principal = imagenes.find(
        imagen => imagen.es_principal === true || imagen.es_principal === 1
    );

    const imagen = principal || imagenes[0];

    return imagen?.ruta_imagen
        ? `/storage/${imagen.ruta_imagen}`
        : null;
};

const redesAbiertas = ref(false);
const dialogoRedes = ref(null);
let botonRedes = null;

async function abrirRedes(evento) {
    menuAbierto.value=false; botonRedes = evento.currentTarget;
    cuentaAbierta.value = false;
    redesAbiertas.value = true;
    await nextTick();
    dialogoRedes.value?.showModal();
    cargarRedes();
}

function cerrarRedes() {
    dialogoRedes.value?.close();
}

function alCerrarRedes() {
    redesAbiertas.value = false;
    botonRedes?.focus();
}

onBeforeUnmount(() => dialogoRedes.value?.close());

function estiloRed(nombre) {
    switch (nombre.trim().toLowerCase()) {
        case 'whatsapp': return 'bg-green-100 text-green-600';
        case 'instagram': return 'bg-pink-100 text-pink-600';
        case 'facebook': return 'bg-blue-100 text-blue-600';
        case 'tiktok': return 'bg-gray-100 text-gray-900';
        case 'telegram': return 'bg-sky-100 text-sky-600';
        case 'pinterest': return 'bg-red-100 text-red-600';
        default: return 'bg-purple-100 text-purple-600';
    }
}
const redesSociales = ref([]);
const cargandoRedes = ref(true);
const errorRedes = ref('');

function enlaceSeguro(enlace) {
    try {
        return new URL(enlace).protocol === 'https:';
    } catch {
        return false;
    }
}

function iconoRed(nombre) {
    switch (nombre.trim().toLowerCase()) {
        case 'whatsapp': return MessageCircle;
        case 'instagram': return Instagram;
        case 'facebook': return Facebook;
        case 'tiktok': return Music2;
        case 'telegram': return Send;
        case 'pinterest': return Pin;
        default: return Link2;
    }
}

async function cargarRedes() {
    cargandoRedes.value = true;
    errorRedes.value = '';
    try {
        const datos = await obtenerRedesPublicas();
        redesSociales.value = datos.filter(red => enlaceSeguro(red.enlace));
    } catch (err) {
        errorRedes.value = 'No se pudieron cargar las redes sociales.';
    } finally {
        cargandoRedes.value = false;
    }
}

onMounted(() => {
    verificarSesion().finally(cargarCatalogo);
});
</script>

<template>
    <div class="min-h-screen bg-[#FFFAFD]">

        <div v-if="avisoBolsa" role="status" class="flex items-center justify-center gap-3 bg-purple-100 p-3 text-sm text-purple-900">
            {{ avisoBolsa }} <button type="button" aria-label="Cerrar aviso del carrito" @click="avisoBolsa=''"><X :size="18"/></button>
        </div>
        <!-- Aviso de cobertura de entregas -->
        <div class="aviso-yoly">
            <div class="max-w-7xl mx-auto flex items-center justify-center gap-2 text-sm font-medium">
                <Truck :size="20" class="shrink-0" aria-hidden="true" />
                <p>Realizamos entregas únicamente en La Ceiba, Atlántida.</p>
            </div>
        </div>

        <header class="cabecera-yoly bg-white shadow-sm sticky top-0 z-30">
            <div class="fila-yoly max-w-7xl mx-auto px-4 sm:px-6 py-4">

                <div class="flex items-center justify-between gap-3">
                    <h1 class="marca-yoly">
                        <a href="#" :aria-label="negocio.nombre+', ir al inicio'">
                            <img :src="negocio.logo"
                                 :alt="negocio.nombre" style="object-fit:contain;max-height:80px">
                        </a>
                    </h1>

                    <div class="acciones-cel flex items-center gap-2">
                        <AvisosYoly v-if="token && usuario?.id && usuario.role === 'cliente'" :key="usuario.id" :cuenta="usuario"/>
                        <a href="#buscar-yoly" @click.prevent="enfocarCatalogo" class="atajo lupa-yoly" aria-label="Buscar productos"><Search :size="20"/></a>
                        <button v-if="usuario?.role !== 'admin'" type="button" class="atajo"
                            @click="abrirBolsa()" :aria-label="'Carrito, ' + cantidadCarrito + ' productos'">
                            <ShoppingBag :size="20"/><b v-if="cantidadCarrito">{{ cantidadCarrito }}</b>
                        </button>
                        <div v-if="cuentaAbierta" class="fixed inset-0 z-40"
                            @click="cuentaAbierta = false" aria-hidden="true"></div>
                        <div class="relative z-50" @keydown.esc="cuentaAbierta = false">
                            <button type="button" @click="menuAbierto=false; cuentaAbierta = !cuentaAbierta"
                                :aria-expanded="cuentaAbierta" aria-label="Mi cuenta"
                                class="flex items-center gap-2 p-2 text-pink-600 hover:bg-pink-50 rounded-xl">
                                <UserRound :size="22" />
                                <span v-if="usuario && token" class="hidden sm:inline text-sm font-medium">{{ usuario.name }}</span>
                            </button>
                            <div v-if="cuentaAbierta" class="panel-cuenta absolute right-0 mt-2 w-64 max-w-[85vw] bg-white rounded-2xl shadow-xl border border-pink-100 p-3">
                                <template v-if="usuario && token">
                                    <div class="px-3 py-2 border-b border-pink-100 mb-2">
                                        <p class="font-semibold text-gray-800 break-words">Hola, {{ usuario.name }}</p>
                                        <p class="text-xs text-gray-500">{{ usuario.role === 'admin' ? 'Administradora' : 'Cliente' }}</p>
                                    </div>
                                    <RouterLink v-if="usuario.role === 'admin'" to="/inicio" @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <LayoutDashboard :size="18" class="text-pink-500" /> Panel administrativo
                                    </RouterLink>

                                    <RouterLink v-if="usuario.role === 'admin'"
                                        to="/perfil-admin"
                                        @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <UserRound :size="18" class="text-pink-500" /> Mi perfil
                                    </RouterLink>
                                    <RouterLink v-if="usuario.role === 'cliente'"
                                        to="/mi-perfil"
                                        @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <UserRound :size="18" class="text-pink-500" /> Mi perfil
                                    </RouterLink>

                                    <!-- HISTORIAL DE PEDIDOS DEL CLIENTE -->
                                    <RouterLink v-if="usuario.role === 'cliente'"
                                        to="/mis-pedidos"
                                        @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <ShoppingBag :size="18" class="text-pink-500" /> Mis pedidos
                                    </RouterLink>   


                                    <button type="button" @click="salir" :disabled="cerrandoSesion"
                                        class="w-full flex items-center gap-3 p-3 text-sm text-red-600 hover:bg-red-50 rounded-xl disabled:opacity-50">
                                        <LogOut :size="18" /> {{ cerrandoSesion ? 'Cerrando sesión...' : 'Cerrar sesión' }}
                                    </button>
                                </template>
                                <template v-else>
                                    <p class="font-semibold text-gray-800 px-3 py-2">Mi cuenta</p>
                                    <RouterLink to="/login" @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <LogIn :size="18" class="text-pink-500" /> Iniciar sesión
                                    </RouterLink>
                                    <RouterLink to="/registro" @click="cuentaAbierta = false"
                                        class="flex items-center gap-3 p-3 text-sm text-gray-700 hover:bg-pink-50 rounded-xl">
                                        <UserRoundPlus :size="18" class="text-pink-500" /> Crear cuenta
                                    </RouterLink>
                                    <button type="button" @click="cuentaAbierta = false" class="w-full text-left p-3 text-sm text-gray-500 hover:bg-pink-50 rounded-xl">Continuar como invitado</button>
                                </template>
                                <p v-if="errorCuenta" role="alert" class="text-xs text-red-600 p-2">{{ errorCuenta }}</p>
                            </div>
                        </div>

                        <button
                            @click="cuentaAbierta=false; menuAbierto = !menuAbierto"
                            class="md:hidden p-2 text-pink-600 bg-pink-50 rounded-xl"
                            :aria-expanded="menuAbierto" :aria-label="menuAbierto?'Cerrar menú':'Abrir menú'"
                        >
                            <Menu v-if="!menuAbierto" :size="23" />
                            <X v-else :size="23" />
                        </button>
                    </div>
                </div>

                <nav class="hidden md:flex items-center gap-8 mt-5 text-sm text-gray-600">
                    <a href="#" class="text-pink-600 font-semibold">Inicio</a>
                    <a href="#catalogo" class="hover:text-pink-600">Catálogo</a>
                    <a href="#categorias" class="hover:text-pink-600">Categorías</a>
                    <button type="button" @click="abrirRedes"
                        aria-haspopup="dialog" :aria-expanded="redesAbiertas"
                        class="inline-flex items-center gap-2 rounded-full border border-pink-200 bg-white px-4 py-1.5 font-medium text-gray-700 hover:bg-pink-50 hover:text-pink-600 transition">
                        <Heart :size="18" /> Redes sociales
                    </button>

                    <RouterLink
                        to="/seguimiento"
                        class="flex items-center gap-2 hover:text-pink-600"
                    >
                        <PackageSearch :size="18" />
                        Seguimiento de pedido
                    </RouterLink>
                </nav>

                <nav v-if="menuAbierto" aria-label="Navegación móvil" class="menu-cel md:hidden" @keydown.esc="menuAbierto=false">
                    <button type="button" class="buscar-cel" @click="enfocarCatalogo"><Search :size="18"/>Buscar productos</button>
                    <a href="#" @click="menuAbierto = false" class="block text-pink-600 font-semibold"><Home :size="18"/>Inicio</a>
                    <a href="#catalogo" @click="menuAbierto = false" class="block text-gray-600"><Grid :size="18"/>Catálogo</a>
                    <a href="#categorias" @click="menuAbierto = false" class="block text-gray-600"><Tag :size="18"/>Categorías</a>
                    <button type="button" @click="abrirRedes"
                        aria-haspopup="dialog" :aria-expanded="redesAbiertas"
                        class="inline-flex items-center gap-2 rounded-full border border-pink-200 bg-white px-4 py-1.5 font-medium text-gray-700 hover:bg-pink-50 hover:text-pink-600 transition">
                        <Heart :size="18" /> Redes sociales
                    </button>

                    <RouterLink
                        to="/seguimiento"
                        @click="menuAbierto = false"
                        class="flex items-center gap-2 text-gray-600 hover:text-pink-600"
                    >
                        <PackageSearch :size="20" />
                        Seguimiento de pedido
                    </RouterLink>
                </nav>
            </div>
        </header>

        <section class="portada-yoly">

            <div class="max-w-7xl mx-auto">
                <div class="texto-yoly max-w-2xl">
                    <span class="subtitulo-portada">
                        BIENVENIDA A {{negocio.nombre.toUpperCase()}}
                    </span>

                    <h2 class="titulo-portada">
                        Encuentra <em>lo que buscas</em><br>en un solo lugar
                    </h2>

                    <p class="text-gray-600 mt-4 leading-relaxed">
                        Explora nuestra selección de ropa, zapatos,
                        carteras, perfumes y productos de cuidado personal.
                    </p>

                    <div class="botones-yoly">
                    <a href="#catalogo"
                        class="inline-flex items-center gap-2 mt-7 bg-pink-500 hover:bg-pink-600 text-white px-6 py-3 rounded-xl font-semibold transition">
                        Ver catálogo
                        <ChevronRight :size="19" />
                    </a>
                    <button
                        v-if="usuario?.role !== 'admin'"
                        @click="personalizadoAbierto = true"
                        class="inline-flex items-center justify-center gap-2 mt-3 sm:ml-3 border-2 border-pink-500 text-pink-600 hover:bg-pink-50 px-6 py-3 rounded-xl font-semibold transition"
        >
                        <ShoppingBag :size="19" />
                        Pedido personalizado
                    </button>
                    </div>
                </div>


            </div>
        </section>

        <section id="categorias" class="max-w-7xl mx-auto px-4 sm:px-6 pt-10">
            <h2 class="text-xl font-bold text-gray-800 mb-5">
                Explora por categoría
            </h2>

            <div class="flex gap-3 overflow-x-auto pb-3">
                <button
                    @click="categoriaActiva = 'Todos'"
                    class="whitespace-nowrap px-5 py-3 rounded-xl text-sm font-medium"
                    :class="categoriaActiva === 'Todos'
                        ? 'bg-pink-500 text-white'
                        : 'bg-white text-gray-600 border border-pink-100'"
                >
                    Todos
                </button>

                <button
                    v-for="categoria in categorias"
                    :key="categoria.id"
                    @click="categoriaActiva = categoria.id"
                    class="whitespace-nowrap px-5 py-3 rounded-xl text-sm font-medium"
                    :class="categoriaActiva === categoria.id
                        ? 'bg-pink-500 text-white'
                        : 'bg-white text-gray-600 border border-pink-100'"
                >
                    {{ categoria.nombre }}
                </button>
            </div>
        </section>

        <section id="catalogo" class="max-w-7xl mx-auto px-4 sm:px-6 py-10">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">
                        Nuestro catálogo
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">
                        Descubre nuestros productos
                    </p>
                </div>

                <div class="flex items-center border border-pink-100 bg-white rounded-xl px-3">
                    <Search class="text-pink-400" :size="20" />
                    <input
                        id="buscar-yoly" aria-label="Buscar productos" v-model="busqueda"
                        type="search"
                        placeholder="Buscar producto..."
                        class="w-full sm:w-64 p-3 outline-none text-sm"
                    />
                </div>
            </div>

            <div v-if="cargando" class="text-center py-16 text-gray-500">
                Cargando productos...
            </div>

            <div v-else-if="error" class="text-center py-12">
                <p class="text-red-500">{{ error }}</p>
                <button @click="cargarCatalogo"
                    class="mt-4 bg-pink-500 text-white px-5 py-2 rounded-xl">
                    Intentar nuevamente
                </button>
            </div>

            <template v-else>
                <div class="vitrina grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">

                    <article
                        v-for="producto in productosFiltrados"
                        :key="producto.id"
                        class="bg-white rounded-2xl overflow-hidden shadow-sm border border-pink-50"
                    >
                        <div class="aspect-square bg-gradient-to-br from-pink-50 to-purple-50 flex items-center justify-center overflow-hidden">

                            <img
                                v-if="obtenerImagen(producto)"
                                :src="obtenerImagen(producto)"
                                :alt="producto.nombre"
                                class="w-full h-full object-cover"
                            />

                            <ShoppingBag
                                v-else
                                :size="42"
                                class="text-pink-300"
                            />
                        </div>

                        <div class="p-3 sm:p-4">
                            <span class="text-xs text-purple-500">
                                {{ producto.categoria?.nombre || 'Sin categoría' }}
                            </span>

                            <h3 class="font-semibold text-gray-800 mt-1 text-sm sm:text-base">
                                {{ producto.nombre }}
                            </h3>

                            <p class="text-xs text-gray-400 mt-1">
                                {{ producto.condicion === 'nuevo' ? 'Nuevo' : 'Segunda mano' }}
                            </p>

                            <p class="precio-cel text-pink-600 font-bold mt-3">
                                L {{ Number(producto.precio).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}) }}
                            </p>

                            <p class="text-xs mt-1 font-medium" :class="hayStock(producto) ? 'text-green-700' : 'text-rose-700'">
                                {{ hayStock(producto) ? 'Disponible' : 'Agotado' }}
                            </p>

                            <button
                                @click="verProducto(producto)"
                                class="w-full mt-3 bg-pink-50 hover:bg-pink-100 text-pink-700 py-2 rounded-lg text-xs sm:text-sm font-semibold"
                            >
                                Ver producto
                            </button>
                        </div>
                    </article>

                </div>

                <div v-if="productosFiltrados.length === 0"
                    class="text-center py-12 text-gray-500">
                    No hay productos disponibles que coincidan con tu búsqueda.
                </div>
            </template>
        </section>

        <footer class="bg-white border-t border-pink-100 mt-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 text-center">
                <h3 class="font-bold text-gray-800">{{negocio.nombre}}</h3>

                <p class="text-sm text-gray-500 mt-2">
                    {{negocio.eslogan}}
                </p>
                <p class="whitespace-pre-line mt-2">{{negocio.direccion}}</p>
                <p class="whitespace-pre-line">{{negocio.horario}}</p>
                <p class="flex flex-wrap justify-center gap-4 text-pink-800 mt-3">
                  <a v-if="negocio.telefono" :href="'tel:'+negocio.telefono">{{negocio.telefono}}</a>
                  <a v-if="negocio.whatsapp" :href="'https://wa.me/'+negocio.whatsapp" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                  <a v-if="negocio.correo" :href="'mailto:'+negocio.correo" style="overflow-wrap:anywhere">{{negocio.correo}}</a>
                </p>

                <p class="text-xs text-gray-400 mt-5">
                    © {{new Date().getFullYear()}} {{negocio.nombre}}. Todos los derechos reservados.
                </p>
            </div>
        </footer>

        <!-- Ventana de redes sociales -->
        <Teleport to="body">
            <dialog v-if="redesAbiertas" ref="dialogoRedes"
                @close="alCerrarRedes" @click.self="cerrarRedes"
                aria-labelledby="titulo-redes"
                class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-xl max-h-[90vh] overflow-y-auto rounded-3xl bg-white p-0 shadow-2xl backdrop:bg-black/40">
                <div class="relative bg-pink-100/70 px-6 pt-9 pb-6 text-center">
                    <button type="button" @click="cerrarRedes" autofocus aria-label="Cerrar redes sociales"
                        class="absolute top-3 right-3 rounded-full p-2 text-pink-800 hover:bg-pink-200">
                        <X :size="20" />
                    </button>
                    <Heart :size="36" class="mx-auto mb-4 text-pink-600" />
                    <h2 id="titulo-redes" class="text-2xl sm:text-3xl font-bold text-pink-900">¡Sigamos conectados!</h2>
                    <p class="mt-2 text-sm sm:text-base text-pink-800">Tu tienda favorita, siempre cerca de ti.</p>
                </div>
                <div class="p-4 sm:p-6">
                    <p v-if="cargandoRedes" role="status" class="py-8 text-center text-gray-500">Cargando redes sociales...</p>
                    <div v-else-if="errorRedes" role="alert" class="py-6 text-center text-gray-600">
                        <p>{{ errorRedes }}</p>
                        <button type="button" @click="cargarRedes" class="mt-3 text-pink-600 underline">Intentar nuevamente</button>
                    </div>
                    <p v-else-if="!redesSociales.length" class="py-8 text-center text-gray-500">No hay redes sociales disponibles por el momento.</p>
                    <div v-else class="flex flex-wrap justify-center gap-x-5 gap-y-6 py-2">
                        <a v-for="red in redesSociales" :key="red.id"
                            :href="red.enlace" target="_blank" rel="noopener noreferrer"
                            :aria-label="`Visitar ${red.nombre} (nueva pestaña)`"
                            class="group flex w-20 flex-col items-center gap-3 text-center rounded-xl focus-visible:outline-2 focus-visible:outline-pink-500">
                            <span :class="estiloRed(red.nombre)"
                                class="flex h-16 w-16 sm:h-[72px] sm:w-[72px] items-center justify-center rounded-full transition-transform duration-200 group-hover:scale-110">
                                <component :is="iconoRed(red.nombre)" :size="34" aria-hidden="true" />
                            </span>
                            <span class="text-sm text-gray-600 break-words max-w-full group-hover:text-pink-700">{{ red.nombre }}</span>
                        </a>
                    </div>
                    <p class="mt-6 border-t border-gray-100 pt-6 text-center text-xs text-gray-400">{{negocio.nombre}} · {{negocio.eslogan}} ♡</p>
                </div>
            </dialog>
        </Teleport>

        <Teleport to="body">
            <div v-if="modalAbierto" @click.self="cerrarModal"
                class="fondo-ficha fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div role="dialog" aria-modal="true" aria-label="Detalles del producto"
                    class="detalle-cel bg-white rounded-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto shadow-xl">
                    <div class="flex items-center justify-between p-5 border-b border-pink-100">
                        <h2 class="text-xl font-bold text-gray-800">Detalles del producto</h2>
                        <button @click="cerrarModal" aria-label="Cerrar detalles"
                            class="p-2 rounded-full hover:bg-pink-50 text-gray-500">
                            <X :size="24" />
                        </button>
                    </div>
                    <div v-if="cargandoDetalle" class="text-center py-16 text-gray-500">
                        Cargando producto...
                    </div>
                    <div v-else-if="errorDetalle" class="text-center py-12 text-red-500">
                        {{ errorDetalle }}
                    </div>
                    <div v-else-if="productoSeleccionado" class="grid grid-cols-1 md:grid-cols-2 gap-6 p-6">
                        <div>
                            <div class="aspect-square rounded-xl bg-pink-50 flex items-center justify-center overflow-hidden">
                                <img v-if="imagenSeleccionada" :src="imagenSeleccionada"
                                    :alt="productoSeleccionado.nombre" class="w-full h-full object-contain" />
                                <div v-else class="text-center text-pink-300">
                                    <ShoppingBag :size="65" class="mx-auto" />
                                    <p class="text-sm mt-3">Sin fotografías</p>
                                </div>
                            </div>
                            <div class="flex gap-2 mt-4 overflow-x-auto">
                                <button v-for="(imagen,indice) in productoSeleccionado.imagenes || []" :aria-label="'Ver foto '+(indice+1)" :aria-pressed="imagenSeleccionada === '/storage/'+imagen.ruta_imagen" :key="imagen.id"
                                    @click="imagenSeleccionada = `/storage/${imagen.ruta_imagen}`"
                                    class="w-16 h-16 shrink-0 rounded-lg overflow-hidden border border-pink-200 hover:border-pink-500">
                                    <img :src="`/storage/${imagen.ruta_imagen}`" :alt="productoSeleccionado.nombre"
                                        class="w-full h-full object-cover" />
                                </button>
                            </div>
                        </div>
                        <div>
                            <span class="text-sm text-purple-500 font-medium">
                                {{ productoSeleccionado.categoria?.nombre || 'Sin categoría' }}
                            </span>
                            <h2 class="text-3xl font-bold text-gray-800 mt-2">{{ productoSeleccionado.nombre }}</h2>
                            <p class="text-3xl font-bold text-pink-600 mt-4">L {{ Number(productoSeleccionado.precio).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}) }}</p>
                            <div class="mt-6">
                                <h3 class="font-semibold text-gray-800">Descripción</h3>
                                <p class="text-gray-600 mt-2 leading-relaxed">{{ productoSeleccionado.descripcion || 'Sin descripción disponible.' }}</p>
                            </div>
                            <div class="mt-6 space-y-3 text-sm">
                                <div class="flex justify-between border-b pb-3">
                                    <span class="text-gray-500">Condición</span>
                                    <span class="font-medium">{{ productoSeleccionado.condicion === 'nuevo' ? 'Nuevo' : 'Segunda mano' }}</span>
                                </div>
                                <div class="flex justify-between border-b pb-3">
                                    <span class="text-gray-500">Existencias</span>
                                    <span class="font-medium">{{ productoSeleccionado.cantidad }} unidades</span>
                                </div>
                                <div class="flex justify-between border-b pb-3">
                                    <span class="text-gray-500">Disponibilidad</span>
                                    <span class="font-semibold" :class="productoSeleccionado.estado === 'disponible' && Number(productoSeleccionado.cantidad) > 0 ? 'text-green-600' : 'text-red-500'">
                                        {{ productoSeleccionado.estado === 'disponible' && Number(productoSeleccionado.cantidad) > 0 ? 'Disponible' : 'No disponible' }}
                                    </span>
                                </div>
                            </div>

<!-- AVISO DE ENTREGAS -->
<div class="mt-6 flex items-start gap-2 rounded-xl border border-pink-100 bg-pink-50 p-3 text-sm text-pink-800">
    <Truck :size="20" class="shrink-0" aria-hidden="true" />
    <p>Realizamos entregas únicamente en La Ceiba, Atlántida.</p>
</div>

<!-- AGREGAR AL CARRITO -->
<button
    v-if="usuario?.role !== 'admin'"
    type="button"
    @click="agregarCarrito(productoSeleccionado)"
    :disabled="sincronizando || productoSeleccionado.estado !== 'disponible' || !(Number(productoSeleccionado.cantidad) > 0)"
    class="w-full mt-6 bg-pink-500 hover:bg-pink-600 text-white py-3 rounded-xl font-semibold disabled:opacity-50">
                        {{ hayStock(productoSeleccionado) ? 'Agregar al carrito' : 'Agotado' }}
                    </button>

                    <!-- CONTINUAR EXPLORANDO -->
                    <button
                        @click="cerrarModal"
                        class="w-full mt-3 border border-pink-500 text-pink-600 py-3 rounded-xl font-semibold transition"
                    >
                        Continuar explorando
                    </button>
                    </div>
                    </div>
                </div>
            </div>
        </Teleport>

        <CarritoCompras
            v-if="carritoAbierto && usuario?.role !== 'admin'"
            :items="carrito" :comprar="comprarBolsa" :ocupado="sincronizando" :fallo="errorBolsa" :aviso="avisoBolsa" @actualizar="sincronizar()"
            @catalogo="volverVitrina" @cerrar="carritoAbierto = false"
            @eliminar="eliminarCarrito"
            @cantidad="cambiarCantidad"
            @completado="completarCompra"
        />
        
        <PedidoPersonalizado
            v-if="personalizadoAbierto"
            @cerrar="personalizadoAbierto = false"
        />
    </div>
</template>


<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,wght@0,400;1,400&display=swap');


.aviso-yoly { padding: 7px 12px; color:#92134c; background:#fce7f3; text-align:center }
.aviso-yoly > div { font-size:13px }
.cabecera-yoly h1 { font: bold 24px Georgia,serif; color:#532139 }
.cabecera-yoly h1 + p { color:#806575 }
.cabecera-yoly nav a:hover { color:#be185d }
.cabecera-yoly nav button { border:none; padding:0 }
.cabecera-yoly button[aria-label="Mi cuenta"] span { max-width:120px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis }
@media(min-width:1100px) {
    .fila-yoly { display:grid; grid-template-columns:auto 1fr auto; align-items:center; gap:24px }
    .fila-yoly > div:first-child { display:contents }
    .fila-yoly > div:first-child > div:last-child { grid-column:3; grid-row:1 }
    .fila-yoly > nav:first-of-type { grid-column:2; grid-row:1; justify-content:center; margin:0; gap:clamp(16px,2vw,32px) }
}
.portada-yoly {
    display:grid; align-items:center;
    background:#f9dce1 url('/imagenes/yoly-moda.webp') 36% top / cover no-repeat;
    padding:clamp(32px,3vw,56px) 5%;
    min-height:min(33.33vw,580px);
}
.portada-yoly > div { width:100%; max-width:1280px }
.texto-yoly { width:50%; max-width:620px }
.subtitulo-portada { display:block; margin-bottom:14px; color:#9d174d; font:500 12px Arial,sans-serif; letter-spacing:2px }
.titulo-portada { font:400 clamp(32px,3.65vw,54px)/1.12 'Bodoni Moda',Georgia,serif; letter-spacing:-.035em; color:#292124 }
.titulo-portada em { font-style:italic; color:#ab1554 }
.texto-yoly p { max-width:510px; color:#594552 }
.botones-yoly { margin-top:22px; display:flex; flex-wrap:wrap; gap:12px }
.botones-yoly > * { margin:0; justify-content:center; font-size:15px; padding:12px 19px; border-radius:7px }
.botones-yoly a { background:#c41361; color:white }
.botones-yoly a:hover { background:#9d174d }
.botones-yoly button { background:#fff7fa; border-color:#c41361; color:#a21050 }
.botones-yoly button:hover { background:#fce7f3 }
#catalogo,#categorias { scroll-margin-top:135px }
@media(max-width:1099px) {
    .fila-yoly { padding-block:10px }
    .fila-yoly > nav:first-of-type { margin-top:10px; justify-content:center; gap:22px }
    .botones-yoly > * { font-size:14px; padding:10px 13px }
}
@media(max-width:850px) {
    .portada-yoly { background-position:35% center; padding-inline:4% }
    .texto-yoly { width:55% }
}
@media(max-width:700px) {
    .aviso-yoly > div { font-size:11px; line-height:1.4 }
    .cabecera-yoly h1 { font-size:20px }
    .portada-yoly { display:block; background:#f9dce1; padding:28px 0 0 }
    .portada-yoly::after { content:''; display:block; height:clamp(155px,49vw,235px); background:url('/imagenes/yoly-moda.webp') 92% top / auto 100% no-repeat }
    .texto-yoly { width:100%; padding:0 5% 14px }
    .titulo-portada { font-size:clamp(30px,8vw,42px) }
    .subtitulo-portada { font-size:11px }
    .texto-yoly p { font-size:14px }
    .botones-yoly { gap:8px; margin-top:16px }
    .botones-yoly > * { flex:auto; font-size:13px; padding:11px 8px; gap:4px }
}
.atajo { position:relative; display:grid; place-items:center; color:#be185d; width:36px; height:40px; cursor:pointer }
.atajo b { position:absolute; top:0; right:0; background:#be185d; color:white; border-radius:20px; font-size:11px; padding:1px 5px }
#buscar-yoly { scroll-margin-top:170px }
@media(max-width:1150px) {
    .cabecera-yoly button[aria-label="Mi cuenta"] span { max-width:65px }
}
@media(max-width:520px) {
    .fila-yoly { padding-inline:10px }
    .fila-yoly > div:first-child > div:last-child { gap:0 }
    .cabecera-yoly h1 { font-size:17px }
    .cabecera-yoly h1 + p { font-size:10px }
    .cabecera-yoly .menu-cuenta, .cabecera-yoly div.z-50 > div.absolute { right:-32px }
    .atajo { width:32px }
}
@media(max-width:360px) {
    .fila-yoly > div:first-child > div:first-child > div:first-child { display:none }
}
/* Colores del catálogo */
.min-h-screen { background-color: #fdf2f8; }

#categorias {
    background-color: #fce7f3;
    box-shadow: 0 0 0 100vmax #fce7f3;
    clip-path: inset(0 -100vmax);
}

#categorias h2, #catalogo h2, footer h3 { color: #831843; }

#categorias button.bg-white {
    background-color: #fffafd;
    border-color: #f9a8d4;
    color: #672044;
}

#categorias button.bg-pink-500, #categorias button:hover {
    background-color: #be185d;
    color: white;
}

#catalogo article {
    background-color: white;
    border-color: #f5c5db;
    box-shadow: 0 4px 16px #83184314;
}

#catalogo article:hover {
    border-color: #ed91bb;
    box-shadow: 0 8px 24px #83184324;
}

#catalogo article h3, #catalogo input { color: #502039; }
#catalogo .text-gray-400, #catalogo .text-gray-500, footer p { color: #735466; }
#catalogo article .text-purple-500 { color: #814498; }
#catalogo article .text-pink-600 { color: #b41056; }
#catalogo article button { background-color: #fce7f3; color: #9d174d; }
#catalogo article button:hover { background-color: #be185d; color: white; }
#catalogo .border-pink-100 { border-color: #edb7d1; }
#catalogo input::placeholder { color: #805d70; }

footer {
    background-color: #fce7f3;
    border-color: #f9a8d4;
}
.cabecera-yoly .marca-yoly {
    width: clamp(125px, 38vw, 190px);
    min-width: 0;
    margin: 0;
}

.marca-yoly a, .marca-yoly img {
    display: block;
    width: 100%;
    height: auto;
}

@media(max-width:767px){
 .fila-yoly{padding:9px clamp(8px,3vw,18px)}
 .fila-yoly>div:first-child{gap:6px}
 .fila-yoly>div:first-child>.acciones-cel{gap:0;flex:none}
 .acciones-cel .atajo,.acciones-cel>button,.acciones-cel button[aria-label="Mi cuenta"],.acciones-cel :deep(.campana){width:44px;height:44px;padding:0;display:grid;place-items:center}
 .acciones-cel :deep(.campana b){right:0;top:0}
 .acciones-cel button[aria-label="Mi cuenta"] span{display:none}
 .cabecera-yoly .marca-yoly{width:min(36vw,172px);flex-shrink:1}
 .cabecera-yoly div.z-50>div.absolute{max-height:68dvh;overflow:auto;right:-38px;max-width:calc(100vw - 36px)}
 .menu-cel{margin-top:9px;border-top:1px solid #efc9da;padding:6px;max-height:65dvh;overflow:auto}
 .cabecera-yoly .menu-cel>*{display:flex;align-items:center;min-height:46px;gap:8px;padding:8px 12px;width:100%;border-radius:12px;text-align:left;color:#63223e}
 .cabecera-yoly .menu-cel>*:hover,.cabecera-yoly .menu-cel>*:focus-visible{background:#fbe4ef}
 .cabecera-yoly .menu-cel .buscar-cel{display:none}
 #categorias,#catalogo,#buscar-yoly{scroll-margin-top:92px}
 #categorias,#catalogo{padding-top:26px;padding-inline:clamp(12px,3.5vw,20px)}
 #categorias h2{margin-bottom:13px}
 #categorias>div{gap:9px;scrollbar-width:thin;padding-bottom:8px}
 #categorias button,.botones-yoly>*{min-height:44px}
 #buscar-yoly{font-size:16px;min-width:0}
 #catalogo .vitrina{gap:12px}
 #catalogo article{display:flex;flex-direction:column;min-width:0;overflow-wrap:anywhere}
 #catalogo article>div:first-child{flex:none;width:100%}
 #catalogo article>div:last-child{flex:1;display:flex;flex-direction:column;padding:12px}
 #catalogo article h3{font-size:15px;line-height:1.3}
 #catalogo article .precio-cel{margin-top:auto;padding-top:10px;font-size:17px}
 #catalogo article button{min-height:44px;font-size:14px}
 footer{overflow-wrap:anywhere}
}
@media(max-width:374px){
 .acciones-cel .lupa-yoly{display:none}
 .cabecera-yoly .menu-cel .buscar-cel{display:flex}
 .botones-yoly>*{flex-basis:100%}
 #catalogo .vitrina{gap:8px}
 #catalogo article>div:last-child{padding:9px}
}
@media(max-width:309px){#catalogo .vitrina{grid-template-columns:1fr}}

@media(max-width:767px){
 .cabecera-yoly:has(.menu-cel){background:#fff6fa}
 .cabecera-yoly .menu-cel{background:#fceaf2;border-radius:17px;border:1px solid #f0d3e1;padding:6px}
 .cabecera-yoly .menu-cel>*{background:transparent;gap:13px;font-weight:600;color:#62243f}
 .menu-cel svg{color:#9b124b;flex:none}
 .fondo-ficha{padding:10px;z-index:110}
 .detalle-cel{background:#fff7fb;max-height:94dvh;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:#cb8ba8 transparent;overflow-wrap:anywhere}
 .detalle-cel>div:first-child{position:sticky;top:0;z-index:2;background:#fceaf2;padding:8px 12px 8px 16px}
 .detalle-cel>div:first-child h2{font:bold 20px Georgia;color:#60213c}
 .detalle-cel>div:first-child button{width:44px;height:44px;display:grid;place-items:center;color:#961049}
 .detalle-cel>.grid{padding:14px 16px calc(20px + env(safe-area-inset-bottom));gap:16px;grid-template-columns:minmax(0,1fr)}
 .detalle-cel .aspect-square{width:100%;height:min(36dvh,340px);aspect-ratio:auto;background:#f9e9f2}
 .detalle-cel button[aria-pressed]{width:58px;height:58px}
 .detalle-cel button[aria-pressed=true]{border:2px solid #99134e}
 .detalle-cel .mt-6{margin-top:16px}
 .detalle-cel .border-b{border-color:#edd3e0}
 .detalle-cel .text-3xl{font-size:24px;line-height:1.2;color:#651e41}
 .detalle-cel button.w-full{min-height:46px;border-color:#cc8eac;color:#951046}
 .detalle-cel button.bg-pink-500{color:white;background:#99134d}
 .detalle-cel button.w-full:disabled{opacity:1;background:#eedfe7;color:#694559}
}
.cabecera-yoly .panel-cuenta{background:#fff6fa;border:1px solid #edcfdf;box-shadow:0 12px 32px #5e173526;overflow-wrap:anywhere}
.panel-cuenta>.border-b{border:0;background:#f1e8fa;border-radius:12px;padding:12px 14px}
.panel-cuenta p.font-semibold,.panel-cuenta a{color:#572139}
.panel-cuenta .text-gray-500{color:#76536b}
.panel-cuenta a svg,.panel-cuenta button.text-red-600{color:#97134b}
.panel-cuenta a:hover,.panel-cuenta button:hover,.panel-cuenta a:focus-visible{background:#fbe2ef}
@media(min-width:768px){
 .detalle-cel{background:#fff7fb;color:#512139;border:1px solid #efd1de;scrollbar-width:thin;scrollbar-color:#ce8fac transparent;overscroll-behavior:contain;overflow-wrap:anywhere}
 .detalle-cel>div:first-child{position:sticky;top:0;z-index:2;background:#fbe8f1;padding:14px 22px;border-color:#eccedc}
 .detalle-cel>div:first-child button{color:#921448}
 .detalle-cel h2{font:bold 29px/1.2 Georgia,serif;color:#571d38}
 .detalle-cel>div:first-child h2{font-size:24px}
 .detalle-cel .aspect-square{background:#f4eaf7}
 .detalle-cel button[aria-pressed=true]{border:2px solid #99144e}
 .detalle-cel .border-b{border-color:#e9ccdc}
 .detalle-cel .text-gray-500,.detalle-cel .text-gray-600{color:#6c4b60}
 .detalle-cel .text-pink-600,#catalogo article .precio-cel{color:#971348;font-variant-numeric:tabular-nums}
 .detalle-cel .text-green-600{color:#096448}
 .detalle-cel .text-red-500{color:#9f2144}
 .detalle-cel button.w-full{border-color:#e6bed2;background:#fbe6f0;color:#8c1245}
 .detalle-cel button.bg-pink-500{color:#fff;background:#99144e}
 .detalle-cel button.bg-pink-500:enabled:hover{background:#7d103f}
 .detalle-cel button.w-full:disabled{opacity:1;background:#eddfeb;color:#684058}
}
</style>
