<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class DatosNegocioController extends Controller
{
    private function leer(bool $admin = false)
    {
        $fila = DB::table('datos_negocio')->where('id',1)->firstOrFail();
        $datos = json_decode($fila->datos,true,512,JSON_THROW_ON_ERROR);
        if (!$admin) {
            $datos = Arr::only($datos,['nombre','eslogan','telefono','whatsapp','correo','direccion','horario']);
        }
        $datos['version'] = $fila->version;
        $datos['logo'] = $fila->logo ? '/api/negocio/logo?v='.$fila->version : '/imagenes/logo-yoly.png';
        return response()->json($datos)->header('Cache-Control','private, no-store');
    }

    public function publico()
    {
        return $this->leer();
    }

    public function logo()
    {
        $logo = DB::table('datos_negocio')->where('id',1)->value('logo');
        if (!$logo) return redirect('/imagenes/logo-yoly.png');
        return response(base64_decode($logo),200,[
            'Content-Type'=>'image/png','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'public, max-age=3600'
        ]);
    }

    public function cuentas(Request $request)
    {
        abort_unless($request->user()->role === 'cliente',403);
        $datos = json_decode(DB::table('datos_negocio')->where('id',1)->value('datos'),true,512,JSON_THROW_ON_ERROR);
        return response()->json($datos['cuentas'])->header('Cache-Control','private, no-store');
    }

    public function ver(Request $request)
    {
        abort_unless($request->user()->role === 'admin',403);
        return $this->leer(true);
    }

    public function guardar(Request $request)
    {
        abort_unless($request->user()->role === 'admin',403);
        $v = $request->validate([
            'version'=>'required|integer|min:1',
            'nombre'=>'required|string|max:60',
            'eslogan'=>'nullable|string|max:120',
            'telefono'=>['nullable','string','regex:/^[+0-9() .-]{7,25}$/'],
            'whatsapp'=>['nullable','string','regex:/^[1-9][0-9]{7,14}$/'],
            'correo'=>'nullable|email|max:150',
            'direccion'=>'nullable|string|max:300',
            'horario'=>'nullable|string|max:300',
            'cuentas'=>'present|array|max:10',
            'cuentas.*'=>'array:banco,titular,tipo,numero',
            'cuentas.*.banco'=>'required|string|max:80',
            'cuentas.*.titular'=>'required|string|max:120',
            'cuentas.*.tipo'=>'required|in:Ahorro,Cheques,Corriente',
            'cuentas.*.numero'=>['required','string','distinct','regex:/^[0-9][0-9 -]{3,33}$/'],
            'imagen'=>'nullable|string|max:1400000',
            'restaurar'=>'required|boolean',
        ],['whatsapp.regex'=>'Ingresá WhatsApp con código de país, solo números.',
            'cuentas.*.numero.regex'=>'Revisá el número de cuenta.',
            'cuentas.*.numero.distinct'=>'Hay números de cuenta repetidos.',
            'correo.email'=>'Revisá el correo electrónico.']);
        $cambios = ['datos'=>json_encode(Arr::except($v,['imagen','restaurar','version']),JSON_THROW_ON_ERROR),
                    'version'=>(int)$v['version']+1];
        if ($v['restaurar']) {
            $cambios['logo']=null;
        } elseif (!empty($v['imagen'])) {
            $bin = base64_decode($v['imagen'],true);
            $info = $bin ? @getimagesizefromstring($bin) : false;
            if (!$info || $info[2] !== IMAGETYPE_PNG || $info[0]>1600 || $info[1]>1600 || strlen($bin)>1048576) {
                throw ValidationException::withMessages(['imagen'=>'Usá un logo PNG de hasta 1 MB y 1600 × 1600 px.']);
            }
            $cambios['logo']=base64_encode($bin);
        }
        $ok=DB::table('datos_negocio')->where('id',1)->where('version',$v['version'])->update($cambios);
        abort_unless($ok,409,'Otra persona modificó la configuración. Recargá la página antes de guardar.');
        return $this->leer(true);
    }
}
