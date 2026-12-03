<?php

namespace App\Http\Controllers;

use App\Exceptions\InventarioException;
use App\Http\Requests\RegistrarMovimientoRequest;
use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Services\InventarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class InventarioController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR',
            new Middleware('permiso:inventario.consultar', only: ['index', 'stockTotal', 'lotesFefo']),
            new Middleware('permiso:inventario.gestionar', except: ['index', 'stockTotal', 'lotesFefo'])];
    }

    public function __construct(
        protected InventarioService $inventarioService
    ) {
    }

    /**
     * Consulta el catálogo de existencias y lotes disponibles.
     */
    public function index(Request $request): JsonResponse|View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'], 'medicamento_id' => ['nullable', 'integer', 'exists:medicamentos,id'],
            'estado' => ['nullable', 'in:DISPONIBLE,POR_CADUCAR,CADUCADO,CUARENTENA,AGOTADO'],
            'vista' => ['nullable', 'in:disponibles,por_caducar,caducados,cuarentena,agotados'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $medicamentoId = $request->query('medicamento_id');
        $estado = $request->query('estado');

        $lotes = Lote::with(['medicamento.categoria', 'medicamento.presentacion'])
            ->when($filters['q'] ?? null, fn (Builder $query, string $search): Builder => $query->whereHas('medicamento', fn (Builder $medication): Builder => $medication->buscar($search)))
            ->when($medicamentoId, fn ($q) => $q->where('medicamento_id', (int) $medicamentoId))
            ->when($estado, fn ($q) => $q->where('estado', strtoupper((string) $estado)))
            ->when(($filters['vista'] ?? '') === 'disponibles', fn (Builder $query): Builder => $query->vendibles())
            ->when(($filters['vista'] ?? '') === 'por_caducar', fn (Builder $query): Builder => $query->vendibles()->where('fecha_caducidad', '<=', today()->addDays(30)->toDateString()))
            ->when(($filters['vista'] ?? '') === 'caducados', fn (Builder $query): Builder => $query->where(fn (Builder $nested): Builder => $nested->where('fecha_caducidad', '<=', today()->toDateString())->orWhere('estado', 'CADUCADO')))
            ->when(($filters['vista'] ?? '') === 'cuarentena', fn (Builder $query): Builder => $query->where('estado', 'CUARENTENA'))
            ->when(($filters['vista'] ?? '') === 'agotados', fn (Builder $query): Builder => $query->where('cantidad_disponible', 0))
            ->orderBy('fecha_caducidad', 'asc')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 25))->withQueryString();

        return ($request->is('api/*') || $request->expectsJson()) ? response()->json($lotes) : view('inventario.index', ['lotes' => $lotes]);
    }

    /**
     * Consulta el stock vendible total de un medicamento.
     */
    public function stockTotal(int $medicamentoId): JsonResponse
    {
        $medicamento = Medicamento::findOrFail($medicamentoId);
        $stock = $this->inventarioService->obtenerStockTotal($medicamento);

        return response()->json([
            'medicamento_id' => $medicamento->id,
            'nombre' => $medicamento->nombre,
            'stock_total_disponible' => $stock,
        ]);
    }

    /**
     * Consulta lotes disponibles mediante FEFO para un medicamento.
     */
    public function lotesFefo(Request $request, int $medicamentoId): JsonResponse
    {
        $cantidad = (int) $request->query('cantidad', 0);
        $lotes = $this->inventarioService->obtenerLotesDisponiblesFEFO($medicamentoId, $cantidad);

        return response()->json($lotes);
    }

    /**
     * Registra un movimiento de inventario (ENTRADA, SALIDA, AJUSTE, DEVOLUCION).
     */
    public function storeMovimiento(RegistrarMovimientoRequest $request): JsonResponse
    {
        $lote = Lote::findOrFail((int) $request->input('lote_id'));

        try {
            $movimiento = $this->inventarioService->registrarMovimiento(
                $lote,
                $request->user(),
                $request->input('tipo_movimiento'),
                (int) $request->input('cantidad'),
                $request->input('motivo'),
                $request->input('detalle_recepcion_id') ? (int) $request->input('detalle_recepcion_id') : null,
                $request->input('detalle_venta_id') ? (int) $request->input('detalle_venta_id') : null,
                $request->input('detalle_devolucion_id') ? (int) $request->input('detalle_devolucion_id') : null
            );

            return response()->json([
                'message' => 'Movimiento de inventario registrado exitosamente.',
                'movimiento' => $movimiento->load('lote'),
            ], 201);
        } catch (InventarioException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
