<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarMedicamentoRequest;
use App\Models\Medicamento;
use App\Services\BitacoraService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class MedicamentoController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR',
            new Middleware('permiso:catalogos.consultar', only: ['index', 'show']),
            new Middleware('permiso:catalogos.gestionar', except: ['index', 'show'])];
    }

    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'], 'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'activo' => ['nullable', 'in:0,1'], 'stock' => ['nullable', 'in:disponible,agotado'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Medicamento::with(['categoria', 'marca', 'laboratorio', 'presentacion'])->buscar($filters['q'] ?? null);
        if ($request->user()->hasPermission('inventario.consultar')) {
            $query->conStockDisponible();
        }
        if (isset($filters['activo'])) {
            $query->where('activo', (bool) $filters['activo']);
        }
        if (! empty($filters['categoria_id'])) {
            $query->where('categoria_id', $filters['categoria_id']);
        }
        if (! empty($filters['stock'])) {
            abort_unless($request->user()->hasPermission('inventario.consultar'), 403);
            $scope = fn (Builder $lots): Builder => $lots->vendibles();
            $filters['stock'] === 'disponible' ? $query->whereHas('lotes', $scope) : $query->whereDoesntHave('lotes', $scope);
        }
        $records = $query->orderBy('nombre')->orderBy('id')->paginate((int) ($filters['per_page'] ?? 20))->withQueryString();

        return ($request->is('api/*') || $request->expectsJson()) ? response()->json($records)
            : view('medicamentos.index', ['medicamentos' => $records, 'categorias' => \App\Models\Categoria::orderBy('nombre')->get()]);
    }

    public function create(): View
    {
        return $this->form(new Medicamento());
    }

    public function edit(Medicamento $medicamento): View
    {
        return $this->form($medicamento);
    }

    public function show(Request $request, Medicamento $medicamento): View|JsonResponse
    {
        $medicamento->load(['categoria', 'marca', 'laboratorio', 'presentacion']);
        if ($request->user()->hasPermission('inventario.consultar')) {
            $medicamento->loadSum(['lotes as stock_disponible' => fn (Builder $lots): Builder => $lots->vendibles()], 'cantidad_disponible');
        }

        return ($request->is('api/*') || $request->expectsJson()) ? response()->json($medicamento)
            : view('medicamentos.show', ['medicamento' => $medicamento]);
    }

    public function store(GuardarMedicamentoRequest $request): RedirectResponse|JsonResponse
    {
        $medication = Medicamento::create($request->validated());

        return $this->respond($request, $medication, 201);
    }

    public function update(GuardarMedicamentoRequest $request, Medicamento $medicamento): RedirectResponse|JsonResponse
    {
        $medicamento->update($request->validated());

        return $this->respond($request, $medicamento);
    }

    public function destroy(Request $request, Medicamento $medicamento): RedirectResponse|JsonResponse
    {
        $medicamento->update(['activo' => false]);

        return $this->respond($request, $medicamento);
    }

    private function respond(Request $request, Medicamento $medication, int $status = 200): RedirectResponse|JsonResponse
    {
        $message = 'Medicamento guardado correctamente. Los lotes y el historial se conservan.';
        app(BitacoraService::class)->registrar($request->user(), 'MEDICAMENTOS', 'GUARDAR', $message, ['medicamento_id' => $medication->id]);

        return ($request->is('api/*') || $request->expectsJson()) ? response()->json(['message' => $message, 'medicamento' => $medication], $status)
            : redirect()->route('gestion.medicamentos.show', $medication)->with('status', $message);
    }

    private function form(Medicamento $medication): View
    {
        $catalogs = [];
        foreach (['categoria' => \App\Models\Categoria::class, 'marca' => \App\Models\Marca::class, 'laboratorio' => \App\Models\Laboratorio::class, 'presentacion' => \App\Models\Presentacion::class] as $name => $model) {
            $catalogs[$name] = $model::where(function (Builder $query) use ($medication, $name): void {
                $query->where('activo', true);
                if ($medication->exists) {
                    $query->orWhere('id', $medication->{$name.'_id'});
                }
            })->orderBy('nombre')->get();
        }

        return view('medicamentos.form', ['medicamento' => $medication, 'catalogos' => $catalogs]);
    }
}
