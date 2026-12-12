<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CarritoClienteController extends Controller
{
    private function cliente(Request $request): int
    {
        abort_unless($request->user()?->role === 'cliente', 403);
        return (int) $request->user()->id;
    }

    private function tabla(int $id)
    {
        return DB::table('carritos_cliente')->where('user_id', $id);
    }

    private function lineas(array $items): array
    {
        $resultado = [];
        foreach ($items as $item) {
            $resultado[] = ['id'=>(int)$item['id'], 'unidades'=>(int)$item['unidades']];
        }
        return $resultado;
    }

    private function productos(array $lineas, bool $bloquear = false): array
    {
        $consulta = Producto::with(['categoria','imagenes'])
            ->whereIn('id',array_column($lineas,'id'))->orderBy('id');
        if ($bloquear) $consulta->lockForUpdate();
        $productos = $consulta->get()->keyBy('id');
        $items = [];
        foreach ($lineas as $linea) {
            $p = $productos->get($linea['id']);
            if (!$p || $p->estado !== 'disponible' || $p->cantidad < 1 ||
                ($p->categoria && !$p->categoria->estado)) continue;
            $items[] = [
                'id'=>(int)$p->id, 'nombre'=>$p->nombre, 'precio'=>$p->precio,
                'cantidad'=>$p->cantidad, 'unidades'=>min($p->cantidad,$linea['unidades']),
                'imagenes'=>$p->imagenes->map->only(['ruta_imagen','es_principal'])->values(),
            ];
        }
        return $items;
    }

    public function ver(Request $request)
    {
        $fila = $this->tabla($this->cliente($request))->first();
        $lineas = json_decode($fila->lineas ?? '[]', true, 512, JSON_THROW_ON_ERROR);
        $items = $this->productos($lineas);
        return response()->json(['version'=>(int)($fila->version ?? 0),
            'items'=>$items,'ajustado'=>$this->lineas($items)!==$lineas])
            ->header('Cache-Control','private, no-store');
    }

    private function bloquear(int $id, int $version): void
    {
        User::whereKey($id)->lockForUpdate()->firstOrFail();
        $actual = $this->tabla($id)->lockForUpdate()->first();
        abort_if((int)($actual->version ?? 0) !== $version,409,'El carrito cambió en otro dispositivo. Revisá la lista actualizada.');
    }

    private function escribir(int $id, int $version, array $lineas): void
    {
        $valores = ['version'=>$version+1,'updated_at'=>now(),
            'lineas'=>json_encode($lineas,JSON_THROW_ON_ERROR)];
        if ($version === 0) {
            DB::table('carritos_cliente')->insert($valores+['user_id'=>$id,'created_at'=>now()]);
        } else {
            $this->tabla($id)->update($valores);
        }
    }

    private function validar(Request $request, bool $compra = false): array
    {
        $reglas = [
            'version'=>'required|integer|min:0',
            'items'=>($compra?'required':'present').'|array|max:500',
            'items.*.id'=>'required|integer|min:1|distinct',
            'items.*.unidades'=>'required|integer|min:1|max:2147483647',
        ];
        if ($compra) $reglas['items.*.centavos']='required|integer|min:0';
        return $request->validate($reglas);
    }

    public function guardar(Request $request)
    {
        $id = $this->cliente($request);
        $datos = $this->validar($request);
        return DB::transaction(function () use ($datos,$id) {
            $version = (int)$datos['version'];
            $this->bloquear($id,$version);
            $lineas = $this->lineas($datos['items']);
            $items = $this->productos($lineas,true);
            $ajuste = $this->lineas($items)!==$lineas;
            $this->escribir($id,$version,$this->lineas($items));
            return response()->json(['version'=>$version+1,'items'=>$items,'ajustado'=>$ajuste]);
        });
    }

    public function confirmar(Request $request, PedidoController $pedidos)
    {
        $id = $this->cliente($request);
        $datos = $this->validar($request,true);
        return DB::transaction(function () use ($id,$request,$datos,$pedidos) {
            $version = (int)$datos['version'];
            $this->bloquear($id,$version);
            $fila = $this->tabla($id)->first();
            $guardado = json_decode($fila->lineas ?? '[]',true,512,JSON_THROW_ON_ERROR);
            $items = $this->productos($guardado,true);
            $mensaje = 'Cambiaron los precios o las existencias. Revisá el carrito antes de confirmar.';
            abort_if($this->lineas($items)!==$this->lineas($datos['items']),409,$mensaje);
            $detalles = [];
            $recibidos = array_values($datos['items']);
            foreach ($items as $i=>$item) {
                abort_if((int)round((float)$item['precio']*100)!==(int)$recibidos[$i]['centavos'],409,$mensaje);
                $detalles[] = ['producto_id'=>$item['id'],'cantidad'=>$item['unidades']];
            }
            $request->replace(['tipo_pedido'=>'normal','detalles'=>$detalles]);
            $respuesta = $pedidos->store($request);
            abort_unless($respuesta->getStatusCode()===201,422,'No se pudo registrar el pedido.');
            $this->escribir($id,$version,[]);
            return $respuesta;
        });
    }
}
