<?php

namespace App\Http\Controllers;

use App\Services\BitacoraService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

abstract class CatalogoController extends Controller implements HasMiddleware
{
    protected const RESOURCE = '';

    protected const PERMISSION = 'catalogos';

    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return [
            'portal:TRABAJADOR',
            new Middleware('permiso:'.static::PERMISSION.'.consultar', only: ['index', 'show']),
            new Middleware('permiso:'.static::PERMISSION.'.gestionar', except: ['index', 'show']),
        ];
    }

    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'], 'nombre' => ['nullable', 'string', 'max:150'],
            'rfc' => ['nullable', 'string', 'max:13'], 'activo' => ['nullable', 'in:0,1,true,false'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $definition = $this->definition();
        $query = $definition['model']::query();
        $search = $filters['q'] ?? $filters['nombre'] ?? null;
        $query->when($search, function (Builder $builder) use ($search, $definition): void {
            $builder->where(function (Builder $nested) use ($search, $definition): void {
                $nested->where('nombre', 'like', '%'.$search.'%');
                if ($definition['singular'] === 'proveedor') {
                    $nested->orWhere('rfc', 'like', '%'.$search.'%')->orWhere('correo', 'like', '%'.$search.'%');
                }
            });
        });
        if (isset($filters['activo'])) {
            $query->where('activo', filter_var($filters['activo'], FILTER_VALIDATE_BOOLEAN));
        }
        if (static::RESOURCE === 'proveedores' && ! empty($filters['rfc'])) {
            $query->where('rfc', 'like', '%'.$filters['rfc'].'%');
        }
        $records = $query->orderBy('nombre')->orderBy('id')->paginate((int) ($filters['per_page'] ?? 20))->withQueryString();

        return ($request->is('api/*') || $request->expectsJson()) ? response()->json($records)
            : view('catalogos.index', ['registros' => $records, 'catalogo' => $definition, 'resource' => static::RESOURCE]);
    }

    public function create(): View
    {
        $model = $this->definition()['model'];

        return $this->form(new $model());
    }

    public function edit(int $id): View
    {
        return $this->form($this->find($id));
    }

    public function show(Request $request, int $id): View|JsonResponse
    {
        $record = $this->find($id);
        if (($request->is('api/*') || $request->expectsJson())) {
            return response()->json($record);
        }
        $relation = static::RESOURCE === 'proveedores' ? 'compras' : 'medicamentos';

        return view('catalogos.show', [
            'registro' => $record, 'catalogo' => $this->definition(), 'resource' => static::RESOURCE,
            'asociados' => $record->{$relation}()->count(), 'relationLabel' => $relation,
        ]);
    }

    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $record = $this->find($id);
        $record->update(['activo' => false]);

        return $this->respond($request, $record, 'Registro desactivado. Se conservan sus relaciones e historial.');
    }

    protected function persist(FormRequest $request, ?int $id = null): RedirectResponse|JsonResponse
    {
        $model = $this->definition()['model'];
        $record = $id === null ? $model::create($request->validated()) : $this->find($id);
        if ($id !== null) {
            $record->update($request->validated());
        }

        return $this->respond($request, $record, $id === null ? 'Registro creado correctamente.' : 'Registro actualizado correctamente.', $id === null ? 201 : 200);
    }

    protected function respond(Request $request, Model $record, string $message, int $status = 200): RedirectResponse|JsonResponse
    {
        app(BitacoraService::class)->registrar($request->user(), 'CATALOGOS', 'GUARDAR', $message, ['tabla' => $record->getTable(), 'registro_id' => $record->id]);

        return ($request->is('api/*') || $request->expectsJson())
            ? response()->json(['message' => $message, $this->definition()['singular'] => $record], $status)
            : redirect()->route('gestion.'.static::RESOURCE.'.show', $record->id)->with('status', $message);
    }

    protected function find(int $id): Model
    {
        $model = $this->definition()['model'];

        return $model::findOrFail($id);
    }

    /** @return array<string, mixed> */
    protected function definition(): array
    {
        return config('catalogos.'.static::RESOURCE);
    }

    private function form(Model $record): View
    {
        return view('catalogos.form', ['registro' => $record, 'catalogo' => $this->definition(), 'resource' => static::RESOURCE]);
    }
}
