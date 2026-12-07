<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class LoteController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return [
            'portal:TRABAJADOR',
            new Middleware('permiso:inventario.consultar'),
        ];
    }

    /**
     * Consulta los lotes registrados en el inventario centralizado.
     */
    public function index(Request $request): JsonResponse|View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'medicamento_id' => ['nullable', 'integer', 'exists:medicamentos,id'],
            'estado' => ['nullable', 'in:DISPONIBLE,POR_CADUCAR,CADUCADO,CUARENTENA,AGOTADO'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $lotes = Lote::with([
            'medicamento.presentacion',
            'detalleRecepcion.recepcion.compra.proveedor',
        ])
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('numero_lote', 'like', '%'.$search.'%')
                        ->orWhereHas('medicamento', fn (Builder $med) => $med->buscar($search));
                });
            })
            ->when($filters['medicamento_id'] ?? null, fn (Builder $q, int $medId) => $q->where('medicamento_id', $medId))
            ->when($filters['estado'] ?? null, fn (Builder $q, string $estado) => $q->where('estado', $estado))
            ->orderBy('fecha_caducidad', 'asc')
            ->orderBy('id', 'asc')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->withQueryString();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($lotes);
        }

        return view('lotes.index', [
            'lotes' => $lotes,
        ]);
    }

    /**
     * Muestra la trazabilidad completa de un lote específico.
     */
    public function show(Request $request, int $id): JsonResponse|View
    {
        $lote = Lote::with([
            'medicamento.presentacion',
            'detalleRecepcion.recepcion.compra.proveedor',
            'cuarentenaUsuario',
            'movimientosInventario' => fn ($q) => $q->with('usuario')->orderByDesc('fecha_hora')->orderByDesc('id'),
            'estadoHistoriales' => fn ($q) => $q->with('usuario')->orderByDesc('fecha_hora')->orderByDesc('id'),
        ])->findOrFail($id);

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($lote);
        }

        return view('lotes.show', [
            'lote' => $lote,
        ]);
    }
}
