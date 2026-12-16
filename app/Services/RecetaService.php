<?php

namespace App\Services;

use App\Exceptions\RecetaException;
use App\Models\DetalleReceta;
use App\Models\Medicamento;
use App\Models\Receta;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecetaService
{
    /**
     * Días de vigencia estándar de una receta médica (por defecto 30 días).
     */
    public const DIAS_VIGENCIA_DEFECTO = 30;

    /**
     * Registra una nueva receta médica con sus renglones de prescripción.
     *
     * @param array{
     *     folio: string,
     *     nombre_medico: string,
     *     cedula_profesional: string,
     *     fecha_emision: string,
     *     observaciones?: string|null
     * } $datosReceta
     * @param array<int, array{
     *     medicamento_id: int,
     *     dosis: string,
     *     frecuencia: string,
     *     duracion: string,
     *     cantidad_prescrita: int,
     *     indicaciones?: string|null
     * }> $detallesPrescripcion
     *
     * @throws RecetaException
     * @throws InvalidArgumentException
     */
    public function registrarReceta(array $datosReceta, array $detallesPrescripcion): Receta
    {
        $folio = trim((string) ($datosReceta['folio'] ?? ''));
        $nombreMedico = trim((string) ($datosReceta['nombre_medico'] ?? ''));
        $cedula = trim((string) ($datosReceta['cedula_profesional'] ?? ''));
        $fechaEmision = $datosReceta['fecha_emision'] ?? null;

        if ($folio === '' || $nombreMedico === '' || $cedula === '' || ! $fechaEmision) {
            throw new InvalidArgumentException(
                'Los campos folio, nombre del médico, cédula profesional y fecha de emisión son obligatorios.'
            );
        }

        if (Receta::where('folio', $folio)->exists()) {
            throw new RecetaException("Ya existe una receta médica registrada con el folio '{$folio}'.");
        }

        $emisionCarbon = Carbon::parse($fechaEmision)->startOfDay();
        if ($emisionCarbon->isFuture()) {
            throw new RecetaException("La fecha de emisión de la receta ({$emisionCarbon->toDateString()}) no puede ser una fecha futura.");
        }

        if (empty($detallesPrescripcion)) {
            throw new InvalidArgumentException('La receta médica debe incluir al menos un medicamento prescrito.');
        }

        return DB::transaction(function () use ($datosReceta, $detallesPrescripcion, $emisionCarbon, $folio, $nombreMedico, $cedula): Receta {
            $receta = Receta::create([
                'folio' => $folio,
                'paciente' => $datosReceta['paciente'] ?? null,
                'nombre_medico' => $nombreMedico,
                'cedula_profesional' => $cedula,
                'fecha_emision' => $emisionCarbon->toDateString(),
                'fecha_registro' => Carbon::now(),
                'observaciones' => $datosReceta['observaciones'] ?? null,
            ]);

            foreach ($detallesPrescripcion as $indice => $detalle) {
                $medicamentoId = $detalle['medicamento_id'] ?? null;
                $cantidad = (int) ($detalle['cantidad_prescrita'] ?? 0);

                if (! $medicamentoId || ! Medicamento::where('id', $medicamentoId)->exists()) {
                    throw new RecetaException("El medicamento prescrito en el renglón #{$indice} no existe.");
                }

                if ($cantidad <= 0) {
                    throw new InvalidArgumentException("La cantidad prescrita en el renglón #{$indice} debe ser mayor a cero.");
                }

                $receta->detalles()->create([
                    'medicamento_id' => $medicamentoId,
                    'dosis' => trim((string) ($detalle['dosis'] ?? 'N/E')),
                    'frecuencia' => trim((string) ($detalle['frecuencia'] ?? 'N/E')),
                    'duracion' => trim((string) ($detalle['duracion'] ?? 'N/E')),
                    'cantidad_prescrita' => $cantidad,
                    'indicaciones' => $detalle['indicaciones'] ?? null,
                ]);
            }

            return $receta->load(['detalles.medicamento']);
        });
    }

    /**
     * Valida que los medicamentos de una venta que exigen receta cuenten con prescripciones válidas y vigentes.
     *
     * @param  array<int, array{medicamento_id: int, cantidad: int}>  $itemsVenta
     * @param  array<int, int>  $recetaIds  Identificadores de recetas aportadas para la venta.
     * @param  int  $diasVigencia  Días de vigencia permitidos para la receta a partir de su emisión.
     *
     * @throws RecetaException
     */
    public function validarRecetaParaVenta(
        array $itemsVenta,
        array $recetaIds = [],
        int $diasVigencia = self::DIAS_VIGENCIA_DEFECTO
    ): bool {
        // 1. Filtrar medicamentos que requieren receta y totalizar cantidades solicitadas
        $cantidadesRequeridasPorMedicamento = [];
        $medicamentosPrescritos = DetalleReceta::whereIn('receta_id', $recetaIds)->pluck('medicamento_id')->all();
        foreach ($itemsVenta as $item) {
            $medicamentoId = $item['medicamento_id'];
            $cantidad = (int) $item['cantidad'];

            $medicamento = Medicamento::find($medicamentoId);
            if ($medicamento && ($medicamento->requiere_receta || in_array($medicamentoId, $medicamentosPrescritos))) {
                $cantidadesRequeridasPorMedicamento[$medicamentoId] = ($cantidadesRequeridasPorMedicamento[$medicamentoId] ?? 0) + $cantidad;
            }
        }

        // Si ningún medicamento de la venta requiere receta, la validación pasa
        if (empty($cantidadesRequeridasPorMedicamento) && empty($recetaIds)) {
            return true;
        }

        // Si hay medicamentos que requieren receta pero no se adjuntó ninguna
        if (empty($recetaIds)) {
            throw new RecetaException(
                'La venta incluye medicamentos controlados o antibióticos que requieren receta médica obligatoria.'
            );
        }

        $recetas = Receta::with('detalles')->whereIn('id', $recetaIds)->orderBy('id')->lockForUpdate()->get();
        $surtidas = $this->cantidadesSurtidas($recetaIds);
        if ($recetas->count() !== count(array_unique($recetaIds))) {
            throw new RecetaException('Una o más recetas médicas especificadas no existen en el sistema.');
        }

        $hoy = Carbon::today();

        // 2. Validar vigencia de cada receta
        foreach ($recetas as $receta) {
            $fechaEmision = Carbon::parse($receta->fecha_emision)->startOfDay();
            $diasTranscurridos = $fechaEmision->diffInDays($hoy, false);

            if ($diasTranscurridos < 0) {
                throw new RecetaException("La receta folio '{$receta->folio}' tiene una fecha de emisión futura.");
            }

            if ($diasTranscurridos > $diasVigencia) {
                throw new RecetaException(
                    "La receta folio '{$receta->folio}' ha caducado ({$diasTranscurridos} días transcurridos; límite: {$diasVigencia} días)."
                );
            }
        }

        // 3. Validar que las recetas cubran las cantidades prescritas para cada medicamento
        foreach ($cantidadesRequeridasPorMedicamento as $medicamentoId => $cantidadSolicitada) {
            $cantidadPrescritaTotal = 0;

            foreach ($recetas as $receta) {
                $cantidadPrescritaTotal += (int) $receta->detalles
                    ->where('medicamento_id', $medicamentoId)
                    ->sum(fn (DetalleReceta $detalle): int => max(0, $detalle->cantidad_prescrita - ($surtidas[$detalle->id] ?? 0)));
            }

            if ($cantidadPrescritaTotal < $cantidadSolicitada) {
                $nombreMed = Medicamento::find($medicamentoId)?->nombre ?? "ID {$medicamentoId}";
                throw new RecetaException(
                    "La cantidad pendiente en las recetas ({$cantidadPrescritaTotal}) es menor que la cantidad solicitada ({$cantidadSolicitada}) para '{$nombreMed}'. El medicamento ya surtido no puede reutilizarse."
                );
            }
        }

        return true;
    }

    /**
     * Vincula las recetas médicas autorizadas a una venta completada en la tabla pivot venta_receta.
     *
     * @param  array<int, int>  $recetaIds
     */
    public function asociarRecetasAVenta(Venta|int $venta, array $recetaIds): void
    {
        if (empty($recetaIds)) {
            return;
        }

        DB::transaction(function () use ($venta, $recetaIds): void {
            $ventaModel = Venta::whereKey($venta instanceof Venta ? $venta->id : $venta)->lockForUpdate()->firstOrFail();
            $asignadas = DB::table('venta_receta')->where('venta_id', $ventaModel->id)->orderBy('id')->lockForUpdate()->get();
            if ($asignadas->isNotEmpty()) {
                $existentes = $asignadas->pluck('receta_id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
                $solicitadas = collect($recetaIds)->map(fn ($id): int => (int) $id)->unique()->sort()->values()->all();
                if ($existentes !== $solicitadas) {
                    throw new RecetaException('No se pueden sustituir las recetas de una venta registrada.');
                }

                return;
            }
            $items = $ventaModel->detalles->map(fn ($detalle): array => ['medicamento_id' => $detalle->medicamento_id, 'cantidad' => $detalle->cantidad])->all();
            $this->validarRecetaParaVenta($items, $recetaIds);
            $recetas = Receta::with('detalles')->whereIn('id', $recetaIds)->orderBy('fecha_emision')->orderBy('id')->lockForUpdate()->get();
            $surtidas = $this->cantidadesSurtidas($recetaIds);
            $vinculos = [];
            foreach ($recetas as $receta) {
                $vinculos[$receta->id] = ['surtido' => []];
            }
            foreach ($ventaModel->detalles as $detalleVenta) {
                if (! $detalleVenta->medicamento->requiere_receta && ! $recetas->contains(fn (Receta $receta): bool => $receta->detalles->contains('medicamento_id', $detalleVenta->medicamento_id))) {
                    continue;
                }
                $pendiente = $detalleVenta->cantidad;
                foreach ($recetas as $receta) {
                    foreach ($receta->detalles->where('medicamento_id', $detalleVenta->medicamento_id)->sortBy('id') as $prescripcion) {
                        $cantidad = min($pendiente, max(0, $prescripcion->cantidad_prescrita - ($surtidas[$prescripcion->id] ?? 0)));
                        if ($cantidad <= 0) {
                            continue;
                        }
                        $vinculos[$receta->id]['surtido'][] = ['detalle_receta_id' => $prescripcion->id, 'detalle_venta_id' => $detalleVenta->id, 'cantidad' => $cantidad];
                        $surtidas[$prescripcion->id] = ($surtidas[$prescripcion->id] ?? 0) + $cantidad;
                        $pendiente -= $cantidad;
                    }
                }
                if ($pendiente > 0) {
                    throw new RecetaException('La prescripción pendiente ya no cubre las cantidades solicitadas.');
                }
            }
            foreach ($vinculos as &$vinculo) {
                $vinculo['surtido'] = json_encode($vinculo['surtido'], JSON_THROW_ON_ERROR);
            }
            unset($vinculo);
            $ventaModel->recetas()->sync($vinculos);
            foreach ($vinculos as $recetaId => $vinculo) {
                $partidas = json_decode($vinculo['surtido'], true, 512, JSON_THROW_ON_ERROR);
                if ($partidas !== []) {
                    app(BitacoraService::class)->registrar($ventaModel->usuario_id, 'RECETAS', 'SURTIR', 'Medicamentos prescritos surtidos en venta', [
                        'receta_id' => $recetaId, 'venta_id' => $ventaModel->id, 'partidas' => $partidas,
                    ]);
                }
            }
        });
    }

    /**
     * El consumo es permanente, incluso ante devoluciones o cancelaciones del ticket.
     * Los vínculos históricos sin desglose se descuentan por producto vendido;
     * ante varias recetas históricas se mantiene el criterio conservador de no volver a dispensar.
     *
     * @param  array<int, int>  $recetaIds
     * @return array<int, int>
     */
    public function cantidadesSurtidas(array $recetaIds): array
    {
        $totales = [];
        $detalles = DetalleReceta::whereIn('receta_id', $recetaIds)->orderBy('id')
            ->when(DB::transactionLevel() > 0, fn ($query) => $query->lockForUpdate())->get()->groupBy('receta_id');
        foreach (DB::table('venta_receta')->whereIn('receta_id', $recetaIds)->orderBy('id')
            ->when(DB::transactionLevel() > 0, fn ($query) => $query->lockForUpdate())->get() as $vinculo) {
            if ($vinculo->surtido !== null) {
                foreach (json_decode($vinculo->surtido, true, 512, JSON_THROW_ON_ERROR) as $surtido) {
                    $id = (int) $surtido['detalle_receta_id'];
                    $totales[$id] = ($totales[$id] ?? 0) + (int) $surtido['cantidad'];
                }

                continue;
            }
            $vendidas = DB::table('detalles_venta')->where('venta_id', $vinculo->venta_id)
                ->when(DB::transactionLevel() > 0, fn ($query) => $query->lockForUpdate())->get()->groupBy('medicamento_id');
            foreach (($detalles[$vinculo->receta_id] ?? collect())->groupBy('medicamento_id') as $medicamentoId => $prescripciones) {
                $cantidad = ($vendidas[$medicamentoId] ?? collect())->sum('cantidad');
                foreach ($prescripciones as $prescripcion) {
                    $consumo = min($cantidad, max(0, $prescripcion->cantidad_prescrita - ($totales[$prescripcion->id] ?? 0)));
                    $totales[$prescripcion->id] = ($totales[$prescripcion->id] ?? 0) + $consumo;
                    $cantidad -= $consumo;
                }
            }
        }

        return $totales;
    }
}
