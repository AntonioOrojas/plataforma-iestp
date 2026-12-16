<?php

namespace Database\Seeders;

use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * TDR 5.4, 5.5, 5.8: 8 IESTP de la región San Martín, usuario administrador maestro por IESTP,
 * usuario supervisor PP 147 y superadmin del proveedor. Las contraseñas iniciales se generan
 * aleatoriamente y se muestran UNA vez en consola (deben cambiarse en el primer ingreso).
 */
class InstituteSeeder extends Seeder
{
    public const INSTITUTES = [
        ['RIOJA', 'IESTP Rioja', 'Rioja', 'Rioja', 'K.M. 1.5 Carretera Posic'],
        ['ALTOMAYO', 'IESTP Alto Mayo', 'Moyobamba', 'Moyobamba', 'Carretera Fernando Belaunde Terry KM 492 Sector Indañe'],
        ['NOSELVA', 'IESTP Nor Oriental de la Selva', 'San Martín', 'La Banda de Shilcayo', 'Jr. Tupac Amaru N° 398'],
        ['ELDORADO', 'IESTP El Dorado', 'El Dorado', 'San José de Sisa', 'K.M 3 Carretera Shatoja Caserío San Isidro'],
        ['BELLAVISTA', 'IESTP Bellavista', 'Bellavista', 'Bellavista', 'Jr. Los Claveles S/N 2do Piso'],
        ['HUALLAGA', 'IESTP Huallaga', 'Huallaga', 'Saposoa', 'Jr. Soledad N° 400'],
        ['ALTOHUALL', 'IESTP Alto Huallaga', 'Tocache', 'Tocache', 'Carretera Fernando Belaunde Terry KM 4.8 Caserío Pucayacu'],
        ['FVC', 'IESTP Francisco Vigo Caballero', 'Tocache', 'Uchiza', 'Av. Ricardo Palma N° 1401'],
    ];

    public function run(): void
    {
        $credentials = [];
        foreach (self::INSTITUTES as [$code, $name, $prov, $dist, $addr]) {
            $inst = Institute::firstOrCreate(['code' => $code], ['name' => $name, 'province' => $prov, 'district' => $dist, 'address' => $addr, 'settings' => Institute::DEFAULT_SETTINGS]);
            $credentials[] = $this->user($inst->id, 'Administrador maestro '.$name, 'admin@'.Str::lower($code).'.edu.pe', 'admin');
        }
        $credentials[] = $this->user(null, 'Supervisor PP 147', 'supervisor.pp147@dre-sanmartin.gob.pe', 'supervisor-pp147');
        $credentials[] = $this->user(null, 'Super administrador (proveedor)', 'superadmin@plataforma-iestp.pe', 'superadmin');

        if ($this->command && array_filter($credentials)) {
            $this->command->warn('Credenciales iniciales (se muestran una sola vez):');
            $this->command->table(['Correo', 'Contraseña temporal'], array_filter($credentials));
        }
    }

    private function user(?int $instituteId, string $name, string $email, string $role): ?array
    {
        if (User::where('email', $email)->exists()) {
            return null;
        }
        $plain = app()->environment('production') ? Str::password(14, symbols: false) : 'Cambiar.2026';
        $u = User::create(['institute_id' => $instituteId, 'name' => $name, 'email' => $email, 'password' => Hash::make($plain), 'must_change_password' => app()->environment('production')]);
        $u->roles()->attach(Role::whereNull('institute_id')->where('slug', $role)->value('id'));

        return [$email, $plain];
    }
}
