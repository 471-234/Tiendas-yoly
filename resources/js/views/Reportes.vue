<script setup>
import {computed,ref} from 'vue'
import {FileSpreadsheet,FileText,RefreshCw} from 'lucide-vue-next'
import {libroYoly} from '../Services/excelYoly.js'
const props=defineProps({pedidos:Array,productos:Array,corte:Date,cargando:Boolean})
defineEmits(['actualizar'])
const zona='America/Tegucigalpa'
const dia=d=>new Intl.DateTimeFormat('sv-SE',{timeZone:zona}).format(d)
const fecha=s=>String(s).split('-').reverse().join('/')
const cent=n=>Math.round(Number(n)*100)
const moneda=n=>'L '+n.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})
const hoy=computed(()=>dia(props.corte))
const desde=ref(hoy.value.slice(0,8)+'01'),hasta=ref(hoy.value),vista=ref('ventas')
const opciones={
 ventas:['Ventas',['Fecha','Pedido','Cliente','Tipo','Venta (L)'],[4]],
 cobros:['Cobros confirmados',['Fecha','Pedido','Cliente','Método','Cobro (L)'],[4]],
 vendidos:['Más vendidos',['Producto','Unidades','Ventas (L)'],[2]],
 saldos:['Cuentas por cobrar',['Cliente','Pedido','Estado','Venta (L)','Pagado (L)','Saldo (L)'],[3,4,5]],
 clientes:['Deuda por cliente',['Cliente','Pedidos con saldo','Saldo (L)'],[2]],
 stock:['Inventario',['Producto','Estado','Existencias'],[]]
}
const temporal=computed(()=>['ventas','cobros','vendidos'].includes(vista.value))
const valido=computed(()=>!temporal.value||Boolean(desde.value&&hasta.value&&desde.value<=hasta.value&&hasta.value<=hoy.value))
const periodo=computed(()=>temporal.value?fecha(desde.value)+' al '+fecha(hasta.value):'Situación actual al '+fecha(hoy.value))
const meta=computed(()=>opciones[vista.value])
function rango(n){
 hasta.value=hoy.value
 desde.value=n?dia(new Date(props.corte.getTime()-(n-1)*86400000)):hoy.value.slice(0,8)+'01'
}
function preparar(pedidos,productos,inicio,fin){
 const ventas=[],cobros=[],saldos=[],clientes=new Map(),vendidos=new Map()
 const incluye=d=>d>=inicio&&d<=fin
 let total=0,recibido=0,deuda=0,unidades=0
 for(const p of pedidos||[]){
  if(['cancelado','pendiente_cotizacion','cotizacion_enviada','cotizacion_rechazada'].includes(p.estado)||!(Number(p.total)>0))continue
  const nombre=[p.cliente?.nombre,p.cliente?.apellido].filter(Boolean).join(' ')||'Sin nombre'
  const id=p.cliente_id??p.cliente?.id??('pedido-'+p.id)
  const f=p.fecha_pedido
  const fechaVenta=f&&/Z$|[+-]\d\d:\d\d$/.test(f)?dia(new Date(f)):String(f||'').slice(0,10)
  const valor=cent(p.total)
  if(incluye(fechaVenta)){
   total+=valor
   ventas.push([fechaVenta,'#'+p.id,nombre,p.tipo_pedido==='personalizado'?'Personalizado':'Normal',valor/100])
   for(const d of p.detalles||[]){
    const producto=d.nombre_producto||'Sin nombre'
    const clave=d.producto_id??('personalizado-'+producto.toLowerCase().trim())
    const fila=vendidos.get(clave)||[producto,0,0]
    fila[1]+=Number(d.cantidad)
    unidades+=Number(d.cantidad)
    fila[2]+=d.subtotal==null?cent(d.precio_unitario)*Number(d.cantidad):cent(d.subtotal)
    vendidos.set(clave,fila)
   }
  }
  let pagado=0
  for(const a of p.pagos){
   if(a.estado!=='confirmado')continue
   const importe=cent(a.monto), fechaPago=String(a.fecha_pago||'').slice(0,10)
   pagado+=importe
   if(incluye(fechaPago)){
    recibido+=importe
    cobros.push([fechaPago,'#'+p.id,nombre,a.metodo_pago||'Sin especificar',importe/100])
   }
  }
  const saldo=Math.max(0,valor-pagado)
  if(!saldo)continue
  deuda+=saldo
  saldos.push([nombre,'#'+p.id,p.estado.replaceAll('_',' '),valor/100,pagado/100,saldo/100])
  const fila=clientes.get(id)||[nombre,0,0]
  fila[1]++
  fila[2]+=saldo
  clientes.set(id,fila)
 }
 const recientes=filas=>filas.sort((a,b)=>b[0].localeCompare(a[0])).map(([f,...r])=>[fecha(f),...r])
 const importes=map=>Array.from(map.values(),([a,b,c])=>[a,b,c/100])
 return {
  ventas:[recientes(ventas),moneda(total/100)],
  cobros:[recientes(cobros),moneda(recibido/100)],
  vendidos:[importes(vendidos).sort((a,b)=>b[1]-a[1]||b[2]-a[2]),unidades+' unidades'],
  clientes:[importes(clientes).sort((a,b)=>b[2]-a[2]),moneda(deuda/100)],
  saldos:[saldos.sort((a,b)=>b[5]-a[5]),moneda(deuda/100)],
  stock:[(productos||[]).map(p=>[p.nombre,p.estado,Number(p.cantidad)]).sort((a,b)=>a[2]-b[2]),(productos||[]).length+' productos']
 }
}
const datos=computed(()=>preparar(props.pedidos,props.productos,desde.value,hasta.value))
const filas=computed(()=>datos.value[vista.value][0])
const importe=computed(()=>datos.value[vista.value][1])
const disponible=computed(()=>vista.value==='stock'?!!props.productos:!!props.pedidos)
const listo=computed(()=>!props.cargando&&disponible.value&&valido.value&&filas.value.length>0)
const generando=ref(false), errorPdf=ref('')
async function crearDocumento(pdf,logo,titulo,rangoTexto,total,columnas,registros,importes,fechaEmision){
 const {PDFDocument,StandardFonts,rgb}=pdf
 const doc=await PDFDocument.create()
 doc.setTitle('Tienda Yoly - '+titulo)
 doc.setAuthor('Tienda Yoly')
 const regular=await doc.embedFont(StandardFonts.Helvetica)
 const negrita=await doc.embedFont(StandardFonts.HelveticaBold)
 const serif=await doc.embedFont(StandardFonts.TimesRomanBold)
 const marca=logo?await doc.embedPng(logo):null
 const color=h=>rgb(...h.match(/../g).map(v=>parseInt(v,16)/255))
 const vino=color('562039'),rosa=color('99104c'),gris=color('65545f'),tinta=color('392634')
 const [w,h]=columnas.length>5?[792,612]:[612,792]
 const margen=32, ancho=w-2*margen
 const ratios=columnas.length===6?[.23,.10,.21,.15,.15,.16]:columnas.length===5?[.16,.12,.30,.22,.20]:[.48,.27,.25]
 const anchos=ratios.map(v=>v*ancho)
 const permitidos=new Set(regular.getCharacterSet())
 const limpio=s=>Array.from(String(s??'').normalize('NFC').replace(/\s+/g,' ').trim(),c=>permitidos.has(c.codePointAt(0))?c:'?').join('')
 const dineroPDF=n=>'L '+n.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})
 let pagina,y
 function texto(s,x,top,size=10,font=regular,c=tinta,derecha=false){
  const linea=limpio(s)
  pagina.drawText(linea,{x:derecha?x-font.widthOfTextAtSize(linea,size):x,y:h-top-size,size,font,color:c})
 }
 function caja(x,top,width,height,hex){
  pagina.drawRectangle({x,y:h-top-height,width,height,color:color(hex)})
 }
 function partir(valor,anchoCelda){
  let linea='',lineas=[]
  for(const c of limpio(valor)){
   if(regular.widthOfTextAtSize(linea+c,9.5)>anchoCelda){
    const pos=linea.lastIndexOf(' ')
    lineas.push(pos>0?linea.slice(0,pos):linea)
    linea=pos>0?linea.slice(pos+1):''
   }
   linea=(linea+c).trimStart()
  }
  return [...lineas,linea]
 }
 function nueva(){
  pagina=doc.addPage([w,h])
  if(marca){
   const d=marca.scaleToFit(145,48)
   pagina.drawImage(marca,{x:margen,y:h-22-d.height,width:d.width,height:d.height})
  }else texto('Tienda Yoly',margen,29,22,serif,vino)
  texto('REPORTE ADMINISTRATIVO',w-margen,30,9,negrita,rosa,true)
  texto('Generado el '+fechaEmision,w-margen,46,9,regular,gris,true)
  caja(margen,80,ancho,62,'fbe9f2')
  texto(titulo,margen+13,88,20,serif,vino)
  texto(rangoTexto,margen+13,117,10,regular,gris)
  texto('TOTAL',w-margen-14,93,9,negrita,rosa,true)
  texto(total,w-margen-14,108,15,negrita,vino,true)
  caja(margen,156,ancho,25,'eee5f8')
  let x=margen
  columnas.forEach((c,i)=>{
   const der=importes.includes(i)||i===columnas.length-1
   texto(c,der?x+anchos[i]-7:x+7,163,9,negrita,vino,der)
   x+=anchos[i]
  })
  y=181
 }
 nueva()
 registros.forEach((fila,j)=>{
  const celdas=fila.map((v,i)=>partir(importes.includes(i)?dineroPDF(v):v,anchos[i]-15))
  const alto=Math.max(...celdas.map(a=>a.length))*12+12
  if(y+alto>h-53)nueva()
  if(j%2===0)caja(margen,y,ancho,alto,'fdf6fa')
  let x=margen
  celdas.forEach((lineas,i)=>{
   const der=typeof fila[i]==='number'
   lineas.forEach((s,k)=>texto(s,der?x+anchos[i]-7:x+7,y+5+k*12,9.5,regular,der?rosa:tinta,der))
   x+=anchos[i]
  })
  y+=alto
 })
 const paginas=doc.getPages()
 paginas.forEach((p,i)=>{
  pagina=p
  caja(margen,h-42,ancho,1,'e8cad8')
  texto('Tienda Yoly   ·   '+registros.length+(registros.length===1?' registro':' registros'),margen,h-32,9,regular,gris)
  texto('Página '+(i+1)+' de '+paginas.length,w-margen,h-32,9,negrita,vino,true)
 })
 return doc.save()
}
async function descargarPdf(){
 if(!listo.value||generando.value)return
 generando.value=true
 errorPdf.value=''
 const [titulo,columnas,importes]=meta.value
 const datos=filas.value, total=importe.value, intervalo=periodo.value
 const nombre='Yoly-'+vista.value+'-'+(temporal.value?desde.value+'_'+hasta.value:hoy.value)+'.pdf'
 try{
  const pdf=await import('pdf-lib')
  let logo=null
  try{
   const resp=await fetch('/imagenes/logo-yoly.png')
   if(resp.ok){
    const bytes=new Uint8Array(await resp.arrayBuffer())
    if(bytes[0]===137&&bytes[1]===80)logo=bytes
   }
  }catch{ /* Se usa el nombre de la tienda si falta la imagen. */ }
  const archivo=await crearDocumento(pdf,logo,titulo,intervalo,total,columnas,datos,importes,fecha(dia(new Date())))
  const a=document.createElement('a')
  a.href=URL.createObjectURL(new Blob([archivo],{type:'application/pdf'}))
  a.download=nombre
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(()=>URL.revokeObjectURL(a.href),60000)
 }catch{
  errorPdf.value='No se pudo generar el PDF. Actualizá la página e intentá de nuevo.'
 }finally{generando.value=false}
}

