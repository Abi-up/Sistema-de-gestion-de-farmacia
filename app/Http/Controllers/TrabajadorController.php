<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarTrabajadorRequest;
use App\Models\Rol;
use App\Models\User;
use App\Services\TrabajadorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class TrabajadorController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR', new Middleware('permiso:trabajadores.consultar', only: ['index']), new Middleware('permiso:trabajadores.gestionar', except: ['index'])];
    }

    public function index(): View
    {
        return view('admin.trabajadores.index', ['usuarios' => User::with('roles')->where('tipo_cuenta', User::TRABAJADOR)->orderBy('nombre')->paginate(20)]);
    }

    public function create(): View
    {
        return $this->form(new User);
    }

    public function edit(User $trabajador): View
    {
        abort_unless($trabajador->tipo_cuenta === User::TRABAJADOR, 404);

        return $this->form($trabajador);
    }

    public function store(GuardarTrabajadorRequest $request, TrabajadorService $service): RedirectResponse
    {
        $service->save($request->user(), null, $request->validated());

        return redirect()->route('admin.trabajadores.index')->with('status', 'Trabajador registrado.');
    }

    public function update(GuardarTrabajadorRequest $request, User $trabajador, TrabajadorService $service): RedirectResponse
    {
        $service->save($request->user(), $trabajador, $request->validated());

        return redirect()->route('admin.trabajadores.index')->with('status', 'Trabajador actualizado.');
    }

    private function form(User $worker): View
    {
        return view('admin.trabajadores.form', [
            'trabajador' => $worker,
            'roles' => Rol::where('activo', true)->whereIn('nombre', array_keys(config('rbac.roles')))->get(),
        ]);
    }
}
