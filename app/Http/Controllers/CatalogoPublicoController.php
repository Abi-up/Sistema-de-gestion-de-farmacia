<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Medicamento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogoPublicoController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'categoria_id' => ['nullable', 'integer', 'exists:categorias,id']]);
        $products = Medicamento::query()->publicables()->buscar($filters['q'] ?? null)
            ->select(['id', 'nombre', 'principio_activo', 'descripcion', 'precio_venta', 'presentacion_id', 'requiere_receta', 'categoria_id'])
            ->with('presentacion:id,nombre')
            ->when($filters['categoria_id'] ?? null, fn (Builder $query, int|string $category): Builder => $query->where('categoria_id', $category))
            ->orderBy('nombre')->orderBy('id')->paginate(12)->withQueryString();

        return view('catalogo-publico.index', ['productos' => $products, 'categorias' => Categoria::where('activo', true)->orderBy('nombre')->get(['id', 'nombre'])]);
    }

    public function show(int $id): View
    {
        $product = Medicamento::query()->publicables()
            ->select(['id', 'nombre', 'principio_activo', 'descripcion', 'precio_venta', 'presentacion_id', 'requiere_receta'])
            ->with('presentacion:id,nombre')->findOrFail($id);

        return view('catalogo-publico.show', ['producto' => $product]);
    }
}
