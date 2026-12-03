<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Cliente;


class ClienteController extends Controller
{
    // Consultar todos los clientes
    public function index()
    {
        $clientes = Cliente::with('usuario')->get();

        return response()->json($clientes, 200);
    }

    // Consultar un cliente
    public function show($id)
    {
        $cliente = Cliente::with(['usuario', 'pedidos'])->find($id);

        if (!$cliente) {
            return response()->json([
                'mensaje' => 'Cliente no encontrado'
            ], 404);
        }

        return response()->json($cliente, 200);
    }

    // Actualizar información de un cliente
    public function update(Request $request, $id)
    {
        $cliente = Cliente::find($id);

        if (!$cliente) {
            return response()->json([
                'mensaje' => 'Cliente no encontrado'
            ], 404);
        }

        // IMPEDIR LA EDICIÓN DE CLIENTES REGISTRADOS
        if ($cliente->user_id !== null) {
            return response()->json([
                'mensaje' => 'El cliente registrado debe actualizar su información desde su propio perfil.'
            ], 403);
        }

        $datos = $request->validate([
            'nombre' => 'sometimes|string',
            'apellido' => 'sometimes|string',
            'telefono' => 'sometimes|string|max:20',
            'email' => 'nullable|email',
            'direccion' => 'nullable|string',
        ]);

        $cliente->update($datos);

        return response()->json([
            'mensaje' => 'Cliente actualizado correctamente',
            'cliente' => $cliente
        ], 200);
    }

   // Eliminar un cliente
        public function destroy($id)
        {
            $cliente = Cliente::find($id);

            if (!$cliente) {
                return response()->json([
                    'mensaje' => 'Cliente no encontrado'
                ], 404);
            }

            // Impedir la eliminación de clientes registrados
            if ($cliente->user_id !== null) {
                return response()->json([
                    'mensaje' => 'No se puede eliminar un cliente con una cuenta registrada.'
                ], 403);
            }

            // Proteger el historial de pedidos
            if ($cliente->pedidos()->exists()) {
                return response()->json([
                    'mensaje' => 'No se puede eliminar un cliente que tiene pedidos registrados.'
                ], 409);
            }

            $cliente->delete();

            return response()->json([
                'mensaje' => 'Cliente eliminado correctamente'
            ], 200);
        }

    // CONSULTAR MI PERFIL
    public function miPerfil(Request $request)
    {
        $usuario = $request->user();

        $cliente = Cliente::where('user_id', $usuario->id)->first();

        if (!$cliente) {
            return response()->json([
                'mensaje' => 'No se encontró tu perfil de cliente.'
            ], 404);
        }

        return response()->json($cliente, 200);
    }

    // ACTUALIZAR MI PERFIL
        public function actualizarMiPerfil(Request $request)
        {
            $usuario = $request->user();

            $cliente = Cliente::where('user_id', $usuario->id)->first();

            if (!$cliente) {
                return response()->json([
                    'mensaje' => 'No se encontró tu perfil de cliente.'
                ], 404);
            }

            $datos = $request->validate([
                'nombre' => 'required|string|max:255',
                'apellido' => 'required|string|max:255',
                'telefono' => 'required|string|max:20',
                'direccion' => 'nullable|string|max:1000'
            ], [
                'nombre.required' => 'El nombre es obligatorio.',
                'apellido.required' => 'El apellido es obligatorio.',
                'telefono.required' => 'El teléfono es obligatorio.',
                'telefono.max' => 'El teléfono no puede superar los 20 caracteres.',
                'nombre.max' => 'El nombre es demasiado largo.',
                'apellido.max' => 'El apellido es demasiado largo.',
                'direccion.max' => 'La dirección es demasiado larga.'
            ]);

            \Illuminate\Support\Facades\DB::transaction(
                function () use ($cliente, $usuario, $datos) {

                    $cliente->update($datos);

                    $usuario->update([
                        'name' => $datos['nombre']
                    ]);
                }
            );

            return response()->json([
                'mensaje' => 'Tu perfil se actualizó correctamente.',
                'cliente' => $cliente->fresh(),
                'usuario' => $usuario->fresh()
            ], 200);
        }
}