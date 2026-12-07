<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarProveedorRequest;
use App\Http\Requests\CrearProveedorRequest;
use App\Models\Proveedor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProveedorController extends CatalogoController
{
    protected const RESOURCE = 'proveedores';

    protected const PERMISSION = 'proveedores';

    public function show(Request $request, int $id): View|JsonResponse
    {
        /** @var Proveedor $record */
        $record = Proveedor::withCount('compras')->findOrFail($id);

        if ($request->is('api/*') || $request->expectsJson()) {
            $compras = $record->compras()
                ->with('usuario:id,nombre,apellidos,usuario')
                ->withCount('detalles')
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->limit(25)
                ->get();

            $record->setAttribute('compras_historial', $compras);

            return response()->json($record);
        }

        $comprasHistorial = $record->compras()
            ->with(['usuario'])
            ->withCount(['detalles', 'recepciones'])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('proveedores.show', [
            'registro' => $record,
            'catalogo' => $this->definition(),
            'resource' => static::RESOURCE,
            'asociados' => $record->compras_count,
            'comprasHistorial' => $comprasHistorial,
        ]);
    }

    public function store(CrearProveedorRequest $request): RedirectResponse|JsonResponse
    {
        return $this->persist($request);
    }

    public function update(ActualizarProveedorRequest $request, int $id): RedirectResponse|JsonResponse
    {
        return $this->persist($request, $id);
    }

    public function activar(Request $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var Proveedor $record */
        $record = Proveedor::findOrFail($id);
        $record->update(['activo' => true]);

        return $this->respond($request, $record, 'Proveedor reactivado correctamente.');
    }

    public function historialCompras(Request $request, int $id): JsonResponse
    {
        /** @var Proveedor $record */
        $record = Proveedor::findOrFail($id);

        $compras = $record->compras()
            ->with(['usuario:id,nombre,apellidos,usuario'])
            ->withCount(['detalles', 'recepciones'])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate((int) $request->query('per_page', 20));

        return response()->json([
            'proveedor' => $record,
            'compras' => $compras,
        ]);
    }
}
