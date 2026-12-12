
<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';

import {
    ArrowLeft,
    Plus,
    Pencil,
    Trash2,
    Search,
    Instagram,
    Facebook,
    MessageCircle,
    Link2,
    X,
    Share2,
    LoaderCircle
} from 'lucide-vue-next';

import {
    listarRedesSociales,
    crearRedSocial,
    actualizarRedSocial,
    eliminarRedSocial
} from '../Services/redesSociales.js';

// Variables principales
const redes = ref([]);
const busqueda = ref('');
const cargando = ref(false);
const guardando = ref(false);
const eliminando = ref(null);
const modalAbierto = ref(false);
const editando = ref(null);

const mensaje = ref('');
const error = ref('');
const errorFormulario = ref('');

const formulario = ref({
    nombre: '',
    enlace: '',
    estado: true,
    orden: 1
});

// Contadores
const totalRedes = computed(() => redes.value.length);

const redesActivas = computed(() =>
    redes.value.filter(red => red.estado).length
);

const redesInactivas = computed(() =>
    redes.value.filter(red => !red.estado).length
);

// Buscar redes sociales
const redesFiltradas = computed(() => {
    const texto = busqueda.value.toLowerCase().trim();

    return redes.value.filter(red =>
        red.nombre.toLowerCase().includes(texto) ||
        red.enlace.toLowerCase().includes(texto)
    );
});

// Seleccionar icono según la red social
function obtenerIcono(nombre) {
    switch (nombre.toLowerCase().trim()) {
        case 'whatsapp':
            return MessageCircle;

        case 'instagram':
            return Instagram;

        case 'facebook':
            return Facebook;

        default:
            return Link2;
    }
}

// Seleccionar color del icono
function obtenerColor(nombre) {
    switch (nombre.toLowerCase().trim()) {
        case 'whatsapp':
            return 'text-green-600 bg-green-50';

        case 'instagram':
            return 'text-pink-600 bg-pink-50';

        case 'facebook':
            return 'text-blue-600 bg-blue-50';

        default:
            return 'text-purple-600 bg-purple-50';
    }
}

// Validar enlaces seguros
function enlaceSeguro(enlace) {
    try {
        return new URL(enlace).protocol === 'https:';
    } catch {
        return false;
    }
}

// Obtener mensajes de error de Laravel
function obtenerError(e, alternativo) {
    const errores = e.response?.data?.errors;

    if (errores) {
        return Object.values(errores).flat().join(' ');
    }

    return e.response?.data?.message || alternativo;
}

// Cargar redes sociales
async function cargarRedes() {
    cargando.value = true;
    error.value = '';

    try {
        redes.value = await listarRedesSociales();
    } catch (e) {
        error.value = obtenerError(
            e,
            'No se pudieron cargar las redes sociales.'
        );
    } finally {
        cargando.value = false;
    }
}

// Abrir formulario para registrar
function abrirNuevo() {
    editando.value = null;
    errorFormulario.value = '';

    const ultimoOrden = Math.max(
        0,
        ...redes.value.map(red => Number(red.orden))
    );

    formulario.value = {
        nombre: '',
        enlace: '',
        estado: true,
        orden: Math.min(ultimoOrden + 1, 9999)
    };

    modalAbierto.value = true;
}

// Abrir formulario para editar
function abrirEditar(red) {
    editando.value = red.id;
    errorFormulario.value = '';

    formulario.value = {
        nombre: red.nombre,
        enlace: red.enlace,
        estado: Boolean(red.estado),
        orden: Number(red.orden)
    };

    modalAbierto.value = true;
}

// Cerrar formulario
function cerrarModal() {
    if (guardando.value) return;

    modalAbierto.value = false;
    errorFormulario.value = '';
}

