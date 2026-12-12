<script setup>
import {ref,reactive} from 'vue'
import {ArrowLeft,UserRound,Lock,Save} from 'lucide-vue-next'
import api,{usuario} from '../Services/auth.js'

const datos=reactive({name:usuario.value?.name??'',email:usuario.value?.email??''})
const actual=ref(''), nueva=ref(''), confirmar=ref(''), cambiar=ref(false)
const ocupado=ref(false), error=ref(''), aviso=ref('')
function limpiar(){
 nueva.value=''
 confirmar.value=''
}
async function guardar(){
 if(ocupado.value)return
 error.value=''
 aviso.value=''
 if(cambiar.value && nueva.value!==confirmar.value){
  error.value='Las contraseñas nuevas no coinciden.'
  return
 }
 const cuerpo={...datos,current_password:actual.value}
 if(cambiar.value)Object.assign(cuerpo,{password:nueva.value,password_confirmation:confirmar.value})
 ocupado.value=true
 try{
  const {data}=await api.put('/admin/mi-perfil',cuerpo)
  Object.assign(datos,{name:data.name,email:data.email})
  usuario.value={...usuario.value,...datos}
  aviso.value=cambiar.value?'Perfil actualizado. Se cerraron las demás sesiones.':'Perfil actualizado.'
  cambiar.value=false
  limpiar()
  try{localStorage.setItem('usuario',JSON.stringify(usuario.value))}catch{aviso.value+=' Recargá la página para actualizar tu sesión.'}
 }catch(e){
  const r=e.response
  error.value=Object.values(r?.data?.errors??{}).flat()[0] || (r?.status===401?'Volvé a iniciar sesión.':r?.status===429?'Esperá un minuto antes de volver a intentar.':'No se pudieron guardar los cambios.')
 }finally{actual.value='';ocupado.value=false}
}
</script>
<template>
<main class="perfil-admin">
 <div class="perfil-contenido">
  <RouterLink to="/inicio"><ArrowLeft :size="18"/> Volver al panel</RouterLink>
  <h1>Mi perfil</h1>
  <p class="identidad"><UserRound/> {{usuario?.name}} · Administradora</p>
  <form @submit.prevent="guardar" @input="aviso='';error=''">
   <fieldset :disabled="ocupado">
    <section>
     <h2>Datos personales</h2>
     <label>Nombre completo<input v-model.trim="datos.name" autocomplete="name" maxlength="255" required></label>
     <label>Correo electrónico<input v-model.trim="datos.email" type="email" autocomplete="username" maxlength="255" required></label>
     <small>Usá este correo la próxima vez que iniciés sesión.</small>
    </section>
    <section class="seguridad">
     <h2><Lock :size="20"/> Seguridad</h2>
     <label>Contraseña actual<input v-model="actual" type="password" autocomplete="current-password" required></label>
     <label class="opcion"><input type="checkbox" v-model="cambiar" @change="limpiar"> Cambiar contraseña</label>
     <template v-if="cambiar">
      <label>Nueva contraseña<input type="password" v-model="nueva" minlength="8" autocomplete="new-password" required placeholder="Mínimo 8 caracteres"></label>
      <label>Confirmar nueva contraseña<input type="password" v-model="confirmar" minlength="8" autocomplete="new-password" required></label>
      <small>Al cambiarla se cerrarán las demás sesiones de tu cuenta.</small>
     </template>
    </section>
    <p v-if="error" role="alert">{{error}}</p>
    <p v-if="aviso" role="status">{{aviso}}</p>
    <button type="submit"><Save :size="18"/>{{ocupado?'Guardando…':'Guardar cambios'}}</button>
   </fieldset>
  </form>
 </div>
</main>
</template>
<style scoped>
.perfil-admin{min-height:100vh;background:#fff6fa;color:#502338;padding:clamp(1rem,4vw,2.6rem)}
.perfil-contenido{max-width:40rem;margin:auto;overflow-wrap:anywhere}
a,button,.identidad,h2,.opcion{display:flex;align-items:center;gap:.55rem}
a{min-height:44px;color:#941047;text-decoration:none;width:fit-content}
a:hover{color:#c31964}
h1,h2{font:700 clamp(2rem,5vw,2.8rem) Georgia,serif;margin:.7rem 0}
h2{font-size:1.4rem;margin:0}
.identidad{color:#80506a}
fieldset{min-width:0;border:0;margin:0;padding:0}
section{margin:1rem 0;padding:clamp(1rem,3vw,1.5rem);background:#fceaf3;border:1px solid #ecd1df;border-radius:1.2rem}
.seguridad{background:#f1eafd}
label{font-weight:600;display:block;margin-top:1rem}
input:not([type=checkbox]){display:block;width:100%;box-sizing:border-box;padding:.8rem;margin:.4rem 0;border:1px solid #dfbfce;border-radius:.8rem;background:#fffafd;font-size:1rem;font-weight:400}
input[type=checkbox]{accent-color:#99134d;width:1.15rem;height:1.15rem}
.opcion{min-height:44px;cursor:pointer}
small{color:#705269;font-size:.88rem}
button{width:100%;justify-content:center;background:#99134d;color:white;border-radius:.85rem;padding:.85rem;font-weight:700}
button:hover{background:#80103f}
button:disabled{opacity:.65}
[role]{padding:.8rem;border-radius:.8rem;margin-bottom:1rem;background:#def5eb}
[role=alert]{background:#ffe1e6;color:#8f1539}
:focus-visible{outline:2px solid #99134d;outline-offset:2px}
</style>
