<?php

namespace App\Http\Controllers;

use App\Models\CajaTurno;
use App\Services\CajaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class CajaController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR', new Middleware('permiso:caja.consultar', only: ['index']),
            new Middleware('permiso:caja.abrir', only: ['abrir']), new Middleware('permiso:caja.cerrar', only: ['cerrar']),
            new Middleware('permiso:caja.movimientos', only: ['movimiento'])];
    }

    public function index(Request $request): View
    {
        $turnos = CajaTurno::where('usuario_id', $request->user()->id)->orderByDesc('id')->paginate(10);
        $abierta = CajaTurno::where('usuario_id', $request->user()->id)->whereNull('cierre')->with('movimientos')->first();

        return view('ventas.caja', compact('turnos', 'abierta'));
    }

    public function abrir(Request $request, CajaService $service): RedirectResponse
    {
        $data = $request->validate(['fondo' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999']]);
        $service->abrir($request->user(), (int) round($data['fondo'] * 100));

        return back()->with('status', 'Caja abierta.');
    }

    public function movimiento(Request $request, CajaService $service): RedirectResponse
    {
        $data = $request->validate(['tipo' => ['required', 'in:ENTRADA,SALIDA'], 'importe' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,99999999'], 'motivo' => ['required', 'string', 'max:500']]);
        $service->movimiento($request->user(), $data['tipo'], (int) round($data['importe'] * 100), $data['motivo']);

        return back()->with('status', 'Movimiento registrado.');
    }

    public function cerrar(Request $request, CajaService $service): RedirectResponse
    {
        $data = $request->validate(['contado' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999']]);
        $service->cerrar($request->user(), (int) round($data['contado'] * 100));

        return back()->with('status', 'Caja cerrada y arqueo registrado.');
    }
}
