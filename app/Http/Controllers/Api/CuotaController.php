<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cuota;
use App\Models\Pedido;
use Illuminate\Http\Request;

class CuotaController extends Controller
{
    public function crearPlan(Request $request, $id)
    {
        $datos = $request->validate([
            'cuotas' => 'required|array|min:1|max:120',
            'cuotas.*.monto' => ['required','numeric','min:0.01','max:99999999.99','regex:/^\d+(\.\d{1,2})?$/'],
            'cuotas.*.fecha' => 'required|date_format:Y-m-d',
        ]);
        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id, $datos) {
            $pedido = Pedido::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($pedido->cliente()->where('user_id', $request->user()->id)->exists(), 403);
            $saldo = $this->saldoActivo($pedido);
            abort_if($pedido->plan_cliente || $pedido->cuotas()->exists(), 409, 'Este pedido ya tiene cuotas.');
            abort_if($pedido->pagos()->where('estado','pendiente_verificacion')->exists(), 422, 'Esperá la verificación del pago antes de crear el plan.');
            $anticipo = $pedido->tipo_pedido === 'personalizado' ? (int) round($pedido->anticipo_requerido * 100) : 0;
            $base = min($saldo, (int) round($pedido->total * 100) - $anticipo);
            $anterior = now('America/Tegucigalpa')->toDateString();
            $suma = 0;
            foreach (array_values($datos['cuotas']) as $i => $fila) {
                abort_if($fila['fecha'] < $anterior || ($i && $fila['fecha'] === $anterior), 422, 'Usá fechas desde hoy, en orden y sin repetir.');
                $anterior = $fila['fecha'];
                $suma += (int) round($fila['monto'] * 100);
                $pedido->cuotas()->create([
                    'numero_cuota' => $i+1, 'monto' => $fila['monto'],
                    'fecha_vencimiento' => $anterior, 'estado' => 'pendiente',
                ]);
            }
            abort_if($suma !== $base, 422, 'La suma debe coincidir con el saldo a distribuir. Actualizá el pedido.');
            $pedido->plan_cliente = true;
            $pedido->save();
            return response()->json(['message'=>'Plan guardado.'], 201);
        });
    }

    public function recordar(Request $request, $id)
    {
        abort_unless($request->user()->role === 'admin', 403);
        return \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $pedido = Pedido::whereKey($id)->lockForUpdate()->firstOrFail();
            $saldo = $this->saldoActivo($pedido);
            $pendiente = $pedido->pagos()->where('estado','pendiente_verificacion')->sum('monto');
            abort_if($saldo <= (int) round($pendiente * 100), 422, 'El saldo ya está en revisión.');
            $pedido->recordatorio_pago = now('America/Tegucigalpa')->toDateTimeString();
            $pedido->save();
            return response()->json(['message'=>'Aviso publicado en Mis pedidos.']);
        });
    }

    private function saldoActivo(Pedido $pedido): int
    {
        abort_if(($pedido->estado === 'entregado' && $pedido->tipo_pedido !== 'normal') || in_array($pedido->estado, ['cancelado','pendiente_cotizacion','cotizacion_enviada','cotizacion_rechazada'], true), 422, 'Este pedido no admite abonos.');
        $pagado = $pedido->pagos()->where('estado','confirmado')->sum('monto');
        $saldo = (int) round($pedido->total * 100) - (int) round($pagado * 100);
        abort_if($saldo <= 0, 422, 'No hay saldo pendiente.');
        return $saldo;
    }

    // LISTAR CUOTAS
    public function index(Request $request)
    {
        $usuario = $request->user();

        if (!$usuario) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $cuotas = Cuota::with('pedido')
            ->when($usuario->role !== 'admin', function ($query) use ($usuario) {
                $query->whereHas('pedido.cliente', function ($q) use ($usuario) {
                    $q->where('user_id', $usuario->id);
                });
            })
            ->get();

        return response()->json($cuotas);
    }

    // MOSTRAR CUOTA
    public function show(Request $request, $id)
    {
        $cuota = Cuota::with('pedido', 'pagos')->findOrFail($id);

        if (!$this->puedeVer($request, $cuota->pedido)) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        return response()->json($cuota);
    }

    // CREAR CUOTA (ADMIN)
    public function store(Request $request)
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $datos = $request->validate([
            'pedido_id' => 'required|exists:pedidos,id',
            'numero_cuota' => 'required|integer|min:1',
            'monto' => 'required|numeric|min:0.01',
            'fecha_vencimiento' => 'required|date',
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($datos) {
        $pedido = Pedido::whereKey($datos['pedido_id'])->lockForUpdate()->firstOrFail();
        abort_if($pedido->plan_cliente, 422, 'El plan de la clienta ya está definido.');

        $totalCuotas = $pedido->cuotas()->sum('monto');

        if (($totalCuotas + $datos['monto']) > $pedido->total) {
            return response()->json([
                'message' => 'El total de las cuotas no puede superar el total del pedido.'
            ], 422);
        }

        $cuota = Cuota::create($datos);

        return response()->json([
            'message' => 'Cuota creada correctamente.',
            'cuota' => $cuota
        ], 201);
        });
    }

    // ACTUALIZAR CUOTA (ADMIN)
    public function update(Request $request, $id)
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $cuota = Cuota::findOrFail($id);
        abort_if($cuota->pedido->plan_cliente, 422, 'El plan de la clienta ya está definido.');

        if ($cuota->pagos()->exists()) {
            return response()->json([
                'message' => 'No se puede modificar una cuota que ya tiene pagos registrados.'
            ], 422);
        }

        $datos = $request->validate([
            'monto' => 'sometimes|required|numeric|min:0.01',
            'fecha_vencimiento' => 'sometimes|required|date',
        ]);

        $nuevoMonto = $datos['monto'] ?? $cuota->monto;
        $otrasCuotas = $cuota->pedido->cuotas()
            ->where('id', '!=', $cuota->id)
            ->sum('monto');

        if (($otrasCuotas + $nuevoMonto) > $cuota->pedido->total) {
            return response()->json([
                'message' => 'El total de las cuotas no puede superar el total del pedido.'
            ], 422);
        }

        $cuota->update($datos);

        return response()->json([
            'message' => 'Cuota actualizada correctamente.',
            'cuota' => $cuota
        ]);
    }

    // ELIMINAR CUOTA (ADMIN)
    public function destroy(Request $request, $id)
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $cuota = Cuota::findOrFail($id);
        abort_if($cuota->pedido->plan_cliente, 422, 'El plan de la clienta ya está definido.');

        if ($cuota->pagos()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una cuota que tiene pagos registrados.'
            ], 422);
        }

        $cuota->delete();

        return response()->json([
            'message' => 'Cuota eliminada correctamente.'
        ]);
    }

    private function puedeVer(Request $request, Pedido $pedido): bool
    {
        $usuario = $request->user();

        if (!$usuario) {
            return false;
        }

        if ($usuario->role === 'admin') {
            return true;
        }

        return $pedido->cliente()
            ->where('user_id', $usuario->id)
            ->exists();
    }
}