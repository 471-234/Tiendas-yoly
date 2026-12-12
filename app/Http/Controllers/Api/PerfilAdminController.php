<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class PerfilAdminController extends Controller
{
    public function actualizar(Request $request)
    {
        $actual = $request->user();
        abort_unless($actual && $actual->role === 'admin', 403);
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($actual)],
            'current_password' => ['required', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'email.unique' => 'Ese correo ya está registrado.',
            'email.email' => 'Ingresá un correo válido.',
            'name.required' => 'Ingresá tu nombre.',
            'current_password.required' => 'Ingresá tu contraseña actual.',
            'password.min' => 'Usá al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas nuevas no coinciden.',
            'password.different' => 'La contraseña nueva debe ser diferente de la actual.',
        ]);
        $clave = $datos['password'] ?? null;
        if ($clave !== null && strlen($clave) > 72) {
            throw ValidationException::withMessages(['password' => 'La contraseña supera el límite de 72 bytes.']);
        }

        return DB::transaction(function () use ($actual, $datos, $clave) {
            $user = User::whereKey($actual->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($user->role === 'admin', 403);
            $token = $actual->currentAccessToken();
            abort_unless($token instanceof PersonalAccessToken &&
                $user->tokens()->whereKey($token->getKey())->exists(), 401);
            if (!Hash::check($datos['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'La contraseña actual es incorrecta.']);
            }
            $user->name = $datos['name'];
            $user->email = $datos['email'];
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            if ($clave !== null) {
                $user->password = Hash::make($clave);
                $user->tokens()->where('id', '<>', $token->getKey())->delete();
            }
            $user->saveOrFail();
            return response()->json($user->only(['name', 'email']));
        });
    }
}
