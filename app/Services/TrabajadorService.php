<?php

namespace App\Services;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TrabajadorService
{
    /** @param array<string, mixed> $data */
    public function save(User $actor, ?User $worker, array $data): User
    {
        return DB::transaction(function () use ($actor, $worker, $data): User {
            $adminRole = Rol::where('nombre', 'Administrador')->lockForUpdate()->firstOrFail();
            $actor->refresh();
            abort_unless($actor->hasRole('Administrador') && $actor->hasPermission('trabajadores.gestionar'), 403);
            $target = $worker ? User::whereKey($worker->id)->lockForUpdate()->firstOrFail() : new User;
            if (! $target->exists) {
                $privacidad = app(PrivacidadService::class);
                validator($data, $privacidad->reglas('aviso_entregado'), $privacidad->mensajes())->validate();
                $target->forceFill(['privacidad_pendiente' => true]);
            }
            abort_if($target->exists && $target->tipo_cuenta !== User::TRABAJADOR, 404);
            $roleIds = array_map('intval', $data['roles']);
            $roles = Rol::whereIn('id', $roleIds)->where('activo', true)->whereIn('nombre', array_keys(config('rbac.roles')))->get();
            abort_unless($roles->count() === count($roleIds), 422, 'Uno de los roles ya no está disponible.');
            $previousRoles = $target->exists ? $target->roles()->pluck('roles.id')->map(fn (int|string $id): int => (int) $id)->all() : [];
            sort($previousRoles);
            sort($roleIds);

            if ($target->id === $actor->id) {
                abort_if($previousRoles !== $roleIds || $data['estado'] !== $target->estado, 403, 'No puedes modificar tus propios roles ni desactivar tu cuenta.');
            }

            if ($target->exists && $target->estado === 'ACTIVO' && $target->hasRole('Administrador')
                && ($data['estado'] !== 'ACTIVO' || ! in_array($adminRole->id, $roleIds, true))) {
                $anotherAdministrator = User::where('tipo_cuenta', User::TRABAJADOR)->where('estado', 'ACTIVO')
                    ->where('id', '!=', $target->id)->whereHas('roles', fn (Builder $query): Builder => $query->where('roles.id', $adminRole->id)->where('activo', true))->exists();
                abort_unless($anotherAdministrator, 422, 'Debe existir al menos un administrador activo.');
            }

            abort_if($target->exists && $target->usuario === 'demo_admin' && ($data['estado'] !== 'ACTIVO' || ! in_array($adminRole->id, $roleIds, true) || $data['usuario'] !== 'demo_admin'), 403, 'La cuenta administrativa de demostración está protegida.');

            $securityChanged = $target->exists && ($target->estado !== $data['estado'] || $previousRoles !== $roleIds || ! empty($data['password']));
            $target->fill(collect($data)->only(['nombre', 'apellidos', 'correo', 'usuario', 'telefono', 'estado'])->all());
            $target->forceFill(['tipo_cuenta' => User::TRABAJADOR]);

            if (! empty($data['password'])) {
                $target->contrasena_hash = $data['password'];
            }

            if ($securityChanged) {
                $target->forceFill(['session_version' => $target->session_version + 1, 'remember_token' => Str::random(60)]);
            }

            $target->save();
            $target->roles()->sync($roleIds);
            app(BitacoraService::class)->registrar($actor, 'SEGURIDAD', 'GUARDAR_TRABAJADOR', 'Trabajador actualizado', ['usuario_id' => $target->id]);

            return $target;
        });
    }
}
