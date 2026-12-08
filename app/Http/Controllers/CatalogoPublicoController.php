<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Medicamento;
use App\Services\DisponibilidadApartadoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogoPublicoController extends Controller
{
    public function __construct(
        protected DisponibilidadApartadoService $disponibilidadService
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'categoria_id' => ['nullable', 'integer', 'exists:categorias,id']]);
        $products = Medicamento::query()->publicables()->buscar($filters['q'] ?? null)
            ->select(['id', 'nombre', 'principio_activo', 'descripcion', 'precio_venta', 'presentacion_id', 'requiere_receta', 'categoria_id'])
            ->with('presentacion:id,nombre')
            ->when($filters['categoria_id'] ?? null, fn (Builder $query, int|string $category): Builder => $query->where('categoria_id', $category))
            ->orderBy('nombre')->orderBy('id')->paginate(12)->withQueryString();

        $disponibilidad = $this->disponibilidadService->obtenerDisponibilidadPorMedicamentos(
            $products->pluck('id')->all()
        );

        return view('catalogo-publico.index', [
            'productos' => $products,
            'categorias' => Categoria::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            'disponibilidadApartados' => $disponibilidad,
        ]);
    }

    public function show(int $id): View
    {
        $product = Medicamento::query()->publicables()
            ->select(['id', 'nombre', 'principio_activo', 'descripcion', 'precio_venta', 'presentacion_id', 'requiere_receta', 'activo', 'categoria_id', 'marca_id', 'laboratorio_id'])
            ->with('presentacion:id,nombre,activo')->findOrFail($id);

        $disponibleParaApartar = $this->disponibilidadService->obtenerDisponibleParaApartar($product);

        return view('catalogo-publico.show', [
            'producto' => $product,
            'disponibleParaApartar' => $disponibleParaApartar,
            'esApartable' => $disponibleParaApartar > 0 && $this->disponibilidadService->esMedicamentoApartable($product),
        ]);
    }
}
