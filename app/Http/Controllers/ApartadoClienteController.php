<?php

namespace App\Http\Controllers;

use App\Exceptions\ApartadoException;
use App\Http\Requests\CancelarApartadoRequest;
use App\Http\Requests\CrearApartadoRequest;
use App\Models\Apartado;
use App\Models\Medicamento;
use App\Services\ApartadoService;
use App\Services\DisponibilidadApartadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class ApartadoClienteController extends Controller
{
    public function __construct(
        protected ApartadoService $apartadoService,
        protected DisponibilidadApartadoService $disponibilidadService
    ) {
    }

    /**
     * Lista exclusivamente los apartados del cliente autenticado.
     */
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAnyOwn', Apartado::class);

        $filters = $request->validate([
            'estado' => ['nullable', 'in:PENDIENTE,EN_PREPARACION,LISTO_PARA_RECOGER,VIGENTE,CANCELADO,VENCIDO,ENTREGADO'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $apartados = Apartado::with(['detalles.medicamento.presentacion'])
            ->where('cliente_id', $request->user()->id)
            ->when($filters['estado'] ?? null, fn ($q, string $estado) => $q->where('estado', $estado))
            ->orderByDesc('fecha_apartado')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($apartados);
        }

        return view('clientes.apartados.index', [
            'apartados' => $apartados,
        ]);
    }

    /**
     * Muestra el formulario de creación de apartado con disponibilidad real para apartar.
     */
    public function create(Request $request): View
    {
        Gate::authorize('createOwn', Apartado::class);

        $productos = Medicamento::query()
            ->publicables()
            ->with(['presentacion:id,nombre,activo', 'categoria:id,nombre,activo', 'marca:id,nombre,activo', 'laboratorio:id,nombre,activo'])
            ->orderBy('nombre')
            ->orderBy('id')
            ->get();

        $disponibilidades = $this->disponibilidadService->obtenerDisponibilidadPorMedicamentos(
            $productos->pluck('id')->all()
        );

        $productosApartables = $productos
            ->map(function (Medicamento $med) use ($disponibilidades): ?array {
                if (! $this->disponibilidadService->esMedicamentoApartable($med)) {
                    return null;
                }

                $disponible = $disponibilidades[$med->id] ?? 0;
                if ($disponible <= 0) {
                    return null;
                }

                return [
                    'id' => $med->id,
                    'nombre' => $med->nombre,
                    'presentacion' => $med->presentacion?->nombre ?? '',
                    'principio_activo' => $med->principio_activo,
                    'precio_venta' => $med->precio_venta !== null ? (float) $med->precio_venta : null,
                    'requiere_receta' => (bool) $med->requiere_receta,
                    'disponible_apartar' => $disponible,
                ];
            })
            ->filter()
            ->values();

        $activosCliente = Apartado::where('cliente_id', $request->user()->id)
            ->activosVigentemente()
            ->count();

        return view('clientes.apartados.create', [
            'productos' => $productosApartables,
            'medicamentoSeleccionado' => $request->query('medicamento_id'),
            'activosCliente' => $activosCliente,
            'maxActivos' => (int) config('apartados.max_activos_por_cliente', 3),
            'duracionHoras' => (int) config('apartados.duracion_horas', 48),
            'politicaPrecio' => (string) config('apartados.politica_precio', 'PRECIO_REFERENCIA_CATALOGO'),
            'tokenOperacion' => old('token_operacion', (string) Str::uuid()),
        ]);
    }

    /**
     * Registra un nuevo apartado para el cliente autenticado (nunca acepta propietario desde el navegador).
     */
    public function store(CrearApartadoRequest $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('createOwn', Apartado::class);

        try {
            $apartado = $this->apartadoService->crearApartado(
                $request->user(),
                $request->input('partidas'),
                $request->input('observaciones'),
                $request->input('token_operacion')
            );

            $message = "Apartado {$apartado->folio} confirmado. Vence el {$apartado->fecha_vencimiento->format('d/m/Y H:i')}.";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'apartado' => $apartado,
                ], 201);
            }

            return redirect()
                ->route('clientes.apartados.show', $apartado->id)
                ->with('status', $message);
        } catch (ApartadoException|InvalidArgumentException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->withErrors(['apartado' => $e->getMessage()]);
        }
    }

    /**
     * Muestra el detalle de un apartado propio del cliente autenticado.
     */
    public function show(Request $request, int $apartadoId): View|JsonResponse
    {
        $apartado = Apartado::with([
            'detalles.medicamento.presentacion',
            'estadoHistoriales' => fn ($q) => $q->orderByDesc('fecha_hora')->orderByDesc('id'),
            'venta:id,folio,fecha_hora,total',
        ])->findOrFail($apartadoId);

        Gate::authorize('viewOwn', $apartado);

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($apartado);
        }

        return view('clientes.apartados.show', [
            'apartado' => $apartado,
        ]);
    }

    /**
     * Cancela un apartado vigente perteneciente al cliente autenticado.
     */
    public function cancelar(CancelarApartadoRequest $request, int $apartadoId): RedirectResponse|JsonResponse
    {
        $apartado = Apartado::findOrFail($apartadoId);
        Gate::authorize('viewOwn', $apartado);

        try {
            $apartadoCancelado = $this->apartadoService->cancelarApartado(
                $apartado,
                $request->user(),
                $request->input('motivo')
            );

            $message = "Apartado {$apartadoCancelado->folio} cancelado. Las unidades reservadas fueron liberadas.";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'apartado' => $apartadoCancelado,
                ]);
            }

            return redirect()
                ->route('clientes.apartados.show', $apartadoCancelado->id)
                ->with('status', $message);
        } catch (ApartadoException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['apartado' => $e->getMessage()]);
        }
    }
}
