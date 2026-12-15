<?php

namespace App\Http\Controllers;

use App\Exceptions\ApartadoException;
use App\Exceptions\InventarioException;
use App\Exceptions\RecetaException;
use App\Exceptions\VentaException;
use App\Http\Requests\CancelarApartadoRequest;
use App\Http\Requests\EntregarApartadoRequest;
use App\Http\Requests\PrepararApartadoRequest;
use App\Models\Apartado;
use App\Models\Receta;
use App\Services\ApartadoService;
use App\Services\DisponibilidadApartadoService;
use App\Services\InventarioService;
use App\Services\RecetaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApartadoAdminController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return [
            'portal:TRABAJADOR',
            new Middleware('permiso:apartados.consultar', only: ['index', 'show']),
            new Middleware('permiso:apartados.preparar', only: ['iniciarPreparacion', 'marcarListo', 'preparacion', 'prepararDesdeBandeja']),
            new Middleware('permiso:apartados.gestionar', only: ['cancelar', 'vencerExpirados']),
            new Middleware('permiso:apartados.entregar', only: ['entregar']),
        ];
    }

    public function preparacion(): View
    {
        $apartados = Apartado::with('detalles.medicamento')->whereIn('estado', ['PENDIENTE', 'EN_PREPARACION'])->orderBy('fecha_apartado')->paginate(20);

        return view('apartados.preparacion', compact('apartados'));
    }

    public function prepararDesdeBandeja(Request $request, int $id): RedirectResponse
    {
        $request->validate(['accion' => ['required', 'in:iniciar,listo']]);
        try {
            if ($request->input('accion') === 'iniciar') {
                $this->apartadoService->iniciarPreparacion($id, $request->user());
            } else {
                $this->apartadoService->marcarListoParaRecoger($id, $request->user());
            }
        } catch (ApartadoException $exception) {
            return back()->withErrors(['preparacion' => $exception->getMessage()]);
        }

        return redirect()->route('gestion.preparacion.index')->with('status', 'Preparación actualizada.');
    }

    public function __construct(
        protected ApartadoService $apartadoService,
        protected DisponibilidadApartadoService $disponibilidadService,
        protected InventarioService $inventarioService,
        protected RecetaService $recetaService
    ) {}

    /**
     * Bandeja centralizada de apartados de la farmacia con búsqueda, filtros, indicadores y orden por vencimiento.
     */
    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'estado' => ['nullable', 'in:PENDIENTE,EN_PREPARACION,LISTO_PARA_RECOGER,VIGENTE,CANCELADO,VENCIDO,ENTREGADO'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'orden' => ['nullable', 'in:vencimiento_asc,vencimiento_desc,creacion_desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $orden = $filters['orden'] ?? 'vencimiento_asc';

        $query = Apartado::with([
            'cliente:id,nombre,apellidos,correo',
            'usuarioGestion:id,nombre,apellidos',
            'preparacionUsuario:id,nombre,apellidos',
            'listoUsuario:id,nombre,apellidos',
            'cancelacionUsuario:id,nombre,apellidos',
        ])
            ->withCount('detalles')
            ->when($filters['estado'] ?? null, fn (Builder $q, string $estado) => $q->where('estado', $estado))
            ->when($filters['desde'] ?? null, fn (Builder $q, string $desde) => $q->where('fecha_apartado', '>=', $desde.' 00:00:00'))
            ->when($filters['hasta'] ?? null, fn (Builder $q, string $hasta) => $q->where('fecha_apartado', '<=', $hasta.' 23:59:59'))
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('folio', 'like', '%'.$search.'%')
                        ->orWhereHas('cliente', function (Builder $cli) use ($search): void {
                            $cli->where('nombre', 'like', '%'.$search.'%')
                                ->orWhere('apellidos', 'like', '%'.$search.'%')
                                ->orWhere('correo', 'like', '%'.$search.'%');
                        });
                });
            });

        match ($orden) {
            'vencimiento_desc' => $query->orderByDesc('fecha_vencimiento')->orderByDesc('id'),
            'creacion_desc' => $query->orderByDesc('fecha_apartado')->orderByDesc('id'),
            default => $query->orderBy('fecha_vencimiento', 'asc')->orderBy('id', 'asc'),
        };

        $apartados = $query->paginate((int) ($filters['per_page'] ?? 20))->withQueryString();

        $ahora = now();
        $indicadores = [
            'pendientes' => Apartado::whereIn('estado', [Apartado::ESTADO_PENDIENTE, Apartado::ESTADO_VIGENTE])
                ->where('fecha_vencimiento', '>', $ahora)->count(),
            'en_preparacion' => Apartado::where('estado', Apartado::ESTADO_EN_PREPARACION)
                ->where('fecha_vencimiento', '>', $ahora)->count(),
            'listos_para_recoger' => Apartado::where('estado', Apartado::ESTADO_LISTO_PARA_RECOGER)
                ->where('fecha_vencimiento', '>', $ahora)->count(),
            'expirados_por_procesar' => Apartado::whereIn('estado', Apartado::ESTADOS_COMPROMETIDOS)
                ->where('fecha_vencimiento', '<=', $ahora)->count(),
            'vencidos' => Apartado::where('estado', Apartado::ESTADO_VENCIDO)->count(),
            'cancelados' => Apartado::where('estado', Apartado::ESTADO_CANCELADO)->count(),
            'entregados' => Apartado::where('estado', Apartado::ESTADO_ENTREGADO)->count(),
        ];

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'indicadores' => $indicadores,
                'apartados' => $apartados,
            ]);
        }

        return view('apartados.index', [
            'apartados' => $apartados,
            'indicadores' => $indicadores,
            'orden' => $orden,
        ]);
    }

    /**
     * Muestra el detalle operativo del apartado, responsables, lotes FEFO sugeridos e historial.
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        $apartado = Apartado::with([
            'cliente:id,nombre,apellidos,correo,telefono',
            'usuarioGestion:id,nombre,apellidos,usuario',
            'preparacionUsuario:id,nombre,apellidos,usuario',
            'listoUsuario:id,nombre,apellidos,usuario',
            'cancelacionUsuario:id,nombre,apellidos,usuario',
            'detalles.medicamento.presentacion',
            'venta:id,folio,usuario_id,estado',
            'estadoHistoriales' => fn ($q) => $q->with('usuario:id,nombre,apellidos,usuario')->orderByDesc('fecha_hora')->orderByDesc('id'),
        ])->findOrFail($id);

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($apartado);
        }

        $lotesFefoPorMed = [];
        foreach ($apartado->detalles as $detalle) {
            $lotesFefoPorMed[$detalle->medicamento_id] = [
                'stock_apto' => $this->disponibilidadService->obtenerStockApto($detalle->medicamento_id),
                'lotes_fefo' => $request->user()->hasPermission('inventario.detalle') ? $this->inventarioService->obtenerLotesDisponiblesFEFO($detalle->medicamento_id) : collect(),
            ];
        }

        $recetasVigentes = Receta::with('detalles')
            ->where('fecha_emision', '>=', today()->subDays(RecetaService::DIAS_VIGENCIA_DEFECTO)->toDateString())
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return view('apartados.show', [
            'apartado' => $apartado,
            'lotesFefoPorMed' => $lotesFefoPorMed,
            'recetasVigentes' => $recetasVigentes,
        ]);
    }

    /**
     * Inicia la preparación operativa de un apartado pendiente.
     */
    public function iniciarPreparacion(PrepararApartadoRequest $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $apartado = $this->apartadoService->iniciarPreparacion(
                $id,
                $request->user(),
                $request->input('observaciones')
            );

            $message = "Preparación iniciada para el apartado {$apartado->folio}.";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'apartado' => $apartado,
                ]);
            }

            return redirect()->route($request->user()->hasPermission('apartados.consultar') ? 'gestion.apartados.show' : 'gestion.preparacion.index', $request->user()->hasPermission('apartados.consultar') ? [$apartado->id] : [])->with('status', $message);
        } catch (ApartadoException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['apartado' => $e->getMessage()]);
        }
    }

    /**
     * Marca un apartado en preparación como listo para recoger en farmacia.
     */
    public function marcarListo(PrepararApartadoRequest $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $apartado = $this->apartadoService->marcarListoParaRecoger(
                $id,
                $request->user(),
                $request->input('observaciones')
            );

            $message = "Apartado {$apartado->folio} marcado como LISTO PARA RECOGER.";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'apartado' => $apartado,
                ]);
            }

            return redirect()->route($request->user()->hasPermission('apartados.consultar') ? 'gestion.apartados.show' : 'gestion.preparacion.index', $request->user()->hasPermission('apartados.consultar') ? [$apartado->id] : [])->with('status', $message);
        } catch (ApartadoException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['apartado' => $e->getMessage()]);
        }
    }

    /**
     * Cancela administrativamente un apartado activo con motivo obligatorio.
     */
    public function cancelar(CancelarApartadoRequest $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $apartado = $this->apartadoService->cancelarApartado(
                $id,
                $request->user(),
                (string) $request->input('motivo')
            );

            $message = "Apartado {$apartado->folio} cancelado administrativamente.";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'apartado' => $apartado,
                ]);
            }

            return redirect()->route($request->user()->hasPermission('apartados.consultar') ? 'gestion.apartados.show' : 'gestion.preparacion.index', $request->user()->hasPermission('apartados.consultar') ? [$apartado->id] : [])->with('status', $message);
        } catch (ApartadoException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['apartado' => $e->getMessage()]);
        }
    }

    /**
     * Entrega un apartado listo para recoger registrando la venta real con FEFO, Kardex y validación de receta.
     */
    public function entregar(EntregarApartadoRequest $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $apartadoEntregado = DB::transaction(function () use ($request, $id): Apartado {
                $recetaIds = array_map('intval', (array) $request->input('receta_ids', []));

                if ($request->filled('nueva_receta_folio')) {
                    $apartado = Apartado::with('detalles')->findOrFail($id);
                    $detallesRx = $apartado->detalles
                        ->where('requiere_receta', true)
                        ->map(fn ($d): array => [
                            'medicamento_id' => $d->medicamento_id,
                            'dosis' => 'Según prescripción médica',
                            'frecuencia' => 'Según prescripción médica',
                            'duracion' => 'Tratamiento indicado',
                            'cantidad_prescrita' => $d->cantidad,
                        ])
                        ->values()
                        ->all();

                    if ($detallesRx !== []) {
                        $nuevaReceta = $this->recetaService->registrarReceta([
                            'folio' => (string) $request->input('nueva_receta_folio'),
                            'nombre_medico' => (string) $request->input('nueva_receta_medico'),
                            'cedula_profesional' => (string) $request->input('nueva_receta_cedula'),
                            'fecha_emision' => (string) $request->input('nueva_receta_fecha'),
                        ], $detallesRx);

                        $recetaIds[] = $nuevaReceta->id;
                    }
                }

                return $this->apartadoService->entregarApartado(
                    $id,
                    $request->user(),
                    array_values(array_unique($recetaIds)),
                    (float) $request->input('descuento_global', 0.0),
                    (float) $request->input('tasa_impuesto', 0.0)
                );
            });

            $apartadoEntregado->load(['venta.usuario:id,nombre,apellidos', 'venta.recetas:id,folio',
                'venta.detalles.ventasLotes.lote:id,medicamento_id,numero_lote,fecha_caducidad']);
            $message = "Apartado {$apartadoEntregado->folio} entregado con venta {$apartadoEntregado->venta?->folio}.";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'apartado' => $apartadoEntregado,
                ]);
            }

            return redirect()->route($request->user()->hasPermission('apartados.consultar') ? 'gestion.apartados.show' : 'gestion.preparacion.index', $apartadoEntregado->id)->with('status', $message);
        } catch (ApartadoException|VentaException|InventarioException|RecetaException $e) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->withErrors(['apartado' => $e->getMessage()]);
        }
    }

    /**
     * Ejecuta manualmente el proceso de vencimiento para apartados cuyo plazo ya expiró.
     */
    public function vencerExpirados(Request $request): RedirectResponse|JsonResponse
    {
        $resultado = $this->apartadoService->vencerApartadosExpirados($request->user());
        $message = "Proceso de vencimiento ejecutado: {$resultado['vencidos']} apartado(s) vencido(s).";

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'resultado' => $resultado,
            ]);
        }

        return redirect()->route('gestion.apartados.index')->with('status', $message);
    }
}