// Guardar o actualizar red social
async function guardar() {
    if (guardando.value) return;

    errorFormulario.value = '';
    mensaje.value = '';

    const datos = {
        nombre: formulario.value.nombre.trim(),
        enlace: formulario.value.enlace.trim(),
        estado: formulario.value.estado,
        orden: Number(formulario.value.orden)
    };

    if (!datos.nombre || !datos.enlace) {
        errorFormulario.value =
            'Completá los campos obligatorios.';
        return;
    }

    if (!enlaceSeguro(datos.enlace)) {
        errorFormulario.value =
            'Ingresá un enlace válido que comience con https://';
        return;
    }

    if (
        !Number.isInteger(datos.orden) ||
        datos.orden < 0 ||
        datos.orden > 9999
    ) {
        errorFormulario.value =
            'El orden debe ser un número entero entre 0 y 9999.';
        return;
    }

    guardando.value = true;

    try {
        let respuesta;

        if (editando.value !== null) {
            respuesta = await actualizarRedSocial(
                editando.value,
                datos
            );
        } else {
            respuesta = await crearRedSocial(datos);
        }

        mensaje.value =
            respuesta.message || 'Cambios guardados correctamente.';

        modalAbierto.value = false;

        await cargarRedes();

    } catch (e) {
        errorFormulario.value = obtenerError(
            e,
            'No se pudo guardar la red social.'
        );
    } finally {
        guardando.value = false;
    }
}

// Eliminar red social
async function eliminar(red) {
    if (eliminando.value !== null) return;

    const confirmar = window.confirm(
        `¿Deseás eliminar ${red.nombre}?`
    );

    if (!confirmar) return;

    eliminando.value = red.id;
    error.value = '';
    mensaje.value = '';

    try {
        const respuesta = await eliminarRedSocial(red.id);

        mensaje.value =
            respuesta.message || 'Red social eliminada correctamente.';

        await cargarRedes();

    } catch (e) {
        error.value = obtenerError(
            e,
            'No se pudo eliminar la red social.'
        );
    } finally {
        eliminando.value = null;
    }
}

onMounted(cargarRedes);
import negocioApi from '../Services/auth.js'
import {Store,Tag,Phone,Mail,MapPin,Clock,UserRound,CreditCard,Hash,Save,CheckCircle,PauseCircle,Settings, Landmark, PlusCircle} from 'lucide-vue-next'
const seccion=ref('Negocio'), ficha=ref(null), ocupada=ref(false), falloFicha=ref(''), exitoFicha=ref('')
const archivo=ref(null), previo=ref(''), restaurar=ref(false), leyendo=ref(false)
const simbolos={nombre:Store,eslogan:Tag,telefono:Phone,whatsapp:MessageCircle,correo:Mail,direccion:MapPin,horario:Clock}
const campos=[['nombre','Nombre de la tienda',60],['eslogan','Eslogan',120],['telefono','Teléfono',25],['whatsapp','WhatsApp con código de país',15],['correo','Correo de contacto',150],['direccion','Dirección',300],['horario','Horario de atención',300]]
async function cargarFicha(){
 falloFicha.value=''
 try{ficha.value=(await negocioApi.get('/admin/negocio')).data}
 catch{falloFicha.value='No se pudo cargar la configuración. Revisá la conexión y las rutas.'}
}
onMounted(cargarFicha)
function elegirLogo(e){
 const file=e.target.files[0]
 if(!file)return
 e.target.value=''
 exitoFicha.value='';falloFicha.value=''
 if(file.type!=='image/png'||file.size>1048576){falloFicha.value='Elegí un PNG de hasta 1 MB.';return}
 leyendo.value=true
 const r=new FileReader()
 r.onerror=()=>{leyendo.value=false;falloFicha.value='No se pudo leer el archivo.'}
 r.onload=()=>{
  const img=new Image()
  img.onerror=()=>{leyendo.value=false;falloFicha.value='La imagen no es válida.'}
  img.onload=()=>{
   leyendo.value=false
   if(img.width>1600||img.height>1600){falloFicha.value='El logo debe medir como máximo 1600 × 1600 px.';return}
   previo.value=r.result;restaurar.value=false
  }
  img.src=r.result
 }
 r.readAsDataURL(file)
}
async function guardarFicha(){
 if(ocupada.value||leyendo.value)return
 ocupada.value=true;falloFicha.value='';exitoFicha.value=''
 try{
  const {logo,...datos}=ficha.value
  const r=await negocioApi.put('/admin/negocio',{...datos,restaurar:restaurar.value,imagen:previo.value.split(',')[1]||null})
  ficha.value=r.data;previo.value='';restaurar.value=false
  exitoFicha.value='Cambios guardados. Actualizá la tienda para verlos.'
 }catch(e){falloFicha.value=Object.values(e.response?.data?.errors||{}).flat()[0]||e.response?.data?.message||'No se pudo guardar.'}
 finally{ocupada.value=false}
}
</script>

