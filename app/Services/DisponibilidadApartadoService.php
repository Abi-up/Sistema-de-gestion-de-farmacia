<?php

namespace App\Services;

use App\Exceptions\ApartadoException;
use App\Models\Apartado;
use App\Models\DetalleApartado;
use App\Models\Lote;
use App\Models\Medicamento;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DisponibilidadApartadoService
{
    protected InventarioService $inventarioService;

    public function __construct(?InventarioService $inventarioService = null)
    {
        $this->inventarioService = $inventarioService ?? new InventarioService();
    }

    /**
     * Obtiene el stock apto vendible desde la fuente única de verdad (InventarioService / Lote::vendibles).
     */
    public function obtenerStockApto(int|Medicamento $medicamento): int
    {
        return $this->inventarioService->obtenerStockTotal($medicamento);
    }

    /**
     * Calcula las unidades comprometidas exclusivamente en apartados VIGENTES no vencidos.
     */
    public function obtenerUnidadesComprometidas(int|Medicamento $medicamento, ?int $excluirApartadoId = null): int
    {
        $medicamentoId = $medicamento instanceof Medicamento ? $medicamento->id : $medicamento;
        $ahora = Carbon::now();

        return (int) DetalleApartado::query()
            ->where('medicamento_id', $medicamentoId)
            ->when($excluirApartadoId !== null, fn ($q) => $q->where('apartado_id', '!=', $excluirApartadoId))
            ->whereHas('apartado', fn ($q) => $q
                ->whereIn('estado', Apartado::ESTADOS_COMPROMETIDOS)
                ->where('fecha_vencimiento', '>', $ahora))
            ->sum('cantidad');
    }

    /**
     * Calcula la disponibilidad real para apartar:
     * DISPONIBLE = STOCK APTO - UNIDADES COMPROMETIDAS EN APARTADOS VIGENTES.
     */
    public function obtenerDisponibleParaApartar(int|Medicamento $medicamento): int
    {
        $medicamentoModel = $medicamento instanceof Medicamento
            ? $medicamento->loadMissing(['categoria', 'marca', 'laboratorio', 'presentacion'])
            : Medicamento::with(['categoria', 'marca', 'laboratorio', 'presentacion'])->find($medicamento);

        if (! $medicamentoModel || ! $this->esMedicamentoApartable($medicamentoModel)) {
            return 0;
        }

        $stockApto = $this->obtenerStockApto($medicamentoModel);
        $comprometidas = $this->obtenerUnidadesComprometidas($medicamentoModel);

        return max(0, $stockApto - $comprometidas);
    }

    /**
     * Calcula en bloque la disponibilidad para apartar de múltiples medicamentos (sin N+1).
     *
     * @param array<int, int> $medicamentoIds
     * @return array<int, int> Mapa [medicamento_id => disponible_para_apartar]
     */
    public function obtenerDisponibilidadPorMedicamentos(array $medicamentoIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $medicamentoIds)));
        if ($ids === []) {
            return [];
        }

        $stockPorMed = Lote::query()
            ->select('medicamento_id', DB::raw('SUM(cantidad_disponible) as total'))
            ->whereIn('medicamento_id', $ids)
            ->vendibles()
            ->groupBy('medicamento_id')
            ->pluck('total', 'medicamento_id');

        $ahora = Carbon::now();
        $comprometidoPorMed = DetalleApartado::query()
            ->select('medicamento_id', DB::raw('SUM(cantidad) as total'))
            ->whereIn('medicamento_id', $ids)
            ->whereHas('apartado', fn ($q) => $q
                ->whereIn('estado', Apartado::ESTADOS_COMPROMETIDOS)
                ->where('fecha_vencimiento', '>', $ahora))
            ->groupBy('medicamento_id')
            ->pluck('total', 'medicamento_id');

        $resultado = [];
        foreach ($ids as $id) {
            $stock = (int) ($stockPorMed[$id] ?? 0);
            $comprometido = (int) ($comprometidoPorMed[$id] ?? 0);
            $resultado[$id] = max(0, $stock - $comprometido);
        }

        return $resultado;
    }

    /**
     * Calcula disponibilidad dentro de una transacción activa aplicando bloqueo pesimista
     * sobre lotes vendibles y detalles comprometidos.
     */
    public function obtenerDisponibleParaApartarBloqueado(int $medicamentoId, ?int $excluirApartadoId = null): int
    {
        $lotesVendibles = Lote::query()
            ->where('medicamento_id', $medicamentoId)
            ->vendibles()
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $stockApto = (int) $lotesVendibles->sum('cantidad_disponible');

        $ahora = Carbon::now();
        $detallesComprometidos = DetalleApartado::query()
            ->where('medicamento_id', $medicamentoId)
            ->when($excluirApartadoId !== null, fn ($q) => $q->where('apartado_id', '!=', $excluirApartadoId))
            ->whereHas('apartado', fn ($q) => $q
                ->whereIn('estado', Apartado::ESTADOS_COMPROMETIDOS)
                ->where('fecha_vencimiento', '>', $ahora))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $comprometidas = (int) $detallesComprometidos->sum('cantidad');

        return max(0, $stockApto - $comprometidas);
    }

    /**
     * Indica si un medicamento cumple las políticas configuradas para poder apartarse.
     */
    public function esMedicamentoApartable(Medicamento $medicamento): bool
    {
        try {
            $this->validarElegibilidadMedicamento($medicamento);

            return true;
        } catch (ApartadoException) {
            return false;
        }
    }

    /**
     * Valida que el medicamento y sus catálogos estén activos y permitidos por la política vigente.
     *
     * @throws ApartadoException
     */
    public function validarElegibilidadMedicamento(Medicamento $medicamento): void
    {
        $medicamento->loadMissing(['categoria', 'marca', 'laboratorio', 'presentacion']);

        if (! $medicamento->activo) {
            throw new ApartadoException("El medicamento '{$medicamento->nombre}' no está activo.");
        }

        foreach (['categoria', 'marca', 'laboratorio', 'presentacion'] as $relacion) {
            if (! $medicamento->{$relacion}?->activo) {
                throw new ApartadoException("El medicamento '{$medicamento->nombre}' pertenece a un catálogo inactivo y no puede apartarse.");
            }
        }

        $categoriasExcluidas = array_map('intval', (array) config('apartados.medicamentos.categorias_excluidas', []));
        if (in_array((int) $medicamento->categoria_id, $categoriasExcluidas, true)) {
            throw new ApartadoException("La categoría de '{$medicamento->nombre}' no está habilitada para apartados.");
        }

        if ($medicamento->requiere_receta && ! config('apartados.medicamentos.permitir_con_receta', true)) {
            throw new ApartadoException("El medicamento '{$medicamento->nombre}' requiere receta médica y la política actual no permite apartarlo.");
        }

        if (config('apartados.medicamentos.exigir_precio_definido', true) && $medicamento->precio_venta === null) {
            throw new ApartadoException("El medicamento '{$medicamento->nombre}' no tiene un precio de venta definido para apartarse.");
        }
    }
}
