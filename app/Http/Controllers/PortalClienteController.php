<?php

namespace App\Http\Controllers;

use App\Models\Apartado;
use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Promocion;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class PortalClienteController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('portal:CLIENTE', only: ['historial'])];
    }

    public function categorias(): View
    {
        $categorias = Categoria::where('activo', true)->whereHas('medicamentos', fn ($q) => $q->publicables())->orderBy('nombre')->get(['id', 'nombre']);

        return view('catalogo-publico.categorias', compact('categorias'));
    }

    public function promociones(): View
    {
        return view('catalogo-publico.promociones', ['promociones' => Promocion::vigentes()->with('medicamentos:id,nombre,activo')->orderByDesc('desde')->paginate(12)]);
    }

    public function contacto(): View
    {
        return view('catalogo-publico.contacto', ['datosFarmacia' => Configuracion::contactoPublico()]);
    }

    public function historial(Request $request): View
    {
        $apartados = Apartado::where('cliente_id', $request->user()->id)->whereIn('estado', ['ENTREGADO', 'CANCELADO', 'VENCIDO'])
            ->orderByDesc('fecha_apartado')->paginate(20);

        return view('clientes.historial', compact('apartados'));
    }
}
