<?php

namespace App\Http\Controllers;

use App\Models\Medicamento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

class AutocompletadoController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR'];
    }

    public function index(Request $request, string $recurso): JsonResponse
    {
        $definition = config('catalogos.'.$recurso);
        abort_unless($recurso === 'medicamentos' || is_array($definition), 404);
        $permission = $recurso === 'medicamentos' ? 'catalogos' : $definition['permission'];
        abort_unless($request->user()->hasPermission($permission.'.consultar'), 403);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $model = $recurso === 'medicamentos' ? Medicamento::class : $definition['model'];
        $fields = ['id', 'nombre'];
        if ($request->user()->hasPermission($permission.'.gestionar')) {
            $fields = $recurso === 'medicamentos'
                ? ['id', 'nombre', 'principio_activo', 'formula', 'descripcion', 'codigo_barras', 'categoria_id', 'marca_id', 'laboratorio_id', 'presentacion_id', 'precio_venta', 'requiere_receta']
                : ['id', ...array_keys($definition['fields'])];
        }
        $query = $model::where('activo', true);
        if ($recurso === 'medicamentos') {
            $query->buscar($filters['q'] ?? null);
        } elseif (filled($filters['q'] ?? null)) {
            $query->where('nombre', 'like', '%'.$filters['q'].'%');
        }
        $records = $query->orderBy('nombre')->orderBy('id')->limit(20)->get($fields);

        return response()->json(['data' => $records->map(fn ($record): array => [
            'id' => $record->id, 'label' => $record->nombre,
            'editar' => $request->user()->hasPermission($permission.'.gestionar') ? route('gestion.'.$recurso.'.edit', $record->id) : null,
            'datos' => $record->only(array_diff($fields, ['id'])),
        ])])->header('Cache-Control', 'private, no-store');
    }
}
