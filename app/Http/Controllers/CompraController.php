<?php

namespace App\Http\Controllers;

use App\Exceptions\CompraException;
use App\Http\Requests\CancelarCompraRequest;
use App\Http\Requests\CrearCompraRequest;
use App\Models\Compra;
use App\Models\Medicamento;
use App\Models\Proveedor;
use App\Services\CompraService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use InvalidArgumentException;

class CompraController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return [
            'portal:TRABAJADOR',
            new Middleware('permiso:compras.consultar', only: ['index', 'show']),
            new Middleware('permiso:compras.gestionar', except: ['index', 'show']),
        ];
    }

    public function __construct(
        protected CompraService $compraService
    ) {
    }

    /**
     * Lista las órdenes de compra registradas.
     */
    public function index(Request $request): JsonResponse|View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'in:PENDIENTE,PARCIAL,RECIBIDA,CANCELADA'],
            'proveedor_id' => ['nullable', 'integer', 'exists:proveedores,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $estado = $filters['estado'] ?? null;
        $proveedorId = $filters['proveedor_id'] ?? null;
        $search = $filters['q'] ?? null;

        $compras = Compra::with(['proveedor', 'usuario'])
            ->withCount(['detalles', 'recepciones'])
            ->when($search, function (Builder $query, string $term): void {
                $query->where(function (Builder $nested) use ($term): void {
                    $nested->where('folio', 'like', '%'.$term.'%')
                        ->orWhereHas('proveedor', fn (Builder $prov) => $prov->where('nombre', 'like', '%'.$term.'%'));
                    if (ctype_digit($term)) {
                        $nested->orWhere('id', (int) $term);
                    }
                });
            })
            ->when($estado, fn (Builder $q) => $q->where('estado', strtoupper((string) $estado)))
            ->when($proveedorId, fn (Builder $q) => $q->where('proveedor_id', (int) $proveedorId))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->withQueryString();

        if ($request->is('api/*') || $request->expectsJson()) {
            $compras->getCollection()->load('detalles.medicamento');

            return response()->json($compras);
        }

        return view('compras.index', [
            'compras' => $compras,
            'proveedores' => Proveedor::orderBy('nombre')->get(['id', 'nombre', 'activo']),
        ]);
    }

    /**
     * Muestra el formulario para crear una nueva orden de compra.
     */
    public function create(Request $request): View
    {
        $proveedores = Proveedor::where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'rfc']);

        $medicamentos = Medicamento::with('presentacion:id,nombre')
            ->where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'principio_activo', 'presentacion_id', 'codigo_barras']);

        return view('compras.create', [
            'proveedores' => $proveedores,
            'medicamentos' => $medicamentos,
            'proveedorSeleccionado' => $request->query('proveedor_id'),
        ]);
    }

    /**
     * Muestra el detalle de una orden de compra y sus cantidades pendientes.
     */
    public function show(Request $request, int $id): JsonResponse|View
    {
        $compra = Compra::with([
            'proveedor',
            'usuario',
            'detalles.medicamento.presentacion',
            'recepciones.usuario',
            'recepciones.detalles.detalleCompra.medicamento',
        ])->findOrFail($id);

        $detallesConPendientes = $compra->detalles->map(function ($detalle) {
            $recibida = $this->compraService->obtenerCantidadRecibidaPorDetalle($detalle);
            $pendiente = max(0, (int) $detalle->cantidad_solicitada - $recibida);

            return [
                'id' => $detalle->id,
                'medicamento_id' => $detalle->medicamento_id,
                'medicamento' => $detalle->medicamento->nombre ?? 'N/A',
                'presentacion' => $detalle->medicamento->presentacion->nombre ?? '',
                'cantidad_solicitada' => (int) $detalle->cantidad_solicitada,
                'cantidad_recibida' => $recibida,
                'precio_unitario' => (float) $detalle->precio_unitario,
                'subtotal' => (float) $detalle->subtotal,
                'cantidad_pendiente' => $pendiente,
            ];
        });

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'compra' => $compra,
                'partidas' => $detallesConPendientes,
            ]);
        }

        return view('compras.show', [
            'compra' => $compra,
            'partidas' => $detallesConPendientes,
        ]);
    }

    /**
     * Crea una nueva orden de compra a proveedor calculando totales en el servidor.
     */
    public function store(CrearCompraRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $compra = $this->compraService->crearOrdenCompra(
                (int) $request->input('proveedor_id'),
                $request->user(),
                $request->input('partidas'),
                $request->input('fecha'),
                $request->input('observaciones')
            );

            $message = 'Orden de compra creada exitosamente.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'compra' => $compra,
                ], 201);
            }

            return redirect()
                ->route('gestion.compras.show', $compra->id)
                ->with('status', $message);
        } catch (CompraException|InvalidArgumentException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->withErrors(['compra' => $e->getMessage()]);
        }
    }

    /**
     * Cancela una orden de compra pendiente.
     */
    public function cancelar(CancelarCompraRequest $request, int $id): JsonResponse|RedirectResponse
    {
        try {
            $compra = $this->compraService->cancelarCompra(
                $id,
                $request->user(),
                $request->input('motivo')
            );

            $message = 'Orden de compra cancelada exitosamente.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'compra' => $compra,
                ]);
            }

            return redirect()
                ->route('gestion.compras.show', $compra->id)
                ->with('status', $message);
        } catch (CompraException|InvalidArgumentException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['compra' => $e->getMessage()]);
        }
    }
}
