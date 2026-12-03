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
            $initializeExistingRoles = ! Permiso::query()->exists();
            $permissions = [];

            foreach (config('rbac.permissions') as $name => $description) {
                $permissions[$name] = Permiso::firstOrCreate(['nombre' => $name], [
                    'descripcion' => $description,
                    'modulo' => explode('.', $name)[0],
                ])->id;
            }

            foreach (config('rbac.roles') as $name => $allowed) {
                $role = Rol::firstOrCreate(['nombre' => $name], ['activo' => true]);

                if ($role->wasRecentlyCreated || $initializeExistingRoles) {
                    $names = in_array('*', $allowed, true) ? array_keys($permissions) : $allowed;
                    $role->permisos()->syncWithoutDetaching(array_map(fn (string $permission): int => $permissions[$permission], $names));
                }
            }
        });
    }
}
