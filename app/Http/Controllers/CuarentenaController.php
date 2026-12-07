<?php

namespace App\Http\Controllers;

use App\Exceptions\InventarioException;
use App\Http\Requests\LiberarCuarentenaRequest;
use App\Http\Requests\PonerCuarentenaRequest;
use App\Http\Requests\RechazarCuarentenaRequest;
use App\Models\Lote;
use App\Models\LoteEstadoHistorial;
use App\Services\CuarentenaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class CuarentenaController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return [
            'portal:TRABAJADOR',
            new Middleware('permiso:inventario.consultar', only: ['index']),
            new Middleware('permiso:inventario.gestionar', except: ['index']),
        ];
    }

    public function __construct(
        protected CuarentenaService $cuarentenaService
    ) {
    }

    /**
     * Consulta lotes retenidos en cuarentena y su historial de cambios de estado.
     */
    public function index(Request $request): JsonResponse|View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $lotesCuarentena = Lote::with(['medicamento.presentacion', 'cuarentenaUsuario'])
            ->where('estado', 'CUARENTENA')
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('numero_lote', 'like', '%'.$search.'%')
                        ->orWhere('motivo_cuarentena', 'like', '%'.$search.'%')
                        ->orWhereHas('medicamento', fn (Builder $med) => $med->buscar($search));
                });
            })
            ->orderBy('fecha_caducidad')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->withQueryString();

        $historial = LoteEstadoHistorial::with(['lote.medicamento', 'usuario'])
            ->whereIn('accion', ['INGRESO_CUARENTENA', 'LIBERACION', 'RECHAZO_DEFINITIVO'])
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'lotes' => $lotesCuarentena,
                'historial' => $historial,
            ]);
        }

        $lotesCandidatos = Lote::with('medicamento')
            ->whereIn('estado', ['DISPONIBLE', 'POR_CADUCAR', 'CADUCADO'])
            ->where('cantidad_disponible', '>', 0)
            ->orderBy('fecha_caducidad')
            ->get();

        return view('cuarentena.index', [
            'lotesCuarentena' => $lotesCuarentena,
            'lotesCandidatos' => $lotesCandidatos,
            'historial' => $historial,
        ]);
    }

    /**
     * Ingresa un lote a cuarentena.
     */
    public function store(PonerCuarentenaRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $lote = $this->cuarentenaService->ponerEnCuarentena(
                (int) $request->input('lote_id'),
                $request->user(),
                (string) $request->input('motivo'),
                $request->input('observaciones')
            );

            $message = "Lote {$lote->numero_lote} ingresado a cuarentena.";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'lote' => $lote,
                ], 201);
            }

            return redirect()->route('gestion.cuarentena.index')->with('status', $message);
        } catch (InventarioException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->withErrors(['cuarentena' => $e->getMessage()]);
        }
    }

    /**
     * Libera un lote autorizado desde cuarentena.
     */
    public function liberar(LiberarCuarentenaRequest $request, int $loteId): JsonResponse|RedirectResponse
    {
        try {
            $lote = $this->cuarentenaService->liberarDeCuarentena(
                $loteId,
                $request->user(),
                $request->boolean('integridad_verificada'),
                $request->boolean('condiciones_aceptacion'),
                (string) $request->input('observaciones')
            );

            $message = "Lote {$lote->numero_lote} liberado de cuarentena (estado actual: {$lote->estado}).";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'lote' => $lote,
                ]);
            }

            return redirect()->route('gestion.cuarentena.index')->with('status', $message);
        } catch (InventarioException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->withErrors(['cuarentena' => $e->getMessage()]);
        }
    }

    /**
     * Rechaza definitivamente un lote en cuarentena y da de baja sus existencias.
     */
    public function rechazar(RechazarCuarentenaRequest $request, int $loteId): JsonResponse|RedirectResponse
    {
        try {
            $lote = $this->cuarentenaService->rechazarDefinitivamente(
                $loteId,
                $request->user(),
                (string) $request->input('motivo'),
                $request->input('observaciones')
            );

            $message = "Lote {$lote->numero_lote} rechazado definitivamente y dado de baja del stock.";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'lote' => $lote,
                ]);
            }

            return redirect()->route('gestion.cuarentena.index')->with('status', $message);
        } catch (InventarioException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->withErrors(['cuarentena' => $e->getMessage()]);
        }
    }
}