function excel(){
 if(!listo.value)return
 const blob=libroYoly(meta.value[0],periodo.value,meta.value[1],filas.value,meta.value[2])
 const a=document.createElement('a')
 a.href=URL.createObjectURL(blob)
 a.download='Yoly-'+vista.value+'-'+(temporal.value?desde.value+'_'+hasta.value:hoy.value)+'.xlsx'
 a.click()
 setTimeout(()=>URL.revokeObjectURL(a.href),30000)
}
</script>
<template>
<section class="reportes">
 <div class="linea pantalla"><h1>Reportes</h1><button @click="$emit('actualizar')" :disabled="cargando"><RefreshCw :size="17"/>Actualizar</button></div>
 <div class="pantalla filtros">
  <div class="grupo"><button v-for="(op,key) in opciones" :key="key" :aria-pressed="vista===key" @click="vista=key">{{op[0]}}</button></div>
  <div v-if="temporal" class="grupo fechas">
   <label>Desde<input type="date" v-model="desde" :max="hoy"></label>
   <label>Hasta<input type="date" v-model="hasta" :max="hoy" :min="desde"></label>
   <button @click="rango(1)">Hoy</button><button @click="rango(7)">Últimos 7 días</button><button @click="rango(0)">Este mes</button>
  </div>
  <p v-else>Este reporte muestra los datos actuales, sin filtro de fechas.</p>
 </div>
 <p v-if="cargando" role="status">Actualizando datos…</p>
 <p v-else-if="!disponible" role="alert">No se pudo consultar la información. Presioná Actualizar para reintentar.</p>
 <p v-else-if="!valido" role="alert">Seleccioná dos fechas en orden, hasta el día de hoy.</p>
 <article v-else>
  <div class="linea resumen">
   <div><small>TIENDA YOLY</small><h2>{{meta[0]}}</h2><p>{{periodo}}</p></div>
   <div><small>TOTAL</small><strong>{{importe}}</strong></div>
  </div>
  <div class="linea acciones pantalla"><span>{{filas.length}} {{filas.length===1?'registro':'registros'}}</span>
   <div class="grupo"><button @click="descargarPdf" :disabled="!listo||generando"><FileText :size="17"/>{{generando?'Generando…':'Descargar PDF'}}</button>
   <button class="principal" @click="excel" :disabled="!listo"><FileSpreadsheet :size="17"/>Excel</button></div>
  </div>
  <p v-if="errorPdf" role="alert" class="nota">{{errorPdf}}</p>
  <p v-if="!filas.length" class="vacio">No hay registros para esta consulta.</p>
  <div v-else class="tabla lista-yoly">
   <table><thead><tr><th v-for="c in meta[1]" :key="c">{{c}}</th></tr></thead>
   <tbody><tr v-for="(fila,j) in filas" :key="j"><td :data-label="meta[1][i]" v-for="(c,i) in fila" :key="i" :class="{numero:typeof c==='number'}">{{meta[2].includes(i)?moneda(c):c}}</td></tr></tbody></table>
  </div>
  <p class="nota" v-if="vista==='ventas'||vista==='vendidos'">Por fecha de pedido, incluidas las ventas al crédito. Se excluyen cancelaciones y cotizaciones sin aceptar.</p>
  <p class="nota" v-else-if="vista==='cobros'">Pagos confirmados por fecha de pago, incluso de pedidos anteriores al período.</p>
  <p class="nota" v-else-if="vista!=='stock'">Incluye pedidos vigentes y entregados. Solo los pagos confirmados reducen el saldo.</p>
 </article>
