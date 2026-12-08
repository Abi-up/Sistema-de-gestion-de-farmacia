<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sincroniza de forma aditiva e idempotente los permisos del módulo de apartados
     * en bases de datos ya inicializadas, sin alterar asignaciones previas.
     */
    public function up(): void
    {
        if (! Schema::hasTable('permisos') || ! Schema::hasTable('roles') || ! Schema::hasTable('rol_permiso')) {
            return;
        }

        // En instalaciones nuevas (ej. RefreshDatabase en pruebas), RolesPermisosSeeder poblará todo.
        if (! DB::table('roles')->exists()) {
            return;
        }

        $now = now();
        $allPermissions = (array) config('rbac.permissions', []);
        $apartadoPermissions = array_filter(
            $allPermissions,
            static fn (string $name): bool => str_starts_with($name, 'apartados.'),
            ARRAY_FILTER_USE_KEY
        );

        $permissionIds = [];
        foreach ($apartadoPermissions as $name => $description) {
            $existingId = DB::table('permisos')->where('nombre', $name)->value('id');
            if ($existingId === null) {
                $existingId = DB::table('permisos')->insertGetId([
                    'nombre' => $name,
                    'modulo' => explode('.', $name)[0],
                    'descripcion' => $description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $permissionIds[$name] = (int) $existingId;
        }

        $rolesConfig = (array) config('rbac.roles', []);
        foreach ($rolesConfig as $roleName => $allowed) {
            $roleId = DB::table('roles')->where('nombre', $roleName)->value('id');
            if ($roleId === null) {
                continue;
            }

            $targetNames = in_array('*', $allowed, true)
                ? array_keys($permissionIds)
                : array_values(array_intersect($allowed, array_keys($permissionIds)));

            foreach ($targetNames as $permName) {
                $permId = $permissionIds[$permName] ?? null;
                if ($permId === null) {
                    continue;
                }

                $exists = DB::table('rol_permiso')
                    ->where('rol_id', $roleId)
                    ->where('permiso_id', $permId)
                    ->exists();

                if (! $exists) {
                    DB::table('rol_permiso')->insert([
                        'rol_id' => $roleId,
                        'permiso_id' => $permId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    /**
     * Conserva los permisos existentes para evitar pérdida de configuración en reversión.
     */
    public function down(): void
    {
        // Migración aditiva de sincronización; no elimina permisos ni asignaciones en producción.
    }
};
