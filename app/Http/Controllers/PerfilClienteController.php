<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarPerfilRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerfilClienteController extends Controller
{
    public function home(Request $request): View
    {
        return view('clientes.inicio', ['cliente' => $request->user()]);
    }

    public function edit(Request $request): View
    {
        return view('clientes.perfil', ['cliente' => $request->user()]);
    }

    public function update(ActualizarPerfilRequest $request): RedirectResponse
    {
        $request->user()->update($request->safe()->only(['nombre', 'apellidos', 'correo', 'telefono']));

        return redirect()->route('clientes.perfil')->with('status', 'Tu información se actualizó correctamente.');
    }
}