<template>
    <div class="min-h-screen bg-pink-50 p-4 md:p-8">

        <div class="max-w-6xl mx-auto marco">

            <!-- Volver al panel -->
            <RouterLink
                to="/inicio"
                class="inline-flex items-center gap-2
                       text-pink-600 hover:text-pink-800 mb-6"
            >
                <ArrowLeft :size="20" />
                Volver al panel
            </RouterLink>

<div class="ajustes">
<h1>Configuración</h1>
<nav><button v-for="(t,i) in ['Negocio','Cuentas bancarias','Redes sociales']" :key="t" :aria-pressed="seccion===t" @click="seccion=t"><component :is="[Settings,Landmark,Share2][i]" :size="18"/>{{t}}</button></nav>
<div v-show="seccion!=='Redes sociales'">
<form v-if="ficha" @submit.prevent="guardarFicha" @input="exitoFicha=''" @invalid.capture="seccion=$event.target.closest('[data-banco]')?'Cuentas bancarias':'Negocio'">
<fieldset :disabled="ocupada||leyendo">
<div v-show="seccion==='Negocio'">
<section class="identidad">
<img :src="previo||(restaurar?'/imagenes/logo-yoly.png':ficha.logo)" alt="Vista previa del logo">
<div><h2>Logo de la tienda</h2><p>PNG de hasta 1 MB · Máximo 1600 × 1600 px.</p>
<div class="acciones"><input hidden ref="archivo" type="file" accept="image/png" @change="elegirLogo"><button type="button" @click="archivo.click()">Elegir imagen</button><button type="button" @click="previo='';restaurar=true;exitoFicha=''">Usar logo original</button></div></div>
</section>
<section><h2>Información pública</h2><div class="campos">
<label v-for="[k,t,m] in campos" :key="k" :class="{ancho:k==='correo'}"><span><component :is="simbolos[k]" :size="17"/>{{t}}</span>
<textarea v-if="m===300" v-model="ficha[k]" :maxlength="m" rows="2"></textarea>
<input v-else v-model.trim="ficha[k]" :type="k==='correo'?'email':'text'" :maxlength="m" :required="k==='nombre'" :pattern="k==='whatsapp'?'[1-9][0-9]{7,14}':undefined" :placeholder="k==='whatsapp'?'504 seguido de los 8 dígitos':undefined">
</label></div></section></div>
<section v-show="seccion==='Cuentas bancarias'" data-banco>
<h2>Cuentas para transferencias</h2>
<p>Los clientes verán estas cuentas al registrar una transferencia.</p>
<div v-for="(c,i) in ficha.cuentas" :key="i" class="banco">
<h3>Cuenta {{i+1}}</h3>
<div class="campos"><label><span><Landmark :size="17"/>Banco</span><input v-model.trim="c.banco" required maxlength="80"></label>
<label><span><UserRound :size="17"/>Titular</span><input v-model.trim="c.titular" required maxlength="120"></label>
<label><span><CreditCard :size="17"/>Tipo</span><select v-model="c.tipo"><option>Ahorro</option><option>Cheques</option><option>Corriente</option></select></label>
<label><span><Hash :size="17"/>Número de cuenta</span><input v-model="c.numero" required maxlength="34" inputmode="numeric"></label></div>
<button type="button" @click="ficha.cuentas.splice(i,1);exitoFicha=''" class="quitar"><Trash2 :size="16"/>Quitar cuenta</button></div>
<button type="button" :disabled="ficha.cuentas.length>=10" @click="ficha.cuentas.push({banco:'',titular:'',tipo:'Ahorro',numero:''});exitoFicha=''"><PlusCircle :size="18"/>Agregar cuenta</button>
</section>
<button class="guardar"><Save :size="18"/>{{ocupada?'Guardando…':'Guardar cambios'}}</button>
</fieldset></form>
<p v-else-if="!falloFicha">Cargando configuración…</p>
<p v-if="falloFicha" role="alert">{{falloFicha}} <button v-if="!ficha" @click="cargarFicha">Reintentar</button></p>
<p v-if="exitoFicha" role="status">{{exitoFicha}}</p>
</div></div>
<div class="social" v-show="seccion==='Redes sociales'">

            <div class="flex flex-col sm:flex-row
                        sm:items-center justify-between gap-4 mb-6">

                <div>
                    <h2 class="text-3xl font-bold text-gray-800
                               flex items-center gap-3">
                        <Share2 class="text-pink-600" />
                        Redes sociales
                    </h2>

                    <p class="text-gray-500 mt-2">
                        Administrá los medios de contacto de tu tienda.
                    </p>
                </div>

                <button
                    @click="abrirNuevo"
                    class="flex items-center justify-center gap-2
                           bg-pink-600 hover:bg-pink-700
                           text-white px-5 py-3 rounded-xl"
                >
                    <Plus :size="20" />
                    Nueva red social
                </button>
            </div>

            <!-- Contadores -->
            <div class="indicadores grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">

                <div class="bg-white rounded-xl p-5 shadow-sm">
                    <p class="text-gray-500"><Share2 :size="19"/>Total de redes</p>
                    <p class="text-3xl font-bold text-pink-600 mt-2">
                        {{ totalRedes }}
                    </p>
                </div>

                <div class="bg-white rounded-xl p-5 shadow-sm">
                    <p class="text-gray-500"><CheckCircle :size="19"/>Redes activas</p>
                    <p class="text-3xl font-bold text-green-600 mt-2">
                        {{ redesActivas }}
                    </p>
                </div>

                <div class="bg-white rounded-xl p-5 shadow-sm">
                    <p class="text-gray-500"><PauseCircle :size="19"/>Redes inactivas</p>
                    <p class="text-3xl font-bold text-gray-500 mt-2">
                        {{ redesInactivas }}
                    </p>
                </div>

            </div>

            <!-- Mensajes -->
            <div
                v-if="mensaje"
                role="status"
                class="bg-green-100 text-green-700
                       p-4 rounded-xl mb-4"
            >
                {{ mensaje }}
            </div>

            <div
                v-if="error"
                role="alert"
                class="bg-red-100 text-red-700
                       p-4 rounded-xl mb-4"
            >
                {{ error }}
            </div>

            <!-- Buscador -->
            <div class="relative mb-6">
                <Search
                    :size="20"
                    class="absolute left-4 top-3.5 text-gray-400"
                />

                <input
                    v-model="busqueda"
                    type="text"
                    aria-label="Buscar redes sociales"
                    placeholder="Buscar red social..."
                    class="w-full bg-white border border-gray-200
                           rounded-xl pl-12 pr-4 py-3
                           focus:outline-none focus:border-pink-500"
                />
            </div>

            <!-- Cargando -->
            <div
                v-if="cargando"
                class="flex justify-center items-center
                       gap-2 py-12 text-pink-600"
            >
                <LoaderCircle class="animate-spin" />
                Cargando redes sociales...
            </div>

            <!-- Sin registros -->
            <div
                v-else-if="redesFiltradas.length === 0 && !error"
                class="bg-white rounded-xl text-center p-10"
            >
                <Share2
                    :size="40"
                    class="mx-auto text-gray-300 mb-4"
                />

                <p class="text-gray-500">
                    No se encontraron redes sociales.
                </p>
            </div>

            <!-- Listado -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div
                    v-for="red in redesFiltradas"
                    :key="red.id"
                    class="bg-white rounded-xl p-5 shadow-sm
                           border border-pink-100"
                >
                    <div class="flex items-center gap-4">

                        <div
                            :class="obtenerColor(red.nombre)"
                            class="p-3 rounded-xl shrink-0"
                        >
                            <component
                                :is="obtenerIcono(red.nombre)"
                                :size="26"
                            />
                        </div>

                        <div class="flex-1 min-w-0">

                            <h3 class="font-bold text-gray-800 break-words">
                                {{ red.nombre }}
                            </h3>

                            <a
                                v-if="enlaceSeguro(red.enlace)"
                                :href="red.enlace"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-sm text-pink-600
                                       hover:underline block truncate"
                            >
                                {{ red.enlace }}
                            </a>

                            <p v-else class="text-sm text-gray-500">
                                Enlace no válido
                            </p>

                        </div>

                        <span
                            :class="red.estado
                                ? 'bg-green-100 text-green-700'
                                : 'bg-gray-100 text-gray-600'"
                            class="text-xs px-3 py-1 rounded-full"
                        >
                            {{ red.estado ? 'Activa' : 'Inactiva' }}
                        </span>

                    </div>

                    <div class="border-t border-gray-100 mt-4 pt-4
                                flex items-center justify-between">

                        <span class="text-sm text-gray-500">
                            Orden: {{ red.orden }}
                        </span>

                        <div class="flex gap-2">

                            <button
                                @click="abrirEditar(red)"
                                class="p-2 rounded-lg text-pink-600
                                       hover:bg-pink-100"
                                title="Editar"
                                aria-label="Editar red social"
                            >
                                <Pencil :size="19" />
                            </button>

                            <button
                                @click="eliminar(red)"
                                :disabled="eliminando !== null"
                                class="p-2 rounded-lg text-red-600
                                       hover:bg-red-100 disabled:opacity-50"
                                title="Eliminar"
                                aria-label="Eliminar red social"
                            >
                                <LoaderCircle
                                    v-if="eliminando === red.id"
                                    :size="19"
                                    class="animate-spin"
                                />

                                <Trash2 v-else :size="19" />
                            </button>

                        </div>

                    </div>
                </div>

            </div>

        </div>

        <!-- Modal -->
        </div>
        <Teleport to="body">

            <div
                v-if="modalAbierto"
                class="fixed inset-0 z-50 bg-black/40
                       flex items-center justify-center p-4"
                @click.self="cerrarModal"
            >

                <div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="titulo-red"
                    class="bg-[#fff5fa] rounded-2xl w-full max-w-lg
                           p-6 shadow-xl max-h-[90vh] overflow-y-auto"
                >

                    <div class="flex justify-between items-center mb-5">

                        <h2
                            id="titulo-red"
                            class="text-xl font-bold text-gray-800"
                        >
                            {{ editando !== null
                                ? 'Editar red social'
                                : 'Nueva red social' }}
                        </h2>

                        <button
                            @click="cerrarModal"
                            :disabled="guardando"
                            aria-label="Cerrar"
                            class="text-gray-400 hover:text-gray-700"
                        >
                            <X :size="24" />
                        </button>

                    </div>

                    <div
                        v-if="errorFormulario"
                        role="alert"
                        class="bg-red-100 text-red-700
                               rounded-lg p-3 mb-4 text-sm"
                    >
                        {{ errorFormulario }}
                    </div>

                    <form @submit.prevent="guardar" class="space-y-4">

                        <!-- Nombre -->
                        <div>
                            <label
                                for="nombre-red"
                                class="block text-sm font-medium
                                       text-gray-700 mb-1"
                            >
                                Nombre de la red social *
                            </label>

                            <input
                                id="nombre-red"
                                v-model="formulario.nombre"
                                type="text"
                                maxlength="100"
                                required
                                placeholder="Ej. WhatsApp, Instagram, TikTok"
                                class="w-full border border-gray-300
                                       rounded-lg px-4 py-3
                                       focus:outline-none focus:border-pink-500"
                            />
                        </div>

                        <!-- Enlace -->
                        <div>
                            <label
                                for="enlace-red"
                                class="block text-sm font-medium
                                       text-gray-700 mb-1"
                            >
                                Enlace de contacto *
                            </label>

                            <input
                                id="enlace-red"
                                v-model="formulario.enlace"
                                type="url"
                                maxlength="500"
                                required
                                placeholder="https://..."
                                class="w-full border border-gray-300
                                       rounded-lg px-4 py-3
                                       focus:outline-none focus:border-pink-500"
                            />

                            <p class="text-xs text-gray-500 mt-2">
                                Ejemplo: https://www.instagram.com/usuario/
                            </p>

                            <p class="text-xs text-gray-500 mt-1">
                                WhatsApp: https://wa.me/504 seguido
                                del número de teléfono.
                            </p>
                        </div>

                        <!-- Orden -->
                        <div>
                            <label
                                for="orden-red"
                                class="block text-sm font-medium
                                       text-gray-700 mb-1"
                            >
                                Orden de visualización
                            </label>

                            <input
                                id="orden-red"
                                v-model.number="formulario.orden"
                                type="number"
                                min="0"
                                max="9999"
                                step="1"
                                required
                                class="w-full border border-gray-300
                                       rounded-lg px-4 py-3"
                            />

                            <p class="text-xs text-gray-500 mt-1">
                                Los números menores aparecen primero.
                            </p>
                        </div>

                        <!-- Estado -->
                        <div class="bg-pink-50 p-4 rounded-lg">

                            <label class="flex items-center gap-3">

                                <input
                                    v-model="formulario.estado"
                                    type="checkbox"
                                    class="w-5 h-5 accent-pink-600"
                                />

                                <span class="text-sm font-medium text-gray-700">
                                    Mostrar esta red social en la tienda
                                </span>

                            </label>

                            <p class="text-xs text-gray-500 mt-2">
                                Si la desactivás, dejará de aparecer
                                públicamente sin eliminar el registro.
                            </p>

                        </div>

                        <!-- Botones -->
                        <div class="flex justify-end gap-3 pt-3">

                            <button
                                type="button"
                                @click="cerrarModal"
                                :disabled="guardando"
                                class="px-4 py-2 rounded-lg
                                       bg-gray-100 text-gray-700
                                       disabled:opacity-50"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                :disabled="guardando"
                                class="flex items-center gap-2
                                       px-5 py-2 rounded-lg
                                       bg-pink-600 text-white
                                       hover:bg-pink-700
                                       disabled:opacity-50"
                            >
                                <LoaderCircle
                                    v-if="guardando"
                                    :size="18"
                                    class="animate-spin"
                                />

                                {{ guardando ? 'Guardando...' : 'Guardar' }}
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </Teleport>

    </div>
