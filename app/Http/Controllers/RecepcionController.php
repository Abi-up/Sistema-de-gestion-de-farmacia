<?php

namespace App\Http\Controllers;

use App\Exceptions\CompraException;
use App\Exceptions\InventarioException;
use App\Http\Requests\RegistrarRecepcionRequest;
use App\Models\Compra;
use App\Models\Recepcion;
use App\Services\CompraService;
use App\Services\RecepcionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class RecepcionController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return [
            'portal:TRABAJADOR',
            new Middleware('permiso:compras.consultar', only: ['index', 'show', 'pendientes']),
            new Middleware('permiso:compras.gestionar', except: ['index', 'show', 'pendientes']),
        ];
    }

    public function __construct(
        protected RecepcionService $recepcionService,
        protected CompraService $compraService
    ) {
    }

    /**
     * Consulta el historial de recepciones registradas y las órdenes pendientes.
     */
    public function index(Request $request): JsonResponse|View
    {
        $filters = $request->validate([
            'compra_id' => ['nullable', 'integer', 'exists:compras,id'],
            'estado' => ['nullable', 'in:RECIBIDO,CON_OBSERVACIONES,RECHAZADO'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $compraId = $filters['compra_id'] ?? null;
        $estado = $filters['estado'] ?? null;
        $search = $filters['q'] ?? null;

        $recepciones = Recepcion::with(['compra.proveedor', 'usuario', 'detalles.detalleCompra.medicamento'])
            ->withCount('detalles')
            ->when($compraId, fn (Builder $q) => $q->where('compra_id', (int) $compraId))
            ->when($estado, fn (Builder $q) => $q->where('estado', $estado))
            ->when($search, function (Builder $query, string $term): void {
                $query->where(function (Builder $nested) use ($term): void {
                    $nested->where('folio', 'like', '%'.$term.'%')
                        ->orWhereHas('compra', fn (Builder $compra) => $compra->where('folio', 'like', '%'.$term.'%')
                            ->orWhereHas('proveedor', fn (Builder $prov) => $prov->where('nombre', 'like', '%'.$term.'%')));
                });
            })
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->withQueryString();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($recepciones);
        }

        $ordenesPendientes = Compra::with(['proveedor'])
            ->withCount('detalles')
            ->whereIn('estado', ['PENDIENTE', 'PARCIAL'])
            ->orderBy('fecha')
            ->orderBy('id')
            ->limit(25)
            ->get();

        return view('recepciones.index', [
            'recepciones' => $recepciones,
            'ordenesPendientes' => $ordenesPendientes,
        ]);
    }

    /**
     * Lista las órdenes de compra pendientes o parciales listas para recibir mercancía.
     */
    public function pendientes(): JsonResponse
    {
        $compras = Compra::with(['proveedor', 'detalles.medicamento'])
            ->whereIn('estado', ['PENDIENTE', 'PARCIAL'])
            ->orderBy('fecha')
            ->get()
            ->map(function (Compra $compra): array {
                return [
                    'id' => $compra->id,
                    'folio' => $compra->folio,
                    'fecha' => $compra->fecha?->toDateString(),
                    'estado' => $compra->estado,
                    'proveedor' => $compra->proveedor?->nombre,
                    'partidas' => $compra->detalles->map(function ($detalle): array {
                        $recibida = $this->compraService->obtenerCantidadRecibidaPorDetalle($detalle);

                        return [
                            'detalle_compra_id' => $detalle->id,
                            'medicamento_id' => $detalle->medicamento_id,
                            'medicamento' => $detalle->medicamento?->nombre,
                            'cantidad_solicitada' => (int) $detalle->cantidad_solicitada,
                            'cantidad_recibida' => $recibida,
                            'cantidad_pendiente' => max(0, (int) $detalle->cantidad_solicitada - $recibida),
                        ];
                    }),
                ];
            });

        return response()->json(['ordenes_pendientes' => $compras]);
    }

    /**
     * Muestra el formulario para registrar una recepción física vinculada a una compra.
     */
    public function create(int $compraId): View|RedirectResponse
    {
        $compra = Compra::with(['proveedor', 'detalles.medicamento.presentacion'])
            ->findOrFail($compraId);

        if (in_array($compra->estado, ['CANCELADA', 'RECIBIDA'], true)) {
            return redirect()
                ->route('gestion.compras.show', $compra->id)
                ->withErrors(['compra' => "La orden {$compra->folio} en estado {$compra->estado} no admite nuevas recepciones."]);
        }

        $partidasPendientes = $compra->detalles->map(function ($detalle): array {
            $recibida = $this->compraService->obtenerCantidadRecibidaPorDetalle($detalle);
            $pendiente = max(0, (int) $detalle->cantidad_solicitada - $recibida);

            return [
                'detalle_compra_id' => $detalle->id,
                'medicamento_id' => $detalle->medicamento_id,
                'medicamento' => $detalle->medicamento->nombre ?? 'N/A',
                'presentacion' => $detalle->medicamento->presentacion->nombre ?? '',
                'cantidad_solicitada' => (int) $detalle->cantidad_solicitada,
                'cantidad_recibida_acumulada' => $recibida,
                'cantidad_pendiente' => $pendiente,
                'precio_unitario' => (float) $detalle->precio_unitario,
            ];
        })->filter(fn (array $item): bool => $item['cantidad_pendiente'] > 0)->values();

        return view('recepciones.create', [
            'compra' => $compra,
            'partidasPendientes' => $partidasPendientes,
            'tokenOperacion' => old('token_operacion', (string) Str::uuid()),
        ]);
    }

    /**
     * Muestra el detalle completo de una recepción registrada.
     */
    public function show(Request $request, int $id): JsonResponse|View
    {
        $recepcion = Recepcion::with([
            'compra.proveedor',
            'usuario',
            'detalles.detalleCompra.medicamento.presentacion',
            'detalles.lotes',
            'detalles.movimientosInventario.lote',
        ])->findOrFail($id);

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($recepcion);
        }

        return view('recepciones.show', [
            'recepcion' => $recepcion,
        ]);
    }

    /**
     * Registra una entrega física (total o parcial) de una compra.
     */
    public function store(RegistrarRecepcionRequest $request, int $compraId): JsonResponse|RedirectResponse
    {
        $partidas = collect($request->input('partidas', []))
            ->filter(fn (array $item): bool => (int) ($item['cantidad_recibida'] ?? 0) > 0)
            ->values()
            ->all();

        try {
            $recepcion = $this->recepcionService->registrarRecepcion(
                $compraId,
                $request->user(),
                $partidas,
                $request->input('observaciones'),
                $request->input('estado', 'RECIBIDO'),
                $request->input('token_operacion')
            );

            $message = 'Recepción de mercancía registrada exitosamente.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'recepcion' => $recepcion,
                ], 201);
            }

            return redirect()
                ->route('gestion.recepciones.show', $recepcion->id)
                ->with('status', $message);
        } catch (CompraException|InventarioException|InvalidArgumentException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->withErrors(['recepcion' => $e->getMessage()]);
        }
    }
}
