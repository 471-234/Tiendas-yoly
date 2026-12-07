<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use App\Models\User;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        // Obtener los datos de configuración
        $nombre = config('admin.name');
        $correo = config('admin.email');
        $password = config('admin.password');

        // Validar el correo configurado
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(
                'Debe configurar un correo válido para la administradora.'
            );
        }

        // Buscar si ya existe una administradora
        $administradora = User::where('role', 'admin')->first();

        if ($administradora) {

            if (
                $administradora->email === $correo &&
                User::where('role', 'admin')->count() === 1
            ) {
                $this->command->info(
                    'La cuenta administradora ya existe.'
                );

                return;
            }

            throw new RuntimeException(
                'Ya existe una cuenta administrativa diferente o más de una administradora.'
            );
        }

        // Evitar utilizar el correo de un cliente existente
        if (User::where('email', $correo)->exists()) {
            throw new RuntimeException(
                'El correo configurado ya pertenece a otro usuario.'
            );
        }

        // Validar la contraseña inicial
        if (!$password || strlen($password) < 12) {
            throw new RuntimeException(
                'La contraseña inicial debe tener al menos 12 caracteres.'
            );
        }

        // Crear la cuenta administradora
        User::create([
            'name' => $nombre,
            'email' => $correo,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);

        $this->command->info(
            'Cuenta administradora creada correctamente.'
        );
    }
    
}
