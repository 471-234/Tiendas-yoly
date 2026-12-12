<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Producto;
use Illuminate\Support\Facades\Storage;
use App\Models\DetallePedido;

class PedidoController extends Controller
{
    // LISTAR PEDIDOS
    public function index(Request $request)
    {
        $usuario = $request->user();

        if (!$usuario) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $pedidos = Pedido::with(['cliente', 'detalles', 'cuotas', 'pagos'])
            ->when($usuario->role !== 'admin', function ($query) use ($usuario) {
                $query->whereHas('cliente', function ($q) use ($usuario) {
                    $q->where('user_id', $usuario->id);
                });
            })
            ->latest()
            ->get();

        return response()->json($pedidos);
    }

    // MOSTRAR UN PEDIDO
    public function show(Request $request, $id)
    {
        $pedido = Pedido::with([
            'cliente',
            'detalles',
            'cuotas',
            'pagos'
        ])->findOrFail($id);

        if (!$this->puedeVer($request, $pedido)) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        return response()->json($pedido);
    }

    // CREAR PEDIDO
public function store(Request $request)
{
    $usuario = $request->user('sanctum');

    $datos = $request->validate([
        'tipo_pedido' => 'required|in:normal,personalizado',
        'cliente_id' => 'nullable|exists:clientes,id',
        'cliente' => 'nullable|array',
        'cliente.nombre' => 'nullable|string|max:255',
        'cliente.apellido' => 'nullable|string|max:255',
        'cliente.telefono' => 'nullable|string|max:30',
        'cliente.email' => 'nullable|email|max:255',
        'cliente.direccion' => 'nullable|string',

        'detalles' => 'required|array|min:1',
        'detalles.*.producto_id' => 'exclude_unless:tipo_pedido,normal|required|integer|distinct|exists:productos,id',
        'detalles.*.nombre_producto' => 'exclude_unless:tipo_pedido,personalizado|required|string|max:255',
        'detalles.*.descripcion' => 'exclude_unless:tipo_pedido,personalizado|required|string|max:3000',
        'detalles.*.enlace_referencia' => 'exclude_unless:tipo_pedido,personalizado|nullable|url:http,https|max:2000',
        'detalles.*.referencia_imagen' => 'exclude_unless:tipo_pedido,personalizado|nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        'detalles.*.cantidad' => 'required|integer|min:1',
    ]);

    return DB::transaction(function () use ($request, $usuario, $datos) {

        // CLIENTE REGISTRADO
        if ($usuario && $usuario->role !== 'admin') {

            $cliente = Cliente::where(
                'user_id', $usuario->id
            )->first();

            if (!$cliente) {
                throw ValidationException::withMessages([
                    'cliente' => 'No se encontró el perfil del cliente.'
                ]);
            }

        // ADMINISTRADOR
        } elseif ($usuario && $usuario->role === 'admin') {

            $request->validate([
                'cliente_id' => 'required|exists:clientes,id'
            ]);

            $cliente = Cliente::findOrFail($datos['cliente_id']);

        // CLIENTE INVITADO
        } else {

            $invitado = $request->validate([
                'cliente.nombre' => 'required|string|max:255',
                'cliente.apellido' => 'required|string|max:255',
                'cliente.telefono' => 'required|string|max:30',
                'cliente.email' => 'nullable|email|max:255',
                'cliente.direccion' => 'required|string',
            ]);

            $cliente = Cliente::create($invitado['cliente']);
        }

        // REGISTRAR PEDIDO
        $pedido = Pedido::create([
            'cliente_id' => $cliente->id,
            'tipo_pedido' => $datos['tipo_pedido'],
            'fecha_pedido' => now(),
            'total' => 0,
            'anticipo_requerido' => 0,
            'estado' => $datos['tipo_pedido'] === 'personalizado' ? 'pendiente_cotizacion' : 'pendiente_pago',
            'codigo_seguimiento' => strtoupper(Str::random(12)),
        ]);

        $total = 0;

        // REGISTRAR PRODUCTOS DEL CATÁLOGO
        if ($datos['tipo_pedido'] === 'normal') {

            // Bloquear en el mismo orden aunque los carritos tengan distinto orden.
            $ids = array_column($datos['detalles'], 'producto_id');
            $productos = Producto::whereIn('id', $ids)->orderBy('id')
                ->lockForUpdate()->get()->keyBy('id');

            foreach ($datos['detalles'] as $item) {

                $producto = $productos->get((int) $item['producto_id']);

                if (
                    !$producto || $producto->estado !== 'disponible' ||
                    $producto->cantidad < $item['cantidad']
                ) {
                    throw ValidationException::withMessages([
                        'detalles' => $producto ? "No hay suficientes existencias de {$producto->nombre}." : 'El producto ya no existe.'
                    ]);
                }

                $subtotal = round(
                    $producto->precio * $item['cantidad'], 2
                );

                $pedido->detalles()->create([
                    'producto_id' => $producto->id,
                    'nombre_producto' => $producto->nombre,
                    'descripcion' => $producto->descripcion,
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $producto->precio,
                    'subtotal' => $subtotal,
                ]);

                $producto->cantidad -= (int) $item['cantidad'];
                if ($producto->cantidad === 0) {
                    $producto->estado = 'agotado';
                }
                $producto->saveOrFail();
                $total += $subtotal;
            }

            $pedido->total = round($total, 2);
            $pedido->inventario_descontado = true;
            $pedido->saveOrFail();
        }

        if ($datos['tipo_pedido'] === 'personalizado') {
            foreach ($datos['detalles'] as $item) {
                $pedido->detalles()->create([
                    'producto_id' => null,
                    'nombre_producto' => $item['nombre_producto'],
                    'descripcion' => $item['descripcion'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => 0,
                    'subtotal' => 0,
                    'enlace_referencia' => $item['enlace_referencia'] ?? null,
                    'referencia_imagen' => isset($item['referencia_imagen'])
                        ? $item['referencia_imagen']->store('referencias-pedidos', 'local')
                        : null,
                ]);
            }
        }

        return response()->json([
            'message' => $datos['tipo_pedido'] === 'personalizado'
                ? 'Solicitud personalizada registrada correctamente.'
                : 'Pedido creado correctamente.',
            'pedido' => $pedido->fresh(['cliente', 'detalles']),
        ], 201);
    });
}




    

// ACTUALIZAR ESTADO DEL PEDIDO (ADMIN)
    public function actualizarEstado(Request $request, $id)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $datos = $request->validate([
            'estado' => 'required|string|in:solicitado_proveedor,recibido_tienda,listo_entrega,entregado',
        ]);

        return DB::transaction(function () use ($datos, $id) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);
            $destino = $datos['estado'];
            $flujo = $pedido->tipo_pedido === 'normal' ? [
                'pendiente_pago' => 'listo_entrega',
                'pago_completado' => 'listo_entrega',
                'listo_entrega' => 'entregado',
            ] : [
                'anticipo_recibido' => 'solicitado_proveedor',
                'solicitado_proveedor' => 'recibido_tienda',
                'recibido_tienda' => 'listo_entrega',
                'listo_entrega' => 'entregado',
            ];

            if (($flujo[$pedido->estado] ?? null) !== $destino) {
                return response()->json([
                    'message' => 'Ese cambio no corresponde al estado actual. Revisá el pedido actualizado.',
                ], 422);
            }

            $total = (int) round((float) $pedido->total * 100);
            $anticipo = (int) round((float) $pedido->anticipo_requerido * 100);
            $pagado = (int) round((float) $pedido->pagos()
                ->where('estado', 'confirmado')->sum('monto') * 100);
            $normal = $pedido->tipo_pedido === 'normal';
            $exigirTotal = $destino === 'entregado';
            $requerido = $normal ? 0 : ($exigirTotal ? $total : max($anticipo, intdiv($total + 1, 2)));
            if ($total <= 0 || (!$normal && $requerido <= 0)) {
                return response()->json(['message' => 'Revisá el total y el anticipo del pedido.'], 422);
            }
            if ($pagado < $requerido) {
                $faltante = number_format(($requerido - $pagado) / 100, 2, '.', ',');
                $concepto = $exigirTotal ? 'pago completo' : 'anticipo';
                return response()->json([
                    'message' => "Faltan L {$faltante} para confirmar el {$concepto}.",
                    'saldo_pendiente' => max(0, $total - $pagado) / 100,
                ], 422);
            }

            $pedido->estado = $destino;
            $pedido->saveOrFail();
            return response()->json([
                'message' => 'Estado actualizado correctamente.',
                'pedido' => $pedido->fresh(),
            ]);
        });
    }

