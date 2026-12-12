// Libro XLSX de una hoja. ZIP sin compresión, sin dependencias externas.
function zip(archivos) {
    const encoder = new TextEncoder()
    const u16 = n => [n & 255, (n >>> 8) & 255]
    const u32 = n => [...u16(n), ...u16(n >>> 16)]
    const bytes = a => new Uint8Array(a)
    const partes = [], indice = []
    let inicio = 0
    for (const [ruta, xml] of Object.entries(archivos)) {
        const nombre = encoder.encode(ruta), datos = encoder.encode(xml)
        let crc = -1
        for (const b of datos) {
            crc ^= b
            for (let i=0;i<8;i++) crc = (crc >>> 1) ^ ((crc & 1) ? 0xedb88320 : 0)
        }
        const comun = [20,0,0,0,0,0,0,0,33,0,...u32(~crc),...u32(datos.length),...u32(datos.length),...u16(nombre.length),0,0]
        const local = bytes([80,75,3,4,...comun,...nombre])
        partes.push(local, datos)
        indice.push(bytes([80,75,1,2,20,0,...comun,...Array(10).fill(0),...u32(inicio),...nombre]))
        inicio += local.length + datos.length
    }
    const n = u16(indice.length)
    const fin = bytes([80,75,5,6,0,0,0,0,...n,...n,...u32(indice.reduce((s,a)=>s+a.length,0)),...u32(inicio),0,0])
    return new Blob([...partes,...indice,fin], {type:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'})
}
const escapar = texto => String(texto??'').replace(/[\x00-\x08\x0b\x0c\x0e-\x1f]/g,'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;')
export function libroYoly(titulo,periodo,columnas,filas,importes) {
    const ns='http://schemas.openxmlformats.org/'
    const hoja=ns+'spreadsheetml/2006/main', rel=ns+'officeDocument/2006/relationships'
    const vinculo=(tipo,destino)=>'<Relationship Id="r'+tipo+'" Type="'+rel+'/'+tipo+'" Target="'+destino+'"/>'
    const enlaces=contenido=>'<Relationships xmlns="'+ns+'package/2006/relationships">'+contenido+'</Relationships>'
    const tipo='application/vnd.openxmlformats-officedocument.spreadsheetml.'
    const letra=i=>String.fromCharCode(65+i)
    const ultima=letra(columnas.length-1), fin=filas.length+3
    const font=(color,size,bold=false)=>'<font>'+(bold?'<b/>':'')+'<sz val="'+size+'"/><color rgb="FF'+color+'"/><name val="Calibri"/></font>'
    const fondos=['911449','FCE5F0','EADFF6','FFF8FC','F7EFFA','F5D4E5']
    const estilos=[]
    function estilo(fuente,fondo,formato=0,alinear='left'){
        estilos.push('<xf numFmtId="'+formato+'" fontId="'+fuente+'" fillId="'+fondo+'" borderId="0" xfId="0" applyAlignment="1" applyNumberFormat="1" applyFill="1" applyFont="1"><alignment vertical="center" horizontal="'+alinear+'" indent="1"/></xf>')
    }
    estilo(0,0)
    estilo(1,2)
    estilo(2,3)
    estilo(2,4)
    for(const f of [5,6,7]){
        for(const [formato,alinear] of [[0,'left'],[164,'right'],[165,'left'],[3,'right']])estilo(f===7?2:0,f,formato,alinear)
    }
    const styles='<styleSheet xmlns="'+hoja+'"><numFmts count="2"><numFmt numFmtId="164" formatCode="&quot;L &quot;#,##0.00"/><numFmt numFmtId="165" formatCode="dd/mm/yyyy"/></numFmts>'+
        '<fonts count="3">'+font('442539',11)+font('FFFFFF',16,true)+font('6B173D',11,true)+'</fonts>'+
        '<fills count="8"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'+
        fondos.map(f=>'<fill><patternFill patternType="solid"><fgColor rgb="FF'+f+'"/><bgColor indexed="64"/></patternFill></fill>').join('')+
        '</fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'+
        '<cellXfs count="'+estilos.length+'">'+estilos.join('')+'</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>'
    function celda(v,i,r,base){
        const ref=letra(i)+r
        if(r>3 && i===0 && columnas[0]==='Fecha' && /^\d{2}\/\d{2}\/\d{4}$/.test(v)){
            const [d,m,y]=v.split('/').map(Number)
            return '<c r="'+ref+'" s="'+(base+2)+'"><v>'+(Date.UTC(y,m-1,d)/86400000+25569)+'</v></c>'
        }
        if(Number.isFinite(v))return '<c r="'+ref+'" s="'+(base+(importes.includes(i)?1:3))+'"><v>'+v+'</v></c>'
        return '<c r="'+ref+'" t="inlineStr" s="'+base+'"><is><t xml:space="preserve">'+escapar(v)+'</t></is></c>'
    }
    const datos=[['Tienda Yoly   ·   '+titulo],[periodo],columnas,...filas]
    let filasXML=datos.map((fila,j)=>'<row r="'+(j+1)+'" ht="'+(j===0?34:j<3?26:21)+'" customHeight="1">'+fila.map((v,i)=>celda(v,i,j+1,j<3?j+1:4+4*((j-3)%2))).join('')+'</row>').join('')
    filasXML+='<row r="'+(fin+1)+'" ht="28" customHeight="1">'+columnas.map((c,i)=>{
        if(!i)return celda('Total visible',0,fin+1,12)
        if(!filas.length||!filas.every(f=>Number.isFinite(f[i])))return celda('',i,fin+1,12)
        const col=letra(i),suma=filas.reduce((s,f)=>s+Math.round(f[i]*100),0)/100
        return '<c r="'+col+(fin+1)+'" s="'+(importes.includes(i)?13:15)+'"><f>SUBTOTAL(109,'+col+'4:'+col+fin+')</f><v>'+suma+'</v></c>'
    }).join('')+'</row>'
    const anchos=columnas.map((c,i)=>{
        const ancho=filas.reduce((a,f)=>Math.max(a,String(f[i]).length+5),Math.max(20,c.length+8))
        return '<col min="'+(i+1)+'" max="'+(i+1)+'" width="'+Math.min(55,ancho)+'" customWidth="1"/>'
    }).join('')
    return zip({
        '[Content_Types].xml':'<Types xmlns="'+ns+'package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="'+tipo+'sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="'+tipo+'worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="'+tipo+'styles+xml"/></Types>',
        '_rels/.rels':enlaces(vinculo('officeDocument','xl/workbook.xml')),
        'xl/workbook.xml':'<workbook xmlns="'+hoja+'" xmlns:r="'+rel+'"><sheets><sheet name="Reporte" sheetId="1" r:id="rworksheet"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels':enlaces(vinculo('worksheet','worksheets/sheet1.xml')+vinculo('styles','styles.xml')),
        'xl/styles.xml':styles,
        'xl/worksheets/sheet1.xml':'<worksheet xmlns="'+hoja+'"><sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>'+anchos+'</cols><sheetData>'+filasXML+'</sheetData><autoFilter ref="A3:'+ultima+fin+'"/><mergeCells count="2"><mergeCell ref="A1:'+ultima+'1"/><mergeCell ref="A2:'+ultima+'2"/></mergeCells></worksheet>'
    })
}
