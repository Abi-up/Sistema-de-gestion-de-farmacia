<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortadaController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route($request->user()->tipo_cuenta === User::CLIENTE ? 'clientes.inicio' : 'dashboard');
        }

        return $this->show();
    }

    public function show(): View
    {
        return view('welcome');
    }
}
