<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CambiarClaveController extends Controller
{
    public function __invoke(Request $request)
    {
        $actual = $request->user();
        abort_unless($actual && $actual->role === 'cliente', 403);
        $datos = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Ingresá la contraseña actual.',
            'password.required' => 'Ingresá la nueva contraseña.',
            'password.min' => 'Usá al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas nuevas no coinciden.',
            'password.different' => 'Elegí una contraseña diferente de la actual.',
        ]);
        if (strlen($datos['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'La contraseña es demasiado larga. Usá hasta 72 bytes.']);
        }

        DB::transaction(function () use ($actual, $datos) {
            $usuario = User::whereKey($actual->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($usuario->role === 'cliente', 403);
            $token = $actual->currentAccessToken();
            abort_unless($token instanceof \Laravel\Sanctum\PersonalAccessToken &&
                $usuario->tokens()->whereKey($token->getKey())->exists(), 401);
            if (!Hash::check($datos['current_password'], $usuario->password)) {
                throw ValidationException::withMessages(['current_password' => 'La contraseña actual es incorrecta.']);
            }
            $usuario->password = Hash::make($datos['password']);
            $usuario->saveOrFail();
            $usuario->tokens()->where('id', '<>', $token->getKey())->delete();
        });

        return response()->json(['mensaje' => 'Contraseña actualizada. Cerramos las demás sesiones de la tienda.']);
    }
}
