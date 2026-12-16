<?php

namespace App\Http\Controllers;

use App\Models\AceptacionPrivacidad;
use App\Models\User;
use App\Services\PrivacidadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrivacidadController extends Controller
{
    public function __construct(protected PrivacidadService $privacidad) {}

    public function integral(): View
    {
        return view('catalogo-publico.privacidad-integral', ['privacidad' => $this->privacidad]);
    }

    public function simplificado(): View
    {
        return view('catalogo-publico.privacidad-simplificado', ['privacidad' => $this->privacidad]);
    }

    public function vigente(): JsonResponse
    {
        return response()->json(['version' => $this->privacidad->version(), 'huella' => $this->privacidad->huella(),
            'estado' => $this->privacidad->publicado() ? 'PUBLICADO' : 'BORRADOR',
            'aceptacion_habilitada' => ! app()->environment('production') || $this->privacidad->publicado(),
            'integral_url' => route('privacidad.integral'), 'simplificado_url' => route('privacidad.simplificado')])
            ->header('Cache-Control', 'no-store')->header('X-Content-Type-Options', 'nosniff');
    }

    public function aceptar(Request $request): View
    {
        return view('auth.aceptar-privacidad', ['privacidad' => $this->privacidad,
            'aceptaciones' => AceptacionPrivacidad::where('usuario_id', $request->user()->id)->orderByDesc('aceptado_en')->get(['version', 'aceptado_en'])]);
    }

    public function guardarAceptacion(Request $request): RedirectResponse
    {
        $data = $request->validate([...$this->privacidad->reglas(), 'usuario_id' => ['prohibited'], 'aceptado_en' => ['prohibited']], $this->privacidad->mensajes());
        $this->privacidad->aceptar($request->user(), $data['privacidad_version'], $data['privacidad_huella']);

        return redirect()->route($request->user()->tipo_cuenta === User::CLIENTE ? 'clientes.inicio' : 'dashboard')->with('status', 'Aceptación registrada para tu cuenta.');
    }
}
