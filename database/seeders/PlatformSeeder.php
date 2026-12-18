<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Mínimo para operar la plataforma: el superadministrador del proveedor. Las instituciones
 * se crean después desde Administración > Instituciones, cada una con su marca y su administrador.
 */
class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(config('branding.superadmin_email'));
        if (User::where('email', $email)->exists()) {
            return;
        }
        $prod = app()->environment('production');
        $plain = $prod ? Str::password(14, symbols: false) : 'Cambiar.2026';
        $u = User::create(['institute_id' => null, 'name' => 'Super administrador ('.config('branding.vendor_name').')', 'email' => $email,
            'password' => Hash::make($plain), 'must_change_password' => $prod]);
        $u->roles()->attach(Role::whereNull('institute_id')->where('slug', User::SUPERADMIN)->value('id'));

        $this->command?->warn('Credenciales iniciales (se muestran una sola vez):');
        $this->command?->table(['Correo', 'Contraseña temporal'], [[$email, $plain]]);
    }
}