// RESUMEN DE PEDIDOS POR ESTADO
public function resumenEstados(Request $request)
{
    // VERIFICAR PERMISOS DE ADMINISTRADOR
    if ($request->user()?->role !== 'admin') {
        return response()->json([
            'message' => 'No autorizado.'
        ], 403);
    }

    // ESTADOS DISPONIBLES EN EL SISTEMA
    $estados = [
        'pendiente_cotizacion',
        'cotizacion_enviada',
        'cotizacion_rechazada',
        'pendiente_pago',
        'pago_completado',
        'anticipo_recibido',
        'solicitado_proveedor',
        'recibido_tienda',
        'listo_entrega',
        'entregado',
        'cancelado'
    ];

    // CONSULTAR LA CANTIDAD DE PEDIDOS POR ESTADO
    $conteos = Pedido::selectRaw('estado, COUNT(*) as cantidad')
        ->groupBy('estado')
        ->pluck('cantidad', 'estado');

    $resumen = [];

    // MOSTRAR TODOS LOS ESTADOS, INCLUSO SI TIENEN CERO PEDIDOS
    foreach ($estados as $estado) {
        $resumen[$estado] = (int) ($conteos[$estado] ?? 0);
    }

    return response()->json([
        'message' => 'Resumen de pedidos consultado correctamente.',
        'total_pedidos' => (int) $conteos->sum(),
        'resumen' => $resumen
    ], 200);
}

 
     
    // ASIGNAR O ACTUALIZAR FECHA DE ENTREGA (ADMIN)
    public function actualizarFechaEntrega(Request $request, $id)
    {
        // Verificar permisos de administrador
        if ($request->user()?->role !== 'admin') {
            return response()->json([
                'message' => 'No autorizado.'
            ], 403);
        }

        // Buscar el pedido
        $pedido = Pedido::findOrFail($id);

        // Impedir cambios en pedidos finalizados
        if (in_array($pedido->estado, ['entregado', 'cancelado'])) {
            return response()->json([
                'message' => 'No se puede modificar la fecha de entrega de un pedido entregado o cancelado.'
            ], 422);
        }

        // Validar la fecha de entrega
        $datos = $request->validate([
            'fecha_entrega_prevista' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today'
            ],
        ], [
            'fecha_entrega_prevista.required' =>
                'Debe indicar la fecha prevista de entrega.',

            'fecha_entrega_prevista.date_format' =>
                'La fecha debe tener el formato año-mes-día.',

            'fecha_entrega_prevista.after_or_equal' =>
                'La fecha de entrega no puede ser anterior al día actual.',
        ]);

        // Guardar la fecha de entrega
        $pedido->fecha_entrega_prevista =
            $datos['fecha_entrega_prevista'];

        $pedido->save();

        return response()->json([
            'message' => 'Fecha de entrega actualizada correctamente.',
            'pedido' => $pedido
        ], 200);
    }

 



    // CONSULTAR FECHA DE ENTREGA
    public function consultarFechaEntrega($id)
    {
        $pedido = Pedido::select(
            'id',
            'codigo_seguimiento',
            'fecha_entrega_prevista',
            'estado'
        )->findOrFail($id);

        return response()->json($pedido, 200);
    }




    // AGENDA ADMINISTRATIVA
    public function agenda()
    {
        $pedidos = Pedido::with([
            'cliente',
            'cuotas',
            'pagos'
        ])
        ->whereNotIn('estado', ['cancelado', 'entregado'])
        ->orderBy('fecha_entrega_prevista')
        ->get();

        $pagosPendientes = \App\Models\Pago::with([
            'pedido.cliente',
            'cuota'
        ])
        ->where('estado', 'pendiente_verificacion')
        ->orderBy('fecha_pago')
        ->get();

        $cuotasPendientes = \App\Models\Cuota::with('pedido.cliente')
            ->whereIn('estado', ['pendiente', 'parcial'])
            ->orderBy('fecha_vencimiento')
            ->get();

        return response()->json([
            'message' => 'Agenda administrativa',
            'pedidos' => $pedidos,
            'pagos_pendientes_verificacion' => $pagosPendientes,
            'cuotas_pendientes' => $cuotasPendientes
        ], 200);
    }




    // CALENDARIO DE PEDIDOS Y VENCIMIENTOS
    public function calendario(Request $request)
    {
        $datos = $request->validate([
            'desde' => 'required|date',
            'hasta' => 'required|date|after_or_equal:desde',
        ]);

        $pedidos = Pedido::with('cliente')
            ->whereNotNull('fecha_entrega_prevista')
            ->whereBetween('fecha_entrega_prevista', [
                $datos['desde'],
                $datos['hasta']
            ])
            ->get();

        $cuotas = \App\Models\Cuota::with('pedido.cliente')
            ->whereBetween('fecha_vencimiento', [
                $datos['desde'],
                $datos['hasta']
            ])
            ->whereIn('estado', ['pendiente', 'parcial'])
            ->get();

        return response()->json([
            'message' => 'Calendario consultado correctamente.',
            'pedidos' => $pedidos,
            'vencimientos' => $cuotas
        ], 200);
    }


    
    // CONSULTAR PAGOS, CUOTAS Y SALDO DE UN PEDIDO
    public function finanzasPedido(Request $request, $id)
    {
        $pedido = Pedido::findOrFail($id);

        if (!$this->puedeVer($request, $pedido)) {
            return response()->json([
                'message' => 'No autorizado.'
            ], 403);
        }

        $pedido->load([
            'cliente',
            'cuotas.pagos',
            'pagos'
        ]);

        // Sumar únicamente los pagos confirmados
        $totalPagado = $pedido->pagos
            ->where('estado', 'confirmado')
            ->sum('monto');

        // Calcular el saldo pendiente
        $saldoPendiente = max(
            0,
            (float) $pedido->total - (float) $totalPagado
        );

        // Calcular los pagos confirmados de cada cuota
        $ordenadas = $pedido->cuotas->sortBy('numero_cuota')->values();
        $resto = max(0, $ordenadas->sum(fn ($c) => (int) round($c->monto * 100)) - (int) round($saldoPendiente * 100));
        $cuotas = $ordenadas->map(function ($cuota) use ($pedido, &$resto) {

            $pagado = $cuota->pagos
                ->where('estado', 'confirmado')
                ->sum('monto');

            if ($pedido->plan_cliente) {
                $aplicado = min($resto, (int) round($cuota->monto * 100));
                $resto -= $aplicado;
                $pagado = $aplicado / 100;
            }
            return [
                'id' => $cuota->id,
                'numero_cuota' => $cuota->numero_cuota,
                'monto' => $cuota->monto,
                'fecha_vencimiento' => $cuota->fecha_vencimiento,
                'estado' => $cuota->estado,
                'total_pagado' => $pagado,
                'saldo_pendiente' => max(
                    0,
                    (float) $cuota->monto - (float) $pagado
                )
            ];
        });

        return response()->json([
            'message' => 'Información financiera del pedido.',
            'pedido' => [
                'id' => $pedido->id,
                'codigo_seguimiento' => $pedido->codigo_seguimiento,
                'cliente' => $pedido->cliente,
                'total' => $pedido->total,
                'anticipo_requerido' => $pedido->anticipo_requerido,
                'total_pagado' => $totalPagado,
                'saldo_pendiente' => $saldoPendiente,
                'plan_cliente' => (bool) $pedido->plan_cliente,
                'recordatorio_pago' => $pedido->recordatorio_pago,
                'cuotas' => $cuotas,
                'pagos' => $pedido->pagos
            ]
        ], 200);
    }





    // CANCELAR PEDIDO
    public function cancelar(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {

            $pedido = Pedido::lockForUpdate()->findOrFail($id);

            // VERIFICAR PERMISOS
            if (!$this->puedeVer($request, $pedido)) {
                return response()->json([
                    'message' => 'No autorizado.'
                ], 403);
            }

            if ($pedido->tipo_pedido === 'normal' && $request->user()->role !== 'admin') {
                return response()->json([
                    'message' => 'Solo la administradora puede cancelar un pedido normal.'
                ], 403);
            }

            // VALIDAR ESTADO DEL PEDIDO
            if (in_array($pedido->estado, [
                'entregado',
                'cancelado'
            ], true)) {
                return response()->json([
                    'message' => 'No se puede cancelar este pedido.'
                ], 422);
            }

            // VALIDAR MOTIVO
            $datos = $request->validate([
                'motivo_cancelacion' => 'required|string|max:1000'
            ], [
                'motivo_cancelacion.required' =>
                    'Debe indicar el motivo de cancelación.'
            ]);

            // VERIFICAR PAGOS CONFIRMADOS
            $tienePagosConfirmados = $pedido->pagos()
                ->where('estado', 'confirmado')
                ->exists();

            // RF31: RESTRINGIR CANCELACION DE PEDIDOS NORMALES
            if (
                $pedido->tipo_pedido === 'normal' &&
                $tienePagosConfirmados
            ) {
                return response()->json([
                    'message' => 'No se permite cancelar ni solicitar reembolso de un pedido normal después de realizar el depósito.'
                ], 422);
            }

            // VERIFICAR PAGOS PENDIENTES
            if ($pedido->pagos()
                ->where('estado', 'pendiente_verificacion')
                ->exists()) {

                return response()->json([
                    'message' => 'El pedido tiene pagos pendientes de verificación.'
                ], 422);
            }

            // PROTEGER PEDIDOS PERSONALIZADOS CON PAGOS
            if (
                $pedido->tipo_pedido === 'personalizado' &&
                $tienePagosConfirmados
            ) {
                return response()->json([
                    'message' => 'El pedido tiene pagos confirmados. Consulte con la administración.'
                ], 422);
            }

            // RESTRINGIR PEDIDOS EN PROCESO
            if (in_array($pedido->estado, [
                'pago_completado',
                'anticipo_recibido',
                'solicitado_proveedor',
                'recibido_tienda',
                'listo_entrega'
            ], true)) {
                return response()->json([
                    'message' => 'No se puede cancelar un pedido que ya se encuentra en proceso.'
                ], 422);
            }

            // El pedido está bloqueado y ya pasó todas las reglas de cancelación.
            if ($pedido->tipo_pedido === 'normal' && $pedido->inventario_descontado) {
                foreach ($pedido->detalles()->orderBy('producto_id')->get() as $detalle) {
                    $producto = Producto::lockForUpdate()->find($detalle->producto_id);
                    if (!$producto) {
                        throw ValidationException::withMessages([
                            'inventario' => 'Falta un producto. Revisá el inventario antes de cancelar.'
                        ]);
                    }
                    $producto->cantidad += $detalle->cantidad;
                    if ($producto->estado === 'agotado') {
                        $producto->estado = 'disponible';
                    }
                    $producto->saveOrFail();
                }
                $pedido->inventario_descontado = false;
            }

            // GUARDAR CANCELACION
            $pedido->update([
                'estado' => 'cancelado',
                'motivo_cancelacion' => $datos['motivo_cancelacion']
            ]);

            return response()->json([
                'message' => 'Pedido cancelado correctamente.',
                'pedido' => $pedido->fresh()
            ], 200);
        });
    }


        // CONSULTAR PEDIDO POR CÓDIGO DE SEGUIMIENTO
        public function seguimiento($codigo)
        {
            $codigo = strtoupper(trim($codigo));

            $pedido = Pedido::where('codigo_seguimiento', $codigo)
                ->first();

            if (!$pedido) {
                return response()->json([
                    'message' => 'No se encontró ningún pedido con ese código.'
                ], 404);
            }

            return response()->json([
                'codigo_seguimiento' => $pedido->codigo_seguimiento,
                'estado' => $pedido->estado,
                'tipo_pedido' => $pedido->tipo_pedido,
                'fecha_pedido' => $pedido->fecha_pedido,
                'fecha_entrega_prevista' => $pedido->fecha_entrega_prevista,
                'total' => $pedido->total,
                'anticipo_requerido' => $pedido->anticipo_requerido,

                'detalles' => $pedido->detalles->map(function ($detalle) {
                    return [
                        'nombre_producto' => $detalle->nombre_producto,
                        'cantidad' => $detalle->cantidad,
                        'precio_unitario' => $detalle->precio_unitario,
                        'subtotal' => $detalle->subtotal,
                    ];
                }),

                'cuotas' => $pedido->cuotas->map(function ($cuota) {
                    return [
                        'numero_cuota' => $cuota->numero_cuota,
                        'monto' => $cuota->monto,
                        'fecha_vencimiento' => $cuota->fecha_vencimiento,
                        'estado' => $cuota->estado,
                    ];
                }),
            ], 200);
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

        // VISUALIZAR FOTOGRAFÍA DE REFERENCIA
        public function verReferenciaImagen(Request $request, $pedido_id, $detalle_id)
        {
            $pedido = Pedido::findOrFail($pedido_id);

            // VERIFICAR PERMISOS
            if (!$this->puedeVer($request, $pedido)) {
                return response()->json([
                    'message' => 'No autorizado.'
                ], 403);
            }

            // BUSCAR EL DETALLE DEL PEDIDO
            $detalle = DetallePedido::where('pedido_id', $pedido_id)
                ->where('id', $detalle_id)
                ->firstOrFail();

            $ruta = $detalle->referencia_imagen;

            if (!$ruta || !str_starts_with($ruta, 'referencias-pedidos/')) {
                return response()->json([
                    'message' => 'No existe una fotografía de referencia.'
                ], 404);
            }

            $disco = Storage::disk('local');

            if (!$disco->exists($ruta)) {
                return response()->json([
                    'message' => 'La fotografía no fue encontrada.'
                ], 404);
            }

            // OBTENER LA RUTA FÍSICA
            $rutaCompleta = $disco->path($ruta);

            // VERIFICAR QUE SEA UNA IMAGEN VÁLIDA
            $informacion = @getimagesize($rutaCompleta);

            if ($informacion === false) {
                return response()->json([
                    'message' => 'El archivo almacenado no es una imagen válida.'
                ], 422);
            }

            // DEVOLVER DIRECTAMENTE LA IMAGEN
            return response()->file($rutaCompleta, [
                'Content-Type' => $informacion['mime'],
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

    // REGISTRAR COTIZACIÓN (ADMIN)
    public function cotizar(Request $request, $id)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $datos = $request->validate([
            'detalles' => 'required|array|min:1',
            'detalles.*.id' => 'required|integer|distinct',
            'detalles.*.precio_unitario' => 'required|numeric|decimal:0,2|min:0.01|max:999999.99',
        ]);

        return DB::transaction(function () use ($id, $datos) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);
            abort_unless($pedido->tipo_pedido === 'personalizado' && $pedido->estado === 'pendiente_cotizacion', 422, 'El pedido no está pendiente de cotización.');
            $detalles = $pedido->detalles()->lockForUpdate()->get()->keyBy('id');
            if ($detalles->count() !== count($datos['detalles'])) {
                throw ValidationException::withMessages(['detalles' => 'Debe cotizar todos los detalles del pedido.']);
            }
            $total = 0;
            foreach ($datos['detalles'] as $item) {
                $detalle = $detalles->get($item['id']);
                if (!$detalle) {
                    throw ValidationException::withMessages(['detalles' => 'El detalle no pertenece al pedido.']);
                }
                $precio = (int) round($item['precio_unitario'] * 100);
                $subtotal = $precio * $detalle->cantidad;
                $detalle->precio_unitario = $precio / 100;
                $detalle->subtotal = $subtotal / 100;
                $detalle->save();
                $total += $subtotal;
            }
            $pedido->total = $total / 100;
            $pedido->anticipo_requerido = 0;
            $pedido->estado = 'cotizacion_enviada';
            $pedido->save();
            return response()->json(['message' => 'Cotización enviada correctamente.', 'pedido' => $pedido->fresh(['detalles'])]);
        });
    }

    public function aceptarCotizacion(Request $request, $id)
    {
        return $this->resolverCotizacion($request, $id, true);
    }

    public function rechazarCotizacion(Request $request, $id)
    {
        return $this->resolverCotizacion($request, $id, false);
    }

    private function resolverCotizacion(Request $request, $id, bool $aceptar)
    {
        $usuario = $request->user();
        abort_unless($usuario && $usuario->role !== 'admin', 403);
        return DB::transaction(function () use ($usuario, $id, $aceptar) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);
            abort_unless($pedido->cliente()->where('user_id', $usuario->id)->exists(), 403);
            abort_unless($pedido->tipo_pedido === 'personalizado' && $pedido->estado === 'cotizacion_enviada' && $pedido->total > 0, 422, 'No hay una cotización disponible para responder.');
            $pedido->anticipo_requerido = $aceptar ? round($pedido->total * 0.5, 2) : 0;
            $pedido->estado = $aceptar ? 'pendiente_pago' : 'cotizacion_rechazada';
            $pedido->save();
            return response()->json(['message' => $aceptar ? 'Cotización aceptada correctamente.' : 'Cotización rechazada correctamente.', 'pedido' => $pedido->fresh(['detalles'])]);
        });
    }

}