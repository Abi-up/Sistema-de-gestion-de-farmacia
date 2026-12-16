<?php

namespace App\Http\Controllers;

use App\Exceptions\RecetaException;
use App\Http\Requests\RegistrarRecetaRequest;
use App\Models\Medicamento;
use App\Models\Receta;
use App\Services\BitacoraService;
use App\Services\RecetaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use InvalidArgumentException;

class RecetaController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR',
            new Middleware('permiso:recetas.consultar', only: ['index', 'show']),
            new Middleware('permiso:recetas.gestionar', except: ['index', 'show'])];
    }

    public function create(): View
    {
        return view('recetas.create', ['medicamentos' => Medicamento::where('activo', true)->orderBy('nombre')->get(['id', 'nombre'])]);
    }

    public function __construct(
        protected RecetaService $recetaService
    ) {}

    /**
     * Consulta el catálogo de recetas médicas registradas.
     */
    public function index(Request $request): JsonResponse|View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'lookup' => ['nullable', 'boolean'],
            'folio' => ['nullable', 'string', 'max:50'], 'nombre_medico' => ['nullable', 'string', 'max:150'],
            'cedula_profesional' => ['nullable', 'string', 'max:50'], 'per_page' => ['nullable', 'integer', 'between:1,100']]);
        if ($request->boolean('lookup')) {
            $recetas = Receta::with('detalles.medicamento:id,nombre')->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($nested) => $nested->where('folio', 'like', '%'.$search.'%')->orWhere('paciente', 'like', '%'.$search.'%')
                ->orWhereHas('detalles.medicamento', fn ($med) => $med->where('nombre', 'like', '%'.$search.'%'))))
                ->orderByDesc('fecha_emision')->limit(20)->get();
            $surtidas = $this->recetaService->cantidadesSurtidas($recetas->modelKeys());

            return response()->json(['data' => $recetas->map(fn (Receta $receta): array => [
                'id' => $receta->id, 'folio' => $receta->folio, 'paciente' => $receta->paciente ?? 'No registrado en receta histórica',
                'medico' => $receta->nombre_medico, 'fecha_emision' => $receta->fecha_emision->toDateString(),
                'vence' => $receta->fecha_emision->copy()->addDays(RecetaService::DIAS_VIGENCIA_DEFECTO)->toDateString(),
                'vigente' => $receta->fecha_emision->betweenIncluded(today()->subDays(30), today()) && $receta->detalles->isNotEmpty(),
                'detalles' => $receta->detalles->map(fn ($detalle): array => ['medicamento' => $detalle->medicamento?->nombre,
                    'cantidad_surtida' => $surtidas[$detalle->id] ?? 0,
                    'cantidad_pendiente' => max(0, $detalle->cantidad_prescrita - ($surtidas[$detalle->id] ?? 0)),
                    'estado' => ($surtidas[$detalle->id] ?? 0) >= $detalle->cantidad_prescrita ? 'SURTIDO' : (($surtidas[$detalle->id] ?? 0) > 0 ? 'PARCIAL' : 'PENDIENTE'),
                    'cantidad' => $detalle->cantidad_prescrita, 'dosis' => $detalle->dosis, 'frecuencia' => $detalle->frecuencia, 'duracion' => $detalle->duracion]),
            ])]);
        }
        $folio = $request->query('folio');
        $cedula = $request->query('cedula_profesional');
        $medico = $request->query('nombre_medico');

        $recetas = Receta::with(['detalles.medicamento'])
            ->when($folio, fn ($q) => $q->where('folio', 'like', "%{$folio}%"))
            ->when($cedula, fn ($q) => $q->where('cedula_profesional', 'like', "%{$cedula}%"))
            ->when($medico, fn ($q) => $q->where('nombre_medico', 'like', "%{$medico}%"))
            ->orderBy('fecha_registro', 'desc')
            ->paginate((int) $request->query('per_page', 20));
        $surtidas = $this->recetaService->cantidadesSurtidas($recetas->getCollection()->modelKeys());
        foreach ($recetas as $receta) {
            foreach ($receta->detalles as $detalle) {
                $detalle->setAttribute('cantidad_surtida', $surtidas[$detalle->id] ?? 0);
                $detalle->setAttribute('cantidad_pendiente', max(0, $detalle->cantidad_prescrita - ($surtidas[$detalle->id] ?? 0)));
            }
        }

        return $request->is('api/*') || $request->expectsJson() ? response()->json($recetas) : view('recetas.index', compact('recetas'));
    }

    /**
     * Consulta el detalle y prescripciones de una receta específica.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $receta = Receta::with(['detalles.medicamento', 'ventas' => fn ($q) => $q->accesiblesPor($request->user())])->findOrFail($id);
        $surtidas = $this->recetaService->cantidadesSurtidas([$receta->id]);
        foreach ($receta->detalles as $detalle) {
            $detalle->setAttribute('cantidad_surtida', $surtidas[$detalle->id] ?? 0);
            $detalle->setAttribute('cantidad_pendiente', max(0, $detalle->cantidad_prescrita - ($surtidas[$detalle->id] ?? 0)));
        }

        return response()->json($receta);
    }

    /**
     * Da de alta una nueva receta médica en el sistema.
     */
    public function store(RegistrarRecetaRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $receta = $this->recetaService->registrarReceta(
                [
                    'folio' => $request->input('folio'),
                    'paciente' => $request->input('paciente'),
                    'nombre_medico' => $request->input('nombre_medico'),
                    'cedula_profesional' => $request->input('cedula_profesional'),
                    'fecha_emision' => $request->input('fecha_emision'),
                    'observaciones' => $request->input('observaciones'),
                ],
                $request->input('detalles')
            );

            app(BitacoraService::class)->registrar($request->user(), 'RECETAS', 'REGISTRAR', 'Receta revisada en mostrador.', ['receta_id' => $receta->id]);
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return redirect()->route('gestion.ventas.create')->with('status', 'Receta registrada. Ya puede seleccionarse en caja o en la entrega de apartados.');
            }

            return response()->json([
                'message' => 'Receta médica registrada exitosamente.',
                'receta' => $receta,
            ], 201);
        } catch (RecetaException|InvalidArgumentException $e) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return back()->withInput()->withErrors(['receta' => $e->getMessage()]);
            }

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