</template>
<style scoped>
.ajustes{color:#512038;max-width:980px;margin:auto}
.ajustes h1,.ajustes h2{font:bold clamp(30px,4vw,44px) Georgia,serif}
.ajustes h2{font-size:24px;margin-bottom:10px}
.ajustes nav,.acciones,.identidad{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.ajustes nav{margin:20px 0}
.ajustes button{display:inline-flex;align-items:center;gap:7px;font-weight:600;padding:11px 15px;border-radius:14px;background:#f9dceb;color:#851348;margin-top:10px}
.ajustes button[aria-pressed=true],.ajustes .guardar{background:#99124d;color:white}
.ajustes button:disabled{opacity:.6}
.ajustes fieldset{min-width:0}
.ajustes section{background:#fcebf3;padding:22px;border-radius:21px;border:1px solid #efd2e2;margin-bottom:15px}
.ajustes .identidad,.ajustes [data-banco]{background:#f1eafd}
.identidad img{width:min(240px,100%);height:98px;object-fit:contain}
.identidad>div{flex:1 1 280px}
.campos{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px;margin-top:16px}
.campos label,.banco h3{font-weight:600}
.campos input,.campos select,.campos textarea{display:block;width:100%;margin-top:6px;padding:11px;border-radius:12px;background:#fff8fb;border:1px solid #dbbace;font-weight:400}
.banco{padding:18px 0;border-bottom:1px solid #d8c7e6}
.ajustes p{font-size:15px;line-height:1.6}
.ajustes [role]{padding:15px;border-radius:12px;margin-top:12px;background:#def6ee}
.ajustes [role=alert]{background:#ffe1e6}

.marco{max-width:980px}
.campos .ancho{grid-column:1/-1}
.campos label span,.indicadores p:first-child{display:flex;align-items:center;gap:8px;color:#602442}
.campos svg{color:#99134e}
.ajustes .quitar{background:transparent;color:#a22348;padding-left:0}
.ajustes .guardar{margin:0 0 12px auto;display:flex;justify-content:center}
.banco{background:#fbf4fc;border:1px solid #e4cde2;border-radius:16px;padding:18px;margin:16px 0}
.social h2{color:#512038;font:bold 24px Georgia,serif}
.social .bg-white{background:#fcebf3;border-radius:18px;border:1px solid #edd4df;box-shadow:none}
.social input.bg-white{background:#fff6fa}
.social .indicadores>div:nth-child(2){background:#e2f5ec}
.social .indicadores>div:nth-child(3){background:#f0eafa}
.social .bg-pink-600{background:#99124d}
.social .text-pink-600{color:#971249}
.social .text-gray-500{color:#694959}
.social a{overflow-wrap:anywhere}
@media(max-width:680px){
.campos{grid-template-columns:minmax(0,1fr)}
.ajustes section,.banco{padding:14px}
.ajustes nav{gap:6px}
.ajustes nav button{font-size:13px;padding:10px;margin:0}
.ajustes .guardar{width:100%}
.identidad img{margin:auto}
.acciones{gap:6px}
.acciones button{font-size:13px;padding:10px}
}

.marco>a.inline-flex{min-height:44px;color:#941047;text-decoration:none;font-weight:600}
.marco>a.inline-flex:hover{color:#c31964}
.marco>a.inline-flex:active{color:#641034}
.ajustes fieldset,.ajustes .campos label{min-width:0}
.ajustes .campos input,.ajustes .campos select,.ajustes .campos textarea{max-width:100%;min-width:0}
.ajustes .banco h3{font-weight:700;color:#661d40}
@media(max-width:680px){
.ajustes nav{display:flex;flex-wrap:wrap}
.ajustes nav button,.ajustes .acciones button,.ajustes [data-banco] button{min-height:44px}
.ajustes [data-banco]>button,.ajustes .banco .quitar{display:flex;width:100%;justify-content:center;padding:10px}
.ajustes .banco .quitar{background:#ffe4ea}
.social .indicadores{grid-template-columns:1fr;gap:10px;margin-bottom:1rem}
.social .indicadores>div{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:.85rem 1rem}
.social .indicadores p:last-child{margin:0;font-size:1.45rem;line-height:1.3;color:#901348}
.social .indicadores>div:nth-child(2) p{color:#116345}
.social .indicadores>div:nth-child(3) p{color:#65369d}
.social a.truncate{white-space:normal;overflow-wrap:anywhere}
.social button[title]{min-height:44px;min-width:44px}
}
</style>
