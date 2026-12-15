<?php

namespace App\Http\Controllers;

use App\Exceptions\InventarioException;
use App\Exceptions\RecetaException;
use App\Exceptions\VentaException;
use App\Http\Requests\CancelarVentaRequest;
use App\Http\Requests\ProcesarVentaRequest;
use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\Receta;
use App\Models\Venta;
use App\Services\DisponibilidadApartadoService;
use App\Services\VentaService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class VentaController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR',
            new Middleware('permiso:ventas.consultar', only: ['index', 'show']),
            new Middleware('permiso:ventas.registrar', only: ['create', 'store']),
            new Middleware('permiso:ventas.cancelar', only: ['cancelar'])];
    }

    public function __construct(protected VentaService $ventaService) {}

    public function index(Request $request): JsonResponse|View
    {
        $filters = $request->validate([
            'estado' => ['nullable', 'in:COMPLETADA,CANCELADA,DEVUELTA_PARCIAL,DEVUELTA_TOTAL'],
            'folio' => ['nullable', 'string', 'max:100'], 'fecha' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);
        $ventas = Venta::accesiblesPor($request->user())->with('usuario:id,nombre,apellidos')->withCount('detalles')
            ->when($filters['estado'] ?? null, fn ($q, $value) => $q->where('estado', $value))
            ->when($filters['folio'] ?? null, fn ($q, $value) => $q->where('folio', 'like', '%'.$value.'%'))
            ->when($filters['fecha'] ?? null, fn ($q, $value) => $q->whereDate('fecha_hora', $value))
            ->orderByDesc('fecha_hora')->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 20))->withQueryString();
        if ($request->is('api/*') || $request->expectsJson()) {
            $ventas->getCollection()->load(['detalles.medicamento', 'recetas:id,folio']);

            return response()->json($ventas);
        }

        return view('ventas.index', compact('ventas'));
    }

    public function create(): View
    {
        $medicamentos = Medicamento::with('presentacion')->where('activo', true)
            ->whereNotNull('precio_venta')->conStockDisponible()->orderBy('nombre')->get();
        $disponibilidad = app(DisponibilidadApartadoService::class)
            ->obtenerDisponibilidadPorMedicamentos($medicamentos->modelKeys());
        $recetas = Receta::whereDate('fecha_emision', '>=', today()->subDays(30))
            ->whereDate('fecha_emision', '<=', today())->orderByDesc('id')->get(['id', 'folio']);

        $lotes = Lote::whereIn('estado', ['DISPONIBLE', 'POR_CADUCAR'])->whereDate('fecha_caducidad', '>', today())->where('cantidad_disponible', '>', 0)->orderBy('fecha_caducidad')->orderBy('id')->get(['id', 'medicamento_id', 'numero_lote', 'fecha_caducidad', 'cantidad_disponible']);

        return view('ventas.create', ['lotes' => $lotes, 'medicamentos' => $medicamentos, 'disponibilidad' => $disponibilidad,
            'recetas' => $recetas, 'token' => (string) Str::uuid()]);
    }

    public function show(Request $request, int $id): JsonResponse|View
    {
        $venta = Venta::accesiblesPor($request->user())->with(['usuario:id,nombre,apellidos', 'detalles.medicamento.presentacion', 'detalles.ventasLotes.lote:id,medicamento_id,numero_lote,fecha_caducidad',
            'recetas.detalles', 'devoluciones.detalles', 'apartado'])->findOrFail($id);

        return $request->is('api/*') || $request->expectsJson()
            ? response()->json($venta) : view('ventas.show', compact('venta'));
    }

    public function store(ProcesarVentaRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $token = $data['token_operacion'] ?? null;
        $huella = hash('sha256', json_encode([
            $request->user()->id, array_map(fn (array $item): array => [
                (int) $item['medicamento_id'], (int) ($item['lote_id'] ?? 0), (int) $item['cantidad'], (float) ($item['descuento'] ?? 0),
            ], $data['items']), $data['receta_ids'] ?? [],
            (float) ($data['descuento_global'] ?? 0), (float) ($data['tasa_impuesto'] ?? 0),
        ], JSON_THROW_ON_ERROR));
        try {
            try {
                $venta = DB::transaction(function () use ($data, $request, $token, $huella): Venta {
                    if ($token && ($existing = Venta::where('token_operacion', $token)->first())) {
                        return $this->repeatedSale($existing, $request, $huella);
                    }
                    $medicamentos = Medicamento::whereIn('id', array_column($data['items'], 'medicamento_id'))
                        ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                    $items = array_map(function (array $item) use ($medicamentos): array {
                        $medicamento = $medicamentos->get($item['medicamento_id']);
                        if (! $medicamento || $medicamento->precio_venta === null) {
                            throw new VentaException('Todos los medicamentos deben tener precio de venta definido.');
                        }
                        $item['precio_unitario'] = $medicamento->precio_venta;

                        return $item;
                    }, $data['items']);
                    $venta = $this->ventaService->procesarVenta($request->user(), $items, $data['receta_ids'] ?? [],
                        (float) ($data['descuento_global'] ?? 0), (float) ($data['tasa_impuesto'] ?? 0));
                    if ($token) {
                        $venta->forceFill(['token_operacion' => $token, 'huella_operacion' => $huella])->save();
                    }

                    return $venta;
                });
            } catch (QueryException $e) {
                $existing = $token && in_array((string) $e->getCode(), ['23000', '23505'], true)
                    ? Venta::where('token_operacion', $token)->first() : null;
                if (! $existing) {
                    throw $e;
                }
                $venta = $this->repeatedSale($existing, $request, $huella);
            }

            $venta->load(['usuario:id,nombre,apellidos', 'recetas:id,folio', 'detalles.ventasLotes.lote:id,medicamento_id,numero_lote,fecha_caducidad']);

            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => 'Venta registrada.', 'venta' => $venta], 201)
                : redirect()->route('gestion.ventas.show', $venta->id)->with('status', 'Venta registrada. Entrega el ticket al cliente.');
        } catch (VentaException|InventarioException|RecetaException|InvalidArgumentException $e) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->withErrors(['venta' => $e->getMessage()]);
        }
    }

    protected function repeatedSale(Venta $venta, Request $request, string $huella): Venta
    {
        if ($venta->usuario_id !== $request->user()->id || $venta->huella_operacion !== $huella) {
            throw new VentaException('La operación ya se utilizó con otros datos. Inicia una nueva venta.');
        }

        return $venta->load(['detalles.medicamento', 'detalles.ventasLotes.lote:id,medicamento_id,numero_lote,fecha_caducidad']);
    }

    public function cancelar(CancelarVentaRequest $request, int $id): JsonResponse|RedirectResponse
    {
        Venta::accesiblesPor($request->user())->findOrFail($id);
        try {
            $venta = $this->ventaService->cancelarVenta($id, $request->user(), $request->validated('motivo'));

            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => 'Venta cancelada.', 'venta' => $venta])
                : redirect()->route('gestion.ventas.show', $id)->with('status', 'Venta cancelada; inventario reintegrado.');
        } catch (VentaException|InventarioException $e) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['venta' => $e->getMessage()]);
        }
    }
}
