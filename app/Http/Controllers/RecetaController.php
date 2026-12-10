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
        $folio = $request->query('folio');
        $cedula = $request->query('cedula_profesional');
        $medico = $request->query('nombre_medico');

        $recetas = Receta::with(['detalles.medicamento'])
            ->when($folio, fn ($q) => $q->where('folio', 'like', "%{$folio}%"))
            ->when($cedula, fn ($q) => $q->where('cedula_profesional', 'like', "%{$cedula}%"))
            ->when($medico, fn ($q) => $q->where('nombre_medico', 'like', "%{$medico}%"))
            ->orderBy('fecha_registro', 'desc')
            ->paginate((int) $request->query('per_page', 20));

        return $request->is('api/*') || $request->expectsJson() ? response()->json($recetas) : view('recetas.index', compact('recetas'));
    }

    /**
     * Consulta el detalle y prescripciones de una receta específica.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $receta = Receta::with(['detalles.medicamento', 'ventas' => fn ($q) => $q->accesiblesPor($request->user())])->findOrFail($id);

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
                    'nombre_medico' => $request->input('nombre_medico'),
                    'cedula_profesional' => $request->input('cedula_profesional'),
                    'fecha_emision' => $request->input('fecha_emision'),
                    'observaciones' => $request->input('observaciones'),
                ],
                $request->input('detalles')
            );

            app(BitacoraService::class)->registrar($request->user(), 'RECETAS', 'REGISTRAR', 'Receta revisada en mostrador.', ['receta_id' => $receta->id]);
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return redirect()->route('gestion.recetas.create')->with('status', 'Receta registrada. Ya puede seleccionarse en caja o en la entrega de apartados.');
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
