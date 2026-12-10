<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarPerfilRequest;
use App\Models\Apartado;
use App\Services\BitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerfilClienteController extends Controller
{
    public function home(Request $request): View
    {
        $apartadosRecientes = Apartado::with('detalles.medicamento')
            ->where('cliente_id', $request->user()->id)
            ->orderByDesc('fecha_apartado')
            ->limit(5)
            ->get();

        $vigentesCount = Apartado::where('cliente_id', $request->user()->id)
            ->activosVigentemente()
            ->count();

        return view('clientes.inicio', [
            'cliente' => $request->user(),
            'apartadosRecientes' => $apartadosRecientes,
            'vigentesCount' => $vigentesCount,
        ]);
    }

    public function edit(Request $request): View
    {
        return view('clientes.perfil', ['cliente' => $request->user()]);
    }

    public function update(ActualizarPerfilRequest $request): RedirectResponse
    {
        $request->user()->update($request->safe()->only(['nombre', 'apellidos', 'correo', 'telefono']));
        app(BitacoraService::class)->registrar($request->user(), 'USUARIOS', 'PERFIL', 'Datos personales actualizados', ['usuario_id' => $request->user()->id]);

        return redirect()->route('clientes.perfil')->with('status', 'Tu información se actualizó correctamente.');
    }
}
