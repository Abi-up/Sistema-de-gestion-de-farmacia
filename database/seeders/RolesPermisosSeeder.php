<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesPermisosSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $initialize = ! Permiso::exists();
            $permissions = [];
            $new = [];
            foreach (config('rbac.permissions') as $name => $description) {
                $permission = Permiso::firstOrCreate(['nombre' => $name], ['descripcion' => $description, 'modulo' => explode('.', $name)[0]]);
                $permissions[$name] = $permission->id;
                if ($permission->wasRecentlyCreated) {
                    $new[] = $name;
                }
            }
            foreach (config('rbac.roles') as $name => $allowed) {
                $role = Rol::firstOrCreate(['nombre' => $name], ['activo' => true]);
                $existing = $role->permisos()->pluck('nombre')->all();
                $names = $role->wasRecentlyCreated || $initialize ? $allowed : array_unique(array_merge(array_intersect($existing, $allowed), array_intersect($new, $allowed)));
                $role->permisos()->sync(array_map(fn (string $permission): int => $permissions[$permission], $names));
            }
        });
    }
}
