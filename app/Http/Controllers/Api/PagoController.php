<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Cuota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PagoController extends Controller
{
    // LISTAR PAGOS
    public function index(Request $request)
    {
        $usuario = $request->user();

        if (!$usuario) {
            return response()->json([
                'message' => 'No autenticado.'
            ], 401);
        }

        $pagos = Pago::with(['pedido', 'cuota', 'usuario:id,name,role'])
            ->when($usuario->role !== 'admin', function ($query) use ($usuario) {
                $query->whereHas('pedido.cliente', function ($q) use ($usuario) {
                    $q->where('user_id', $usuario->id);
                });
            })
            ->latest()
            ->get();

        return response()->json($pagos);
    }

    // MOSTRAR PAGO
    public function show(Request $request, $id)
    {
        $pago = Pago::with(['pedido', 'cuota', 'usuario:id,name,role'])
            ->findOrFail($id);

        if (!$this->puedeVer($request, $pago->pedido)) {
            return response()->json([
                'message' => 'No autorizado.'
            ], 403);
        }

        if ($request->boolean('recibo')) {
            abort_unless($pago->estado === 'confirmado', 422, 'Solo hay recibos para pagos confirmados.');
            $registro = DB::table('recibos_yoly')->where('pago_id', $pago->id)->value('datos');
            $datos = $registro === null
                ? $this->datosRecibo($pago->pedido, $pago, null)
                : json_decode($registro, true, 512, JSON_THROW_ON_ERROR);
            return response()->json(['recibo' => $datos])->header('Cache-Control', 'private, no-store');
        }

        return response()->json($pago);
    }

    private function datosRecibo(Pedido $pedido, Pago $pago, ?int $anterior): array
    {
        $cliente = $pedido->cliente;
        $monto = $this->centavos($pago->monto);
        $total = $this->centavos($pedido->total);
        return [
            'numero' => 'CP-' . str_pad((string) $pago->id, 6, '0', STR_PAD_LEFT),
            'pedido' => $pedido->id,
            'codigo' => $pedido->codigo_seguimiento,
            'cliente' => trim(($cliente?->nombre ?? '') . ' ' . ($cliente?->apellido ?? '')),
            'fecha' => substr((string) $pago->getRawOriginal('fecha_pago'), 0, 10),
            'confirmacion' => $anterior === null ? null : now('America/Tegucigalpa')->format('d/m/Y H:i'),
            'metodo' => $pago->metodo_pago === 'efectivo' ? 'Efectivo' : 'Transferencia bancaria',
            'productos' => $pedido->detalles()->orderBy('id')->get()->map(fn ($d) =>
                $d->cantidad . ' x ' . $d->nombre_producto
            )->values()->all(),
            'monto' => $monto,
            'total' => $anterior === null ? null : $total,
            'anterior' => $anterior,
            'saldo' => $anterior === null ? null : $total - $anterior - $monto,
        ];
    }

    // REGISTRAR PAGO
    public function store(Request $request)
    {
        $usuario = $request->user();

        if (!$usuario) {
            return response()->json([
                'message' => 'Debe iniciar sesión para registrar un pago.'
            ], 401);
        }

        // VALIDAR LOS DATOS DEL PAGO
        $datos = $request->validate([
            'pedido_id' => 'required|exists:pedidos,id',
            'cuota_id' => 'nullable|exists:cuotas,id',
            'monto' => 'required|numeric|min:0.01|decimal:0,2',
            'metodo_pago' => 'required|in:transferencia,efectivo',
            'fecha_pago' => 'required|date|before_or_equal:today',
            'referencia' => 'nullable|string|max:255',
            'comprobante_archivo' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'pedido_id.required' => 'Debe seleccionar un pedido.',
            'pedido_id.exists' => 'El pedido seleccionado no existe.',
            'cuota_id.exists' => 'La cuota seleccionada no existe.',
            'monto.required' => 'Debe ingresar el monto del pago.',
            'monto.numeric' => 'El monto debe ser numérico.',
            'monto.min' => 'El monto debe ser mayor que cero.',
            'monto.decimal' => 'El monto debe tener como máximo dos decimales.',
            'metodo_pago.required' => 'Debe seleccionar un método de pago.',
            'metodo_pago.in' => 'El método de pago no es válido.',
            'fecha_pago.required' => 'Debe ingresar la fecha del pago.',
            'fecha_pago.date' => 'La fecha del pago no es válida.',
            'fecha_pago.before_or_equal' => 'La fecha del pago no puede ser futura.',
            'referencia.max' => 'La referencia no puede superar los 255 caracteres.',
            'comprobante_archivo.file' => 'Debe adjuntar un archivo válido.',
            'comprobante_archivo.mimes' => 'El comprobante debe ser JPG, PNG o PDF.',
            'comprobante_archivo.max' => 'El comprobante no puede superar los 5 MB.',
        ]);

        $pedido = Pedido::findOrFail($datos['pedido_id']);

        // VERIFICAR PERMISOS DEL USUARIO
        if (!$this->puedeVer($request, $pedido)) {
            return response()->json([
                'message' => 'No autorizado.'
            ], 403);
        }

        // SOLO LA ADMINISTRADORA PUEDE REGISTRAR EFECTIVO
        if (
            $usuario->role !== 'admin' &&
            $datos['metodo_pago'] === 'efectivo'
        ) {
            return response()->json([
                'message' => 'Los pagos en efectivo deben ser registrados por la administradora.'
            ], 403);
        }

        // COMPROBANTE OBLIGATORIO PARA TRANSFERENCIAS DEL CLIENTE
        if (
            $usuario->role !== 'admin' &&
            $datos['metodo_pago'] === 'transferencia' &&
            !$request->hasFile('comprobante_archivo')
        ) {
            return response()->json([
                'message' => 'Debe adjuntar el comprobante de la transferencia.',
                'errors' => [
                    'comprobante_archivo' => [
                        'El comprobante de pago es obligatorio.'
                    ]
                ]
            ], 422);
        }

        $comprobante = null;

        try {
            return DB::transaction(function () use ($request, $datos, $usuario, &$comprobante) {
                $pedido = Pedido::whereKey($datos['pedido_id'])->lockForUpdate()->firstOrFail();

                if (!$this->puedeVer($request, $pedido)) {
                    return response()->json(['message' => 'No autorizado.'], 403);
                }
                // IMPEDIR PAGOS EN PEDIDOS CANCELADOS
                if ($pedido->estado === 'cancelado') {
                    return response()->json([
                        'message' => 'No se pueden registrar pagos para un pedido cancelado.'
                    ], 422);
                }

            // IMPEDIR PAGOS DE COTIZACIONES NO ACEPTADAS
            if (
                $pedido->tipo_pedido === 'personalizado' &&
                in_array($pedido->estado, [
                    'pendiente_cotizacion',
                    'cotizacion_enviada',
                    'cotizacion_rechazada'
                ], true)
            ) {
                return response()->json([
                    'message' => 'No se pueden registrar pagos hasta que el cliente acepte la cotización.'
                ], 422);
            }

                if ($pedido->plan_cliente && !empty($datos['cuota_id'])) {
                    return response()->json(['message'=>'El plan distribuye los abonos automáticamente.'],422);
                }
                // VALIDAR LA CUOTA DEL PEDIDO
                if (!empty($datos['cuota_id'])) {

                    $cuota = Cuota::whereKey($datos['cuota_id'])->lockForUpdate()->firstOrFail();

                    if ($cuota->pedido_id != $pedido->id) {
                        return response()->json([
                            'message' => 'La cuota no pertenece a este pedido.'
                        ], 422);
                    }

                    $pagosCuota = $cuota->pagos()
                        ->whereIn('estado', [
                            'confirmado',
                            'pendiente_verificacion'
                        ])
                        ->sum('monto');

                    if ($this->centavos($pagosCuota) + $this->centavos($datos['monto']) > $this->centavos($cuota->monto)) {
                        return response()->json([
                            'message' => 'El monto supera el saldo de la cuota.'
                        ], 422);
                    }
                }

                // VALIDAR EL SALDO DISPONIBLE DEL PEDIDO
                $pagosPedido = $pedido->pagos()
                    ->whereIn('estado', [
                        'confirmado',
                        'pendiente_verificacion'
                    ])
                    ->sum('monto');

                if ($this->centavos($pagosPedido) + $this->centavos($datos['monto']) > $this->centavos($pedido->total)) {
                    return response()->json([
                        'message' => 'El monto supera el saldo del pedido.'
                    ], 422);
                }

                // GUARDAR EL COMPROBANTE EN ALMACENAMIENTO PRIVADO


                if ($request->hasFile('comprobante_archivo')) {

                    $comprobante = $request->file('comprobante_archivo')
                        ->store('comprobantes', 'local');

                    if (!$comprobante) {
                        return response()->json([
                            'message' => 'No se pudo guardar el comprobante.'
                        ], 500);
                    }
                }

                // REGISTRAR EL PAGO
                $pago = Pago::create([
                    'pedido_id' => $pedido->id,
                    'cuota_id' => $datos['cuota_id'] ?? null,
                    'usuario_id' => $usuario->id,
                    'monto' => $datos['monto'],
                    'metodo_pago' => $datos['metodo_pago'],
                    'fecha_pago' => $datos['fecha_pago'],
                    'referencia' => $datos['referencia'] ?? null,
                    'comprobante' => $comprobante,
                    'estado' => 'pendiente_verificacion',
                ]);

                return response()->json([
                    'message' => 'Pago registrado y pendiente de verificación.',
                    'pago' => $pago
                ], 201);
            });
        } catch (\Throwable $e) {
            if ($comprobante) {
                Storage::disk('local')->delete($comprobante);
            }
            throw $e;
        }
    }

// CONFIRMAR PAGO (ADMIN)
public function confirmar(Request $request, $id)
{
    if ($request->user()?->role !== 'admin') {
        return response()->json([
            'message' => 'No autorizado.'
        ], 403);
    }

    $pedidoId = Pago::findOrFail($id)->pedido_id;

    return DB::transaction(function () use ($id, $pedidoId) {

        // BLOQUEAR PEDIDO Y PAGO
        $pedido = Pedido::whereKey($pedidoId)
            ->lockForUpdate()
            ->firstOrFail();

        $pago = Pago::where('pedido_id', $pedidoId)
            ->lockForUpdate()
            ->findOrFail($id);

        // VERIFICAR ESTADO DEL PAGO
        if ($pago->estado !== 'pendiente_verificacion') {
            return response()->json([
                'message' => 'Este pago ya fue procesado.'
            ], 422);
        }

        // IMPEDIR PAGOS DE PEDIDOS CANCELADOS
        if ($pedido->estado === 'cancelado') {
            return response()->json([
                'message' => 'No se pueden confirmar pagos de un pedido cancelado.'
            ], 422);
        }

        // IMPEDIR PAGOS DE COTIZACIONES NO ACEPTADAS
        if (
            $pedido->tipo_pedido === 'personalizado' &&
            in_array($pedido->estado, [
                'pendiente_cotizacion',
                'cotizacion_enviada',
                'cotizacion_rechazada'
            ], true)
        ) {
            return response()->json([
                'message' => 'No se pueden confirmar pagos de una cotización que no ha sido aceptada.'
            ], 422);
        }

        // VALIDAR SALDO DEL PEDIDO
        $total = $pedido->pagos()
            ->where('estado', 'confirmado')
            ->sum('monto');

        if (
            $this->centavos($total) +
            $this->centavos($pago->monto) >
            $this->centavos($pedido->total)
        ) {
            return response()->json([
                'message' => 'El monto supera el saldo del pedido.'
            ], 422);
        }

        // VALIDAR CUOTA
        $cuota = null;

        if ($pago->cuota_id) {

            $cuota = Cuota::whereKey($pago->cuota_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cuota->pedido_id != $pedido->id) {
                return response()->json([
                    'message' => 'La cuota no pertenece a este pedido.'
                ], 422);
            }

            $totalCuota = $cuota->pagos()
                ->where('estado', 'confirmado')
                ->sum('monto');

            if (
                $this->centavos($totalCuota) +
                $this->centavos($pago->monto) >
                $this->centavos($cuota->monto)
            ) {
                return response()->json([
                    'message' => 'El monto supera el saldo de la cuota.'
                ], 422);
            }
        }

        // CONFIRMAR PAGO
        $pago->estado = 'confirmado';
        $pago->saveOrFail();

        // El pedido sigue bloqueado dentro de la transacción de confirmación.
        DB::table('recibos_yoly')->insert([
            'pago_id' => $pago->id,
            'datos' => json_encode(
                $this->datosRecibo($pedido, $pago, $this->centavos($total)),
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            ),
        ]);

        // ACTUALIZAR ESTADO DE LA CUOTA
        if ($cuota) {

            $totalPagado = $cuota->pagos()
                ->where('estado', 'confirmado')
                ->sum('monto');

            $cuota->estado =
                $this->centavos($totalPagado) >=
                $this->centavos($cuota->monto)
                    ? 'pagada'
                    : 'parcial';

            $cuota->save();
        }

        // CALCULAR TOTAL PAGADO DEL PEDIDO
        $totalPagadoPedido = $pedido->pagos()
            ->where('estado', 'confirmado')
            ->sum('monto');

        if ($pedido->plan_cliente) {
            $cuotas = $pedido->cuotas()->orderBy('numero_cuota')->lockForUpdate()->get();
            $saldo = max(0, $this->centavos($pedido->total) - $this->centavos($totalPagadoPedido));
            $resto = max(0, $cuotas->sum(fn ($c) => $this->centavos($c->monto)) - $saldo);
            foreach ($cuotas as $fila) {
                $monto = $this->centavos($fila->monto);
                $fila->estado = $resto >= $monto ? 'pagada' : ($resto > 0 ? 'parcial' : 'pendiente');
                $resto = max(0, $resto - $monto);
                $fila->save();
            }
        }
        if ($pedido->recordatorio_pago) {
            $pedido->recordatorio_pago = null;
            $pedido->save();
        }

        // ACTUALIZAR ESTADO DEL PEDIDO NORMAL
        if (
            $pedido->estado === 'pendiente_pago' &&
            $pedido->tipo_pedido === 'normal' &&
            $this->centavos($pedido->total) > 0 &&
            $this->centavos($totalPagadoPedido) >=
            $this->centavos($pedido->total)
        ) {
            $pedido->estado = 'pago_completado';
            $pedido->save();

        // ACTUALIZAR ANTICIPO DEL PEDIDO PERSONALIZADO
        } elseif (
            $pedido->tipo_pedido === 'personalizado' &&
            $this->centavos($pedido->anticipo_requerido) > 0 &&
            $this->centavos($totalPagadoPedido) >=
            $this->centavos($pedido->anticipo_requerido) &&
            $pedido->estado === 'pendiente_pago'
        ) {
            $pedido->estado = 'anticipo_recibido';
            $pedido->save();
        }

        return response()->json([
            'message' => 'Pago confirmado correctamente.',
            'pago' => $pago->fresh(),
            'total_pagado_pedido' => $totalPagadoPedido,
            'pedido' => $pedido->fresh(),
        ]);
    });
}




// RECHAZAR PAGO (ADMIN)
public function rechazar(Request $request, $id)
{
    // VERIFICAR PERMISOS
    if ($request->user()?->role !== 'admin') {
        return response()->json([
            'message' => 'No autorizado.'
        ], 403);
    }

    $datos = $request->validate([
        'motivo_rechazo' => ['required', 'string', 'max:500', 'regex:/\S/u'],
    ], [
        'motivo_rechazo.required' => 'Indicá por qué rechazás el pago.',
        'motivo_rechazo.regex' => 'El motivo no puede contener solo espacios.',
        'motivo_rechazo.max' => 'El motivo admite hasta 500 caracteres.',
    ]);

    $pedidoId = Pago::findOrFail($id)->pedido_id;

    return DB::transaction(function () use ($id, $pedidoId, $datos) {

        $pedido = Pedido::whereKey($pedidoId)
            ->lockForUpdate()
            ->firstOrFail();

        $pago = Pago::where('pedido_id', $pedidoId)
            ->lockForUpdate()
            ->findOrFail($id);

        // VERIFICAR ESTADO DEL PAGO
        if ($pago->estado !== 'pendiente_verificacion') {
            return response()->json([
                'message' => 'Este pago ya fue procesado.'
            ], 422);
        }

        // RECHAZAR EL PAGO
        $pago->estado = 'rechazado';
        $pago->motivo_rechazo = trim($datos['motivo_rechazo']);
        $pago->save();

        // CALCULAR PAGOS CONFIRMADOS
        $totalPagado = Pago::where('pedido_id', $pedidoId)
            ->where('estado', 'confirmado')
            ->sum('monto');

        // CALCULAR PAGOS PENDIENTES
        $pendienteVerificacion = Pago::where('pedido_id', $pedidoId)
            ->where('estado', 'pendiente_verificacion')
            ->sum('monto');

        // CALCULAR SALDO PENDIENTE
        $saldoPendiente = max(
            0,
            round($pedido->total - $totalPagado, 2)
        );

        // CALCULAR MONTO DISPONIBLE
        $disponibleRegistrar = max(
            0,
            round($saldoPendiente - $pendienteVerificacion, 2)
        );

        return response()->json([
            'message' => 'Pago rechazado correctamente.',
            'pago' => $pago->fresh(),
            'pedido' => $pedido->fresh(),
            'finanzas' => [
                'total' => (float) $pedido->total,
                'total_pagado' => (float) $totalPagado,
                'saldo_pendiente' => $saldoPendiente,
                'pendiente_verificacion' => (float) $pendienteVerificacion,
                'disponible_para_registrar' => $disponibleRegistrar,
            ]
        ], 200);
    });
}


    // Comparar montos en centavos para evitar diferencias de redondeo.
    private function centavos($monto): int
    {
        return (int) round((float) $monto * 100);
    }
    

    // DESCARGAR COMPROBANTE DE PAGO
    public function descargarComprobante(Request $request, $id)
    {
        $pago = Pago::with('pedido')->findOrFail($id);

        // VERIFICAR PERMISOS
        if (!$this->puedeVer($request, $pago->pedido)) {
            return response()->json([
                'message' => 'No autorizado.'
            ], 403);
        }

        // VERIFICAR QUE EXISTA EL COMPROBANTE
        if (
            !$pago->comprobante ||
            !Storage::disk('local')->exists($pago->comprobante)
        ) {
            return response()->json([
                'message' => 'Comprobante no encontrado.'
            ], 404);
        }

        // DESCARGAR EL ARCHIVO DE MANERA SEGURA
        return Storage::disk('local')->download(
            $pago->comprobante,
            null,
            ['Cache-Control' => 'private, no-store']
        );
    }

    // VERIFICAR SI EL USUARIO PUEDE CONSULTAR EL PEDIDO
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