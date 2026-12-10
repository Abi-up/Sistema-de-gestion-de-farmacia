<?php

namespace App\Http\Controllers;

use App\Models\Permiso;
use App\Models\Rol;
use App\Services\BitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RolController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR', new Middleware('permiso:roles.consultar', only: ['index']), new Middleware('permiso:roles.gestionar', only: ['update'])];
    }

    public function index(): View
    {
        return view('admin.roles', ['roles' => Rol::with('permisos')->whereIn('nombre', array_keys(config('rbac.roles')))->get()]);
    }

    public function update(Request $request, Rol $rol): RedirectResponse
    {
        abort_unless(array_key_exists($rol->nombre, config('rbac.roles')), 404);
        $allowed = config('rbac.roles')[$rol->nombre];
        $data = $request->validate([
            'permisos' => ['sometimes', 'array'],
            'permisos.*' => ['required', 'string', 'distinct', Rule::in($allowed)],
        ]);

        DB::transaction(function () use ($request, $rol, $data): void {
            Rol::where('nombre', 'Administrador')->lockForUpdate()->firstOrFail();
            $actor = $request->user()->fresh();
            abort_unless($actor->hasRole('Administrador') && $actor->hasPermission('roles.gestionar'), 403);
            abort_if($actor->roles()->whereKey($rol->id)->exists(), 403, 'No puedes modificar los permisos de un rol asignado a tu cuenta.');
            $existing = $rol->permisos()->pluck('nombre')->all();
            foreach (array_diff($data['permisos'] ?? [], $existing) as $permission) {
                abort_unless($actor->hasPermission($permission), 422, 'No puedes conceder permisos superiores a los propios.');
            }
            $rol->permisos()->sync(Permiso::whereIn('nombre', $data['permisos'] ?? [])->pluck('id'));
            app(BitacoraService::class)->registrar($actor, 'SEGURIDAD', 'ACTUALIZAR_PERMISOS', 'Permisos de rol actualizados', ['rol_id' => $rol->id]);
        });

        return redirect()->route('admin.roles.index')->with('status', 'Permisos actualizados.');
    }
}
