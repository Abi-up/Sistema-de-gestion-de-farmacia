<?php

namespace App\Http\Controllers;

use App\Exceptions\DevolucionException;
use App\Exceptions\InventarioException;
use App\Http\Requests\ProcesarDevolucionRequest;
use App\Models\DetalleDevolucion;
use App\Models\Devolucion;
use App\Models\Venta;
use App\Services\DevolucionService;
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

class DevolucionController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR',
            new Middleware('permiso:devoluciones.consultar', only: ['index', 'show']),
            new Middleware('permiso:devoluciones.registrar', except: ['index', 'show'])];
    }

    public function __construct(
        protected DevolucionService $devolucionService
    ) {}

    public function nueva(Request $request): View
    {
        $filters = $request->validate(['folio' => ['nullable', 'string', 'max:100']]);
        $ventas = Venta::accesiblesPor($request->user())->whereIn('estado', ['COMPLETADA', 'DEVUELTA_PARCIAL'])
            ->when($filters['folio'] ?? null, fn ($query, $folio) => $query->where('folio', 'like', '%'.$folio.'%'))
            ->orderByDesc('fecha_hora')->paginate(15)->withQueryString();

        return view('devoluciones.nueva', compact('ventas'));
    }

    /**
     * Consulta el listado de devoluciones registradas.
     */
    public function index(Request $request): JsonResponse|View
    {
        $request->validate(['venta_id' => ['nullable', 'integer', 'exists:ventas,id'],
            'estado' => ['nullable', 'in:SOLICITADA,APROBADA,RECHAZADA,PROCESADA'],
            'per_page' => ['nullable', 'integer', 'between:1,100']]);
        $ventaId = $request->query('venta_id');
        $estado = $request->query('estado');

        $devoluciones = Devolucion::whereHas('venta', fn ($q) => $q->accesiblesPor($request->user()))->with(['venta', 'usuario:id,nombre,apellidos', 'detalles.ventaLote.lote.medicamento', 'detalles.ventaLote.lote:id,medicamento_id,numero_lote,fecha_caducidad'])
            ->when($ventaId, fn ($q) => $q->where('venta_id', (int) $ventaId))
            ->when($estado, fn ($q) => $q->where('estado', strtoupper((string) $estado)))
            ->orderBy('fecha_hora', 'desc')
            ->paginate((int) $request->query('per_page', 20))->withQueryString();

        return $request->is('api/*') || $request->expectsJson()
            ? response()->json($devoluciones) : view('devoluciones.index', compact('devoluciones'));
    }

    /**
     * Muestra el detalle de una devolución.
     */
    public function show(Request $request, int $id): JsonResponse|View
    {
        $devolucion = Devolucion::whereHas('venta', fn ($q) => $q->accesiblesPor($request->user()))->with([
            'venta.detalles.medicamento',
            'usuario',
            'detalles.ventaLote.lote.medicamento',
            'detalles.ventaLote.lote:id,medicamento_id,numero_lote,fecha_caducidad',
        ])->findOrFail($id);

        return $request->is('api/*') || $request->expectsJson()
            ? response()->json($devolucion) : view('devoluciones.show', compact('devolucion'));
    }

    public function create(Request $request, int $ventaId): View
    {
        $venta = Venta::accesiblesPor($request->user())->with(['detalles.ventasLotes.lote.medicamento', 'detalles.ventasLotes.lote:id,medicamento_id,numero_lote,fecha_caducidad'])->findOrFail($ventaId);
        $devueltas = DetalleDevolucion::whereHas('devolucion', fn ($q) => $q
            ->where('venta_id', $ventaId)->whereIn('estado', ['APROBADA', 'PROCESADA']))
            ->selectRaw('venta_lote_id, SUM(cantidad) as cantidad_devuelta')
            ->groupBy('venta_lote_id')->pluck('cantidad_devuelta', 'venta_lote_id');

        return view('devoluciones.create', ['venta' => $venta, 'devueltas' => $devueltas, 'token' => (string) Str::uuid()]);
    }

    /**
     * Procesa una devolución sobre una venta determinada.
     */
    public function store(ProcesarDevolucionRequest $request, int $ventaId): JsonResponse|RedirectResponse
    {
        Venta::accesiblesPor($request->user())->findOrFail($ventaId);
        $data = $request->validated();
        $token = $data['token_operacion'] ?? null;
        unset($data['token_operacion']);
        $huella = hash('sha256', json_encode([$request->user()->id, $ventaId, $data], JSON_THROW_ON_ERROR));
        try {
            try {
                $devolucion = DB::transaction(function () use ($request, $ventaId, $data, $token, $huella): Devolucion {
                    if ($token && ($existing = Devolucion::where('token_operacion', $token)->first())) {
                        return $this->repeatedReturn($existing, $request, $huella);
                    }
                    $devolucion = $this->devolucionService->procesarDevolucion($ventaId, $request->user(),
                        $data['motivo'], $data['partidas'], $data['observaciones'] ?? null, $data['estado'] ?? 'PROCESADA');
                    if ($token) {
                        $devolucion->forceFill(['token_operacion' => $token, 'huella_operacion' => $huella])->save();
                    }

                    return $devolucion;
                });
            } catch (QueryException $e) {
                $existing = $token && in_array((string) $e->getCode(), ['23000', '23505'], true)
                    ? Devolucion::where('token_operacion', $token)->first() : null;
                if (! $existing) {
                    throw $e;
                }
                $devolucion = $this->repeatedReturn($existing, $request, $huella);
            }

            $devolucion->load(['usuario:id,nombre,apellidos', 'venta:id,folio,estado,usuario_id', 'detalles.ventaLote.lote:id,medicamento_id,numero_lote,fecha_caducidad']);
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return redirect()->route('gestion.devoluciones.show', $devolucion->id)->with('status', 'Devolución procesada y trazabilidad registrada.');
            }

            return response()->json([
                'message' => 'Devolución procesada exitosamente.',
                'devolucion' => $devolucion,
            ], 201);
        } catch (DevolucionException|InventarioException|InvalidArgumentException $e) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return back()->withInput()->withErrors(['devolucion' => $e->getMessage()]);
            }

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    protected function repeatedReturn(Devolucion $devolucion, Request $request, string $huella): Devolucion
    {
        if ($devolucion->usuario_id !== $request->user()->id || $devolucion->huella_operacion !== $huella) {
            throw new DevolucionException('La operación ya se utilizó con otros datos. Inicia una nueva devolución.');
        }

        return $devolucion;
    }
}
