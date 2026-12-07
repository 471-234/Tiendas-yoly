<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\AceptacionTermino;
use App\Models\Pedido;
use Illuminate\Http\Request;

class AceptacionTerminoController extends Controller
{
    // LISTAR ACEPTACIONES
    public function index(Request $request)
    {
        $usuario = $request->user();

        if (!$usuario) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $aceptaciones = AceptacionTermino::with(['cliente', 'pedido'])
            ->when($usuario->role !== 'admin', function ($query) use ($usuario) {
                $query->whereHas('cliente', function ($q) use ($usuario) {
                    $q->where('user_id', $usuario->id);
                });
            })
            ->latest()
            ->get();

        return response()->json($aceptaciones);
    }

    // MOSTRAR UNA ACEPTACIÓN
    public function show(Request $request, $id)
    {
        $aceptacion = AceptacionTermino::with(['cliente', 'pedido'])
            ->findOrFail($id);

        if (!$this->puedeVer($request, $aceptacion)) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        return response()->json($aceptacion);
    }

    // REGISTRAR ACEPTACIÓN
    public function store(Request $request)
    {
        $usuario = $request->user('sanctum');

        $datos = $request->validate([
            'pedido_id' => 'required|exists:pedidos,id',
            'codigo_seguimiento' => 'nullable|string|max:30',
            'version_terminos' => 'required|string|max:255',
            'texto_terminos' => 'required|string',
        ]);
        
        // IMPEDIR EL REGISTRO DE TÉRMINOS DE ANTICIPO
        // MEDIANTE EL ENDPOINT GENERAL
        if (str_starts_with(
            strtolower(trim($datos['version_terminos'])),
            'anticipo-personalizado'
        )) {
            return response()->json([
                'message' => 'Los términos del anticipo deben aceptarse mediante el endpoint correspondiente.'
            ], 422);
        }
        $pedido = Pedido::findOrFail($datos['pedido_id']);

        if ($usuario && $usuario->role === 'admin') {
            // El administrador puede registrar la aceptación para el pedido.
        } elseif ($usuario) {
            $esPropietario = $pedido->cliente()
                ->where('user_id', $usuario->id)
                ->exists();

            if (!$esPropietario) {
                return response()->json(['message' => 'No autorizado.'], 403);
            }
        } else {
            // Para invitados se verifica el código de seguimiento.
            if (
                empty($datos['codigo_seguimiento']) ||
                $pedido->codigo_seguimiento !== $datos['codigo_seguimiento']
            ) {
                return response()->json([
                    'message' => 'Código de seguimiento incorrecto.'
                ], 403);
            }
        }
        
        //
       // No permitir aceptar términos para pedidos cancelados o entregados.
        if (in_array($pedido->estado, ['cancelado', 'entregado'])) {
            return response()->json([
                'message' => 'No se pueden aceptar términos para un pedido cancelado o entregado.'
            ], 422);
        }




        $existe = AceptacionTermino::where('pedido_id', $pedido->id)
            ->where('version_terminos', $datos['version_terminos'])
            ->exists();

        if ($existe) {
            return response()->json([
                'message' => 'Esta versión de términos ya fue aceptada para el pedido.'
            ], 422);
        }

        $aceptacion = AceptacionTermino::create([
            'cliente_id' => $pedido->cliente_id,
            'pedido_id' => $pedido->id,
            'version_terminos' => $datos['version_terminos'],
            'texto_terminos' => $datos['texto_terminos'],
            'fecha_aceptacion' => now(),
        ]);

        return response()->json([
            'message' => 'Términos aceptados correctamente.',
            'aceptacion' => $aceptacion
        ], 201);
    }

// CONSULTAR TÉRMINOS DEL ANTICIPO PERSONALIZADO
public function terminosAnticipo(Request $request, $id)
{
    $usuario = $request->user();

    $pedido = Pedido::findOrFail($id);

    // VERIFICAR QUE EL PEDIDO PERTENEZCA AL CLIENTE
    if (!$usuario || !$pedido->cliente()
        ->where('user_id', $usuario->id)
        ->exists()) {

        return response()->json([
            'message' => 'No autorizado.'
        ], 403);
    }

    // VERIFICAR EL TIPO DE PEDIDO
    if ($pedido->tipo_pedido !== 'personalizado') {

        return response()->json([
            'message' => 'Estos términos solo aplican a pedidos personalizados.'
        ], 422);
    }

    // OBTENER LOS TÉRMINOS OFICIALES
    $terminos = config('terminos.anticipo_personalizado');

    $texto = implode("\n", $terminos['condiciones']);

    // VERIFICAR SI EL CLIENTE YA ACEPTÓ LOS TÉRMINOS
    $aceptacion = AceptacionTermino::where('pedido_id', $pedido->id)
        ->where('cliente_id', $pedido->cliente_id)
        ->where('version_terminos', $terminos['version'])
        ->where('texto_terminos', $texto)
        ->first();

    return response()->json([
        'pedido_id' => $pedido->id,
        'total' => $pedido->total,
        'anticipo_requerido' => $pedido->anticipo_requerido,
        'titulo' => $terminos['titulo'],
        'version' => $terminos['version'],
        'condiciones' => $terminos['condiciones'],
        'aceptado' => $aceptacion !== null,
        'fecha_aceptacion' => $aceptacion?->fecha_aceptacion
    ], 200);
}
// ACEPTAR TÉRMINOS DEL ANTICIPO PERSONALIZADO
public function aceptarTerminosAnticipo(Request $request, $id)
{
    $usuario = $request->user();

    $datos = $request->validate([
        'aceptado' => 'required|accepted',
        'version_terminos' => 'required|string|max:255',
    ], [
        'aceptado.accepted' => 'Debe aceptar los términos y condiciones.',
        'aceptado.required' => 'Debe confirmar su aceptación.',
    ]);

    return DB::transaction(function () use ($usuario, $datos, $id) {

        $pedido = Pedido::lockForUpdate()->findOrFail($id);

        // VERIFICAR PROPIETARIO DEL PEDIDO
        if (!$usuario || !$pedido->cliente()
            ->where('user_id', $usuario->id)
            ->exists()) {

            return response()->json([
                'message' => 'No autorizado.'
            ], 403);
        }

        // VALIDAR TIPO DE PEDIDO
        if ($pedido->tipo_pedido !== 'personalizado') {

            return response()->json([
                'message' => 'Estos términos solo aplican a pedidos personalizados.'
            ], 422);
        }

        // VERIFICAR ESTADO DEL PEDIDO
        if ($pedido->estado !== 'pendiente_pago') {

            return response()->json([
                'message' => 'El pedido no se encuentra disponible para aceptar los términos del anticipo.'
            ], 422);
        }

        // OBTENER LOS TÉRMINOS OFICIALES
        $terminos = config('terminos.anticipo_personalizado');

        // VALIDAR LA VERSIÓN
        if ($datos['version_terminos'] !== $terminos['version']) {

            return response()->json([
                'message' => 'Los términos fueron actualizados. Debe consultar la nueva versión.'
            ], 422);
        }

        $texto = implode("\n", $terminos['condiciones']);

        // VERIFICAR SI YA EXISTE UNA ACEPTACIÓN
        $existente = AceptacionTermino::where('pedido_id', $pedido->id)
            ->where('cliente_id', $pedido->cliente_id)
            ->where('version_terminos', $terminos['version'])
            ->first();

        if ($existente) {

            if ($existente->texto_terminos !== $texto) {
                return response()->json([
                    'message' => 'Existe una aceptación incompatible. Consulte con la administración.'
                ], 409);
            }

            return response()->json([
                'message' => 'Los términos ya fueron aceptados.',
                'aceptacion' => $existente
            ], 200);
        }

        // REGISTRAR LA ACEPTACIÓN
        $aceptacion = AceptacionTermino::create([
            'cliente_id' => $pedido->cliente_id,
            'pedido_id' => $pedido->id,
            'version_terminos' => $terminos['version'],
            'texto_terminos' => $texto,
            'fecha_aceptacion' => now(),
        ]);

        return response()->json([
            'message' => 'Términos del anticipo aceptados correctamente.',
            'aceptacion' => $aceptacion
        ], 201);
    });
}
    private function puedeVer(Request $request, AceptacionTermino $aceptacion): bool
    {
        $usuario = $request->user();

        if (!$usuario) {
            return false;
        }

        if ($usuario->role === 'admin') {
            return true;
        }

        return $aceptacion->cliente()
            ->where('user_id', $usuario->id)
            ->exists();
    }
}