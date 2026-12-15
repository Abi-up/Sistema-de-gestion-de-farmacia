<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Models\Promocion;
use App\Models\User;
use App\Services\BitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdministracionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR', new Middleware('permiso:configuracion.consultar', only: ['configuracion']),
            new Middleware('permiso:configuracion.editar', only: ['guardarConfiguracion']),
            new Middleware('permiso:clientes.gestionar', only: ['clientes', 'estadoCliente']),
            new Middleware('permiso:promociones.gestionar', only: ['promociones', 'guardarPromocion'])];
    }

    public function configuracion(): View
    {
        return view('admin.configuracion', ['valores' => Configuracion::pluck('valor', 'clave')]);
    }

    public function guardarConfiguracion(Request $request): RedirectResponse
    {
        $data = $request->validate(['nombre_farmacia' => ['prohibited'], 'telefono' => ['nullable', 'string', 'max:30'],
            'horario' => ['nullable', 'string', 'max:255'], 'direccion' => ['nullable', 'string', 'max:255']]);
        DB::transaction(function () use ($request, $data): void {
            foreach (collect($data)->except('nombre_farmacia') as $key => $value) {
                Configuracion::updateOrCreate(['clave' => $key], ['valor' => $value ?? '']);
            }
            app(BitacoraService::class)->registrar($request->user(), 'CONFIGURACION', 'ACTUALIZAR', 'Datos públicos de la farmacia actualizados', ['campos' => array_keys($data)]);
        });

        return back()->with('status', 'Configuración actualizada.');
    }

    public function clientes(Request $request): View
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $clientes = User::where('tipo_cuenta', User::CLIENTE)->when($data['q'] ?? null, fn ($q, $value) => $q->where(fn ($q) => $q->where('nombre', 'like', '%'.$value.'%')->orWhere('correo', 'like', '%'.$value.'%')))->orderBy('nombre')->paginate(20)->withQueryString();

        return view('admin.clientes', compact('clientes'));
    }

    public function estadoCliente(Request $request, User $cliente): RedirectResponse
    {
        abort_unless($cliente->tipo_cuenta === User::CLIENTE, 404);
        $data = $request->validate(['estado' => ['required', 'in:ACTIVO,INACTIVO']]);
        DB::transaction(function () use ($request, $cliente, $data): void {
            $cliente = User::whereKey($cliente->id)->lockForUpdate()->firstOrFail();
            $cliente->forceFill(['estado' => $data['estado'], 'session_version' => $cliente->session_version + 1, 'remember_token' => null])->save();
            app(BitacoraService::class)->registrar($request->user(), 'USUARIOS', 'ESTADO_CLIENTE', 'Estado de cuenta de cliente actualizado', ['usuario_id' => $cliente->id, 'estado' => $data['estado']]);
        });

        return back()->with('status', 'Cuenta actualizada; su historial se conserva.');
    }

    public function promociones(): View
    {
        return view('admin.promociones', ['promociones' => Promocion::orderByDesc('id')->paginate(20)]);
    }

    public function guardarPromocion(Request $request): RedirectResponse
    {
        $data = $request->validate(['id' => ['nullable', 'integer', 'exists:promociones,id'], 'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['required', 'string', 'max:2000'], 'desde' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'], 'hasta' => ['required', 'date_format:Y-m-d', 'after_or_equal:desde', 'after_or_equal:today'], 'activo' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $data): void {
            $promo = Promocion::updateOrCreate(['id' => $data['id'] ?? null], collect($data)->except('id')->all());
            app(BitacoraService::class)->registrar($request->user(), 'PROMOCIONES', 'GUARDAR', 'Publicación de promoción actualizada', ['promocion_id' => $promo->id]);
        });

        return back()->with('status', 'Promoción guardada. Solo se publica durante su vigencia.');
    }
}
