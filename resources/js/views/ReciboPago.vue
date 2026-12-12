<script setup>
import {ref} from 'vue'
import {FileText} from 'lucide-vue-next'
import api from '../Services/auth.js'
const props=defineProps({pagoId:{type:[Number,String],required:true}})
const ocupado=ref(false),error=ref('')

async function generar(pdf,datos,logo){
 const {PDFDocument,StandardFonts,rgb}=pdf
 const doc=await PDFDocument.create()
 doc.setTitle('Tienda Yoly - '+datos.numero)
 doc.setAuthor('Tienda Yoly')
 const normal=await doc.embedFont(StandardFonts.Helvetica)
 const bold=await doc.embedFont(StandardFonts.HelveticaBold)
 const titulo=await doc.embedFont(StandardFonts.TimesRomanBold)
 const caracteres=new Set(normal.getCharacterSet())
 const texto=s=>Array.from(String(s??'').normalize('NFC').replace(/\s+/g,' '),c=>caracteres.has(c.codePointAt(0))?c:'?').join('')
 const color=h=>rgb(...h.match(/../g).map(n=>parseInt(n,16)/255))
 const moneda=n=>'L '+(n/100).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})
 let marca=null
 if(logo){try{marca=await doc.embedPng(logo)}catch{marca=null}}
 let pagina,y
 function escribir(s,x,top,tam=11,fuente=normal,tinta='462837',der=false){
  const t=texto(s)
  pagina.drawText(t,{x:der?x-fuente.widthOfTextAtSize(t,tam):x,y:792-top-tam,size:tam,font:fuente,color:color(tinta)})
 }
 function fondo(top,alto,tinta){
  pagina.drawRectangle({x:36,y:792-top-alto,width:540,height:alto,color:color(tinta)})
 }
 function nueva(){
  pagina=doc.addPage([612,792])
  if(marca){
   const d=marca.scaleToFit(162,54)
   pagina.drawImage(marca,{x:36,y:766-d.height,width:d.width,height:d.height})
  }else escribir('Tienda Yoly',36,32,24,titulo)
  escribir('RECIBO DE PAGO',576,30,10,bold,'94104C',true)
  escribir(datos.numero,576,46,16,bold,'512139',true)
  fondo(94,73,'FAE5EF')
  escribir('Pago confirmado',50,104,21,titulo,'57213A')
  escribir('Pedido #'+datos.pedido+'   ·   '+datos.codigo,50,139,10)
  escribir('ABONO RECIBIDO',562,108,9,bold,'891448',true)
  escribir(moneda(datos.monto),562,126,18,bold,'891448',true)
  y=184
 }
 function linea(cadena){
  let t=''
  for(const c of texto(cadena)){
   if(normal.widthOfTextAtSize(t+c,11)>505){
    if(y>710)nueva()
    escribir(t,50,y);y+=17;t=''
   }
   t+=c
  }
  if(y>710)nueva()
  escribir(t,50,y);y+=20
 }
 function seccion(s){
  if(y>665)nueva()
  fondo(y,27,'EFE7F8')
  escribir(s,50,y+6,11,bold,'57213A')
  y+=37
 }
 nueva()
 linea('Cliente: '+(datos.cliente||'Sin nombre registrado'))
 linea('Fecha de pago: '+datos.fecha.split('-').reverse().join('/')+'     ·     '+datos.metodo)
 if(datos.confirmacion)linea('Confirmación: '+datos.confirmacion+' (Honduras)')
 y+=6
 seccion('Productos del pedido')
 for(const p of datos.productos.length?datos.productos:['Sin detalle registrado'])linea(p)
 y+=10
 if(datos.saldo!==null){
  if(y>549)nueva()
  seccion('Resumen al confirmar el pago')
  for(const [k,v] of [['Total del pedido',datos.total],['Abonos anteriores',datos.anterior],['Este abono',datos.monto],['Saldo pendiente',datos.saldo]]){
   const final=k==='Saldo pendiente'
   if(final)fondo(y-4,29,'FAE5EF')
   escribir(k,50,y,11,final?bold:normal)
   escribir(moneda(v),562,y,11,bold,'94104C',true)
   y+=27
  }
 }else{
  if(y>650)nueva()
  linea('Este recibo acredita el pago recibido por Tienda Yoly.')
  linea('El saldo histórico de este abono no está disponible.')
 }
 const paginas=doc.getPages()
 paginas.forEach((p,i)=>{
  pagina=p
  fondo(737,1,'DEC5D3')
  escribir('Gracias por confiar en Tienda Yoly.',36,745,10,bold,'94104C')
  escribir('Recibo interno de pago. No sustituye una factura fiscal.',36,760,9)
  escribir('Página '+(i+1)+' de '+paginas.length,576,750,9,bold,'57213A',true)
 })
 return doc.save()
}
async function descargar(){
 if(ocupado.value)return
 ocupado.value=true
 error.value=''
 try{
  const {data}=await api.get('/pagos/'+props.pagoId,{params:{recibo:1}})
  if(!data?.recibo)throw new Error('Falta actualizar el controlador de pagos.')
  const pdf=await import('pdf-lib')
  let logo=null
  try{
   const r=await fetch('/imagenes/logo-yoly.png')
   if(r.ok)logo=new Uint8Array(await r.arrayBuffer())
  }catch{logo=null}
  const archivo=await generar(pdf,data.recibo,logo)
  const a=document.createElement('a')
  a.href=URL.createObjectURL(new Blob([archivo],{type:'application/pdf'}))
  a.download='Tienda-Yoly-'+data.recibo.numero+'.pdf'
  document.body.appendChild(a);a.click();a.remove()
  setTimeout(()=>URL.revokeObjectURL(a.href),60000)
 }catch(e){
  error.value=e.response?.status===422?'Este pago aún no está confirmado.':'No se pudo obtener el recibo. Actualizá el pedido e intentá de nuevo.'
 }finally{ocupado.value=false}
}
</script>
<template>
 <div class="recibo">
  <button type="button" @click="descargar" :disabled="ocupado"><FileText :size="16"/>{{ocupado?'Generando…':'Descargar recibo'}}</button>
  <p v-if="error" role="alert">{{error}}</p>
 </div>
</template>
<style scoped>
.recibo{margin-top:8px}
.recibo button{display:inline-flex;align-items:center;gap:6px;border-radius:11px;background:#98134e;color:white;font-weight:600;padding:10px 12px;font-size:13px;cursor:pointer}
.recibo button:hover{background:#741039}
.recibo button:disabled{opacity:.65}
.recibo p{color:#921335;max-width:220px;font-size:13px;white-space:normal}
</style>
