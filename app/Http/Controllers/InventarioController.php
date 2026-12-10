<?php

namespace App\Http\Controllers;

use App\Exceptions\InventarioException;
use App\Http\Requests\RegistrarAjusteRequest;
use App\Http\Requests\RegistrarMovimientoRequest;
use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Services\DisponibilidadApartadoService;
use App\Services\InventarioService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class InventarioController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return [
            'portal:TRABAJADOR',
            new Middleware('permiso:inventario.consultar', only: ['disponibilidad', 'stockTotal']),
            new Middleware('permiso:inventario.detalle', only: ['index', 'lotesFefo', 'movimientos', 'ajustes']),
            new Middleware('permiso:inventario.ajustar', only: ['createAjuste', 'storeAjuste', 'storeMovimiento']),
        ];
    }

    public function __construct(
        protected InventarioService $inventarioService
    ) {}

    public function disponibilidad(Request $request): View|JsonResponse
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $medicamentos = Medicamento::where('activo', true)->buscar($filters['q'] ?? null)->with('presentacion:id,nombre')
            ->orderBy('nombre')->paginate(20, ['id', 'nombre', 'principio_activo', 'presentacion_id', 'precio_venta', 'requiere_receta'])->withQueryString();
        $disponibilidad = app(DisponibilidadApartadoService::class)->obtenerDisponibilidadPorMedicamentos($medicamentos->pluck('id')->all());
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($medicamentos->through(fn (Medicamento $med): array => [
                'id' => $med->id, 'nombre' => $med->nombre, 'principio_activo' => $med->principio_activo,
                'presentacion' => $med->presentacion?->nombre, 'precio_venta' => $med->precio_venta,
                'requiere_receta' => $med->requiere_receta, 'disponible' => $disponibilidad[$med->id] ?? 0,
            ]));
        }

        return view('inventario.disponibilidad', compact('medicamentos', 'disponibilidad'));
    }

    /**
     * Consulta el catálogo de existencias y lotes disponibles.
     */
    public function index(Request $request): JsonResponse|View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'medicamento_id' => ['nullable', 'integer', 'exists:medicamentos,id'],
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
            ->when(($filters['vista'] ?? '') === 'por_caducar', fn (Builder $query): Builder => $query->vendibles()->whereDate('fecha_caducidad', '<=', today()->addDays(30)->toDateString()))
            ->when(($filters['vista'] ?? '') === 'caducados', fn (Builder $query): Builder => $query->where(fn (Builder $nested): Builder => $nested->whereDate('fecha_caducidad', '<=', today()->toDateString())->orWhere('estado', 'CADUCADO')))
            ->when(($filters['vista'] ?? '') === 'cuarentena', fn (Builder $query): Builder => $query->where('estado', 'CUARENTENA'))
            ->when(($filters['vista'] ?? '') === 'agotados', fn (Builder $query): Builder => $query->where('cantidad_disponible', 0))
            ->orderBy('fecha_caducidad', 'asc')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 25))->withQueryString();

        return ($request->is('api/*') || $request->expectsJson())
            ? response()->json($lotes)
            : view('inventario.index', ['lotes' => $lotes]);
    }

    /**
     * Consulta el historial completo de movimientos de inventario (Kardex).
     */
    public function movimientos(Request $request): JsonResponse|View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'tipo_movimiento' => ['nullable', 'in:ENTRADA,SALIDA,AJUSTE,DEVOLUCION'],
            'lote_id' => ['nullable', 'integer', 'exists:lotes,id'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $movimientos = MovimientoInventario::with([
            'lote.medicamento.presentacion',
            'usuario',
            'detalleRecepcion.recepcion',
        ])
            ->when($filters['tipo_movimiento'] ?? null, fn (Builder $q, string $tipo) => $q->where('tipo_movimiento', $tipo))
            ->when($filters['lote_id'] ?? null, fn (Builder $q, int $loteId) => $q->where('lote_id', $loteId))
            ->when($filters['desde'] ?? null, fn (Builder $q, string $desde) => $q->where('fecha_hora', '>=', $desde.' 00:00:00'))
            ->when($filters['hasta'] ?? null, fn (Builder $q, string $hasta) => $q->where('fecha_hora', '<=', $hasta.' 23:59:59'))
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('motivo', 'like', '%'.$search.'%')
                        ->orWhereHas('lote', function (Builder $lote) use ($search): void {
                            $lote->where('numero_lote', 'like', '%'.$search.'%')
                                ->orWhereHas('medicamento', fn (Builder $med) => $med->buscar($search));
                        });
                });
            })
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 25))
            ->withQueryString();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($movimientos);
        }

        return view('inventario.movimientos', [
            'movimientos' => $movimientos,
        ]);
    }

    /**
     * Consulta el historial de ajustes manuales de inventario.
     */
    public function ajustes(Request $request): JsonResponse|View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'lote_id' => ['nullable', 'integer', 'exists:lotes,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $ajustes = MovimientoInventario::with(['lote.medicamento.presentacion', 'usuario'])
            ->where('tipo_movimiento', 'AJUSTE')
            ->when($filters['lote_id'] ?? null, fn (Builder $q, int $loteId) => $q->where('lote_id', $loteId))
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('motivo', 'like', '%'.$search.'%')
                        ->orWhereHas('lote', function (Builder $lote) use ($search): void {
                            $lote->where('numero_lote', 'like', '%'.$search.'%')
                                ->orWhereHas('medicamento', fn (Builder $med) => $med->buscar($search));
                        });
                });
            })
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 25))
            ->withQueryString();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($ajustes);
        }

        return view('inventario.ajustes', [
            'ajustes' => $ajustes,
        ]);
    }

    /**
     * Muestra el formulario para registrar un ajuste manual autorizado.
     */
    public function createAjuste(Request $request): View
    {
        $lotes = Lote::with('medicamento.presentacion')
            ->orderBy('fecha_caducidad')
            ->orderBy('id')
            ->get();

        return view('inventario.ajuste-create', [
            'lotes' => $lotes,
            'loteSeleccionado' => $request->query('lote_id'),
        ]);
    }

    /**
     * Registra un ajuste manual autorizado de inventario.
     */
    public function storeAjuste(RegistrarAjusteRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $movimiento = $this->inventarioService->registrarAjusteManual(
                (int) $request->input('lote_id'),
                $request->user(),
                (string) $request->input('tipo_ajuste'),
                (int) $request->input('cantidad'),
                (string) $request->input('motivo')
            );

            $message = 'Ajuste de inventario registrado correctamente.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'movimiento' => $movimiento->load('lote'),
                ], 201);
            }

            return redirect()
                ->route('gestion.inventario.ajustes')
                ->with('status', $message);
        } catch (InventarioException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->withErrors(['ajuste' => $e->getMessage()]);
        }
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
        try {
            $lotes = $this->inventarioService->obtenerLotesDisponiblesFEFO($medicamentoId, $cantidad);

            return response()->json($lotes);
        } catch (InventarioException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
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