</section>
</template>
<style scoped>
.reportes{max-width:1420px;margin:auto;padding:clamp(14px,3vw,38px);color:#54223c;font-size:15px}
h1,h2{font:600 clamp(1.8rem,3vw,2.7rem)/1.2 'Bodoni Moda',Georgia,serif}h2{font-size:1.65rem;margin:5px 0}
.linea,.grupo,button{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.linea{justify-content:space-between}
button,input{border:1px solid #deb9cf;background:#fff4f8;border-radius:12px;padding:10px 14px;color:#761440;font-weight:600}
button{cursor:pointer;min-height:43px}button:disabled{opacity:.55;cursor:default}
button[aria-pressed=true],button.principal{background:#98114e;color:white;border-color:#98114e}
button:focus-visible,input:focus-visible,button:hover:enabled{outline:2px solid #b54078;outline-offset:2px}
.filtros,article{border-radius:20px;border:1px solid #ebd2de;margin:20px 0;overflow:hidden;background:#fcedf4}
.filtros{padding:18px;background:#f3ecfc}.fechas,.filtros p{margin-top:16px}.fechas{align-items:end}input{display:block;max-width:100%;margin-top:4px}
.resumen{background:#f9e0ed;padding:22px}.resumen strong{display:block;font-size:1.55rem;color:#911449}
small{font-size:.72rem;letter-spacing:.13em;font-weight:700}.acciones,.nota,.vacio{padding:16px 20px}.nota{font-size:.86rem;color:#634455}
.tabla{overflow:auto}table{width:100%;text-align:left;border-collapse:collapse}th,td{padding:14px 18px;border-bottom:1px solid #ecd6e3}
th{background:#ebe0f7}tbody tr:nth-child(odd){background:#fff6fa}.numero,th:last-child{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}td:last-child{font-weight:700;color:#8d124a}
@media(max-width:600px){.grupo button{flex:auto;justify-content:center;font-size:14px;padding:9px}.fechas label{width:100%}input{width:100%}td,th{padding:11px}}
@media print{.pantalla{display:none!important}.reportes,article,.tabla{padding:0;margin:0;overflow:visible;border:0;background:white;color:#28131c}table{font-size:10pt}th,td{padding:7px;overflow-wrap:anywhere}.numero,th:last-child{white-space:normal}tr,.resumen{break-inside:avoid}thead{display:table-header-group}.resumen{padding:12px 0;border-bottom:2px solid #98114e}}

@media screen and (max-width:767px){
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

@media screen and (max-width:767px){
.reportes .linea{flex-wrap:wrap;gap:.8rem}
.reportes .resumen>div{min-width:0;overflow-wrap:anywhere}
.reportes .grupo button{min-height:44px}
.reportes .acciones .grupo{width:100%;flex-wrap:wrap}
.reportes .fechas input{box-sizing:border-box;min-width:0;max-width:100%}
}
</style>
