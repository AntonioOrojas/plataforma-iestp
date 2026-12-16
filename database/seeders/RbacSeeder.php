<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Sincroniza permisos y roles de sistema desde config/rbac.php (idempotente, apto para producción). */
class RbacSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('rbac.permissions') as $module => $perms) {
            foreach ($perms as $slug => $name) {
                Permission::updateOrCreate(['slug' => $slug], ['module' => $module, 'name' => $name]);
            }
        }
        $all = Permission::pluck('id', 'slug');
        foreach (config('rbac.roles') as $slug => [$name, $perms]) {
            $role = Role::updateOrCreate(['institute_id' => null, 'slug' => $slug], ['name' => $name, 'is_system' => true]);
            if ($perms === ['*']) {
                $ids = $all->values();
            } elseif (str_starts_with($perms[0] ?? '', '*except:')) {
                $except = explode(',', substr($perms[0], 8));
                $ids = $all->except($except)->values();
            } else {
                $ids = $all->only($perms)->values();
            }
            $role->permissions()->sync($ids);
        }
    }
}
