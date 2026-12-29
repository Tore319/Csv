<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class LocalAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('CSV_LOCAL_ADMIN_EMAIL');
        $password = env('CSV_LOCAL_ADMIN_PASSWORD');

        if (! app()->isLocal() || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 16) {
            throw new RuntimeException('Este usuario se prepara en local con un correo y una contraseña de al menos 16 caracteres.');
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill(['name' => 'Administración local', 'password' => $password, 'rol' => 'admin'])->save();
    }
}
