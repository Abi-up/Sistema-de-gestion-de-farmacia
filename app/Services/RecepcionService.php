<?php

namespace App\Services;

use App\Exceptions\CompraException;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleRecepcion;
use App\Models\Lote;
use App\Models\LoteEstadoHistorial;
use App\Models\Recepcion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class RecepcionService
{
    /**
     * Estados permitidos para una recepción física de mercancía.
     */
    public const ESTADOS_RECEPCION = [
        'RECIBIDO',
        'CON_OBSERVACIONES',
        'RECHAZADO',
    ];

    public function __construct(
        protected InventarioService $inventarioService,
        protected CompraService $compraService
    ) {
    }

    /**
     * Registra una recepción física de mercancía (total o parcial) vinculada a una compra.
     * Genera o actualiza lotes y registra movimientos de inventario de tipo ENTRADA.
     *
     * @param Compra|int $compra
     * @param User|int $usuario
     * @param array<int, array{
     *     detalle_compra_id: int,
     *     cantidad_recibida: int,
     *     numero_lote?: string|null,
     *     fecha_caducidad?: string|null,
     *     fecha_fabricacion?: string|null,
     *     observaciones?: string|null
     * }> $partidasRecibidas
     * @param string|null $observaciones
     * @param string $estadoRecepcion 'RECIBIDO', 'CON_OBSERVACIONES' o 'RECHAZADO'
     * @param string|null $tokenOperacion Token opcional de idempotencia para evitar doble procesamiento.
     * @return Recepcion
     *
     * @throws CompraException
     * @throws InvalidArgumentException
     */
    public function registrarRecepcion(
        Compra|int $compra,
        User|int $usuario,
        array $partidasRecibidas,
        ?string $observaciones = null,
        string $estadoRecepcion = 'RECIBIDO',
        ?string $tokenOperacion = null
    ): Recepcion {
        if (! in_array($estadoRecepcion, self::ESTADOS_RECEPCION, true)) {
            throw new InvalidArgumentException(
                "Estado de recepción inválido: '{$estadoRecepcion}'. Valores permitidos: ".implode(', ', self::ESTADOS_RECEPCION)
            );
        }

        if (empty($partidasRecibidas)) {
            throw new InvalidArgumentException('La recepción debe especificar al menos una partida recibida.');
        }

        $compraId = $compra instanceof Compra ? $compra->id : $compra;
        $usuarioModel = $usuario instanceof User ? $usuario : User::findOrFail($usuario);

        if ($usuarioModel->estado !== 'ACTIVO') {
            throw new CompraException("El usuario '{$usuarioModel->usuario}' no está activo para registrar recepciones.");
        }

        $tokenLimpio = $tokenOperacion !== null && trim($tokenOperacion) !== '' ? trim($tokenOperacion) : null;

        return DB::transaction(function () use (
            $compraId,
            $usuarioModel,
            $partidasRecibidas,
            $observaciones,
            $estadoRecepcion,
            $tokenLimpio
        ): Recepcion {
            if ($tokenLimpio !== null) {
                $duplicada = Recepcion::where('token_operacion', $tokenLimpio)
                    ->lockForUpdate()
                    ->first();

                if ($duplicada) {
                    throw new CompraException(
                        "La recepción con folio '{$duplicada->folio}' ya fue procesada previamente."
                    );
                }
            }

            /** @var Compra $compraBloqueada */
            $compraBloqueada = Compra::where('id', $compraId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($compraBloqueada->estado === 'CANCELADA') {
                throw new CompraException("No se pueden registrar recepciones sobre una orden de compra CANCELADA (#{$compraBloqueada->id}).");
            }

            if ($compraBloqueada->estado === 'RECIBIDA') {
                throw new CompraException("La orden de compra #{$compraBloqueada->id} ya se encuentra totalmente RECIBIDA.");
            }

            $ahora = Carbon::now();
            $folioRecepcion = $this->generarFolioRecepcion($ahora);

            $recepcion = Recepcion::create([
                'compra_id' => $compraBloqueada->id,
                'usuario_id' => $usuarioModel->id,
                'folio' => $folioRecepcion,
                'fecha_hora' => $ahora,
                'estado' => $estadoRecepcion,
                'observaciones' => $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null,
                'token_operacion' => $tokenLimpio,
            ]);

            $combinacionesVistas = [];

            foreach ($partidasRecibidas as $item) {
                $detalleCompraId = $item['detalle_compra_id'] ?? null;
                $cantidadRecibida = (int) ($item['cantidad_recibida'] ?? 0);

                if ($cantidadRecibida <= 0) {
                    throw new InvalidArgumentException('La cantidad recibida para la partida debe ser mayor a cero.');
                }

                /** @var DetalleCompra|null $detalleCompra */
                $detalleCompra = DetalleCompra::where('id', $detalleCompraId)
                    ->where('compra_id', $compraBloqueada->id)
                    ->lockForUpdate()
                    ->first();

                if (! $detalleCompra) {
                    throw new CompraException(
                        "La partida ID {$detalleCompraId} no pertenece a la orden de compra #{$compraBloqueada->id}."
                    );
                }

                // Validación anti-exceso de recepción respecto al saldo pendiente real
                $pendiente = $this->compraService->obtenerCantidadPendientePorDetalle($detalleCompra);
                if ($cantidadRecibida > $pendiente) {
                    throw new CompraException(
                        "La cantidad recibida ({$cantidadRecibida}) para el medicamento ID {$detalleCompra->medicamento_id} excede la cantidad pendiente por recibir ({$pendiente})."
                    );
                }

                $itemObs = isset($item['observaciones']) && trim((string) $item['observaciones']) !== ''
                    ? trim((string) $item['observaciones'])
                    : null;

                $detalleRecepcion = DetalleRecepcion::create([
                    'recepcion_id' => $recepcion->id,
                    'detalle_compra_id' => $detalleCompra->id,
                    'cantidad_recibida' => $cantidadRecibida,
                    'observaciones' => $itemObs,
                ]);

                // Si la mercancía no fue rechazada físicamente en andén, ingresa a lotes e inventario
                if ($estadoRecepcion !== 'RECHAZADO') {
                    $numeroLote = trim((string) ($item['numero_lote'] ?? ''));
                    $fechaCaducidad = $item['fecha_caducidad'] ?? null;
                    $fechaFabricacion = $item['fecha_fabricacion'] ?? null;

                    if ($numeroLote === '') {
                        throw new CompraException('Debe especificarse el número de lote para la partida recibida.');
                    }

                    $claveLotePartida = $detalleCompra->id.'|'.mb_strtoupper($numeroLote);
                    if (in_array($claveLotePartida, $combinacionesVistas, true)) {
                        throw new CompraException(
                            "El lote '{$numeroLote}' está duplicado para la misma partida dentro de la recepción."
                        );
                    }
                    $combinacionesVistas[] = $claveLotePartida;

                    if (! $fechaCaducidad) {
                        throw new CompraException("Debe especificarse la fecha de caducidad para el lote '{$numeroLote}'.");
                    }

                    $caducidadCarbon = Carbon::parse($fechaCaducidad)->startOfDay();
                    if ($caducidadCarbon->lessThanOrEqualTo(Carbon::today())) {
                        throw new CompraException(
                            "No se puede recibir el lote '{$numeroLote}' porque su fecha de caducidad ({$caducidadCarbon->toDateString()}) ya venció o vence hoy."
                        );
                    }

                    $fabricacionCarbon = null;
                    if ($fechaFabricacion !== null && trim((string) $fechaFabricacion) !== '') {
                        $fabricacionCarbon = Carbon::parse($fechaFabricacion)->startOfDay();
                        if ($fabricacionCarbon->greaterThan(Carbon::today())) {
                            throw new CompraException(
                                "La fecha de fabricación del lote '{$numeroLote}' no puede ser futura."
                            );
                        }
                        if ($fabricacionCarbon->greaterThanOrEqualTo($caducidadCarbon)) {
                            throw new CompraException(
                                "La fecha de fabricación del lote '{$numeroLote}' debe ser anterior a su fecha de caducidad."
                            );
                        }
                    }

                    $lote = Lote::where('medicamento_id', $detalleCompra->medicamento_id)
                        ->where('numero_lote', $numeroLote)
                        ->lockForUpdate()
                        ->first();

                    if (! $lote) {
                        $lote = Lote::create([
                            'medicamento_id' => $detalleCompra->medicamento_id,
                            'detalle_recepcion_id' => $detalleRecepcion->id,
                            'numero_lote' => $numeroLote,
                            'fecha_fabricacion' => $fabricacionCarbon?->toDateString(),
                            'fecha_caducidad' => $caducidadCarbon->toDateString(),
                            'costo_adquisicion' => $detalleCompra->precio_unitario,
                            'fecha_recepcion' => $ahora->toDateString(),
                            'cantidad_inicial' => $cantidadRecibida,
                            'cantidad_disponible' => 0,
                            'estado' => 'DISPONIBLE',
                            'observaciones' => $itemObs,
                        ]);

                        LoteEstadoHistorial::create([
                            'lote_id' => $lote->id,
                            'usuario_id' => $usuarioModel->id,
                            'estado_anterior' => 'NUEVO',
                            'estado_nuevo' => 'DISPONIBLE',
                            'accion' => 'RECEPCION',
                            'motivo' => "Alta de lote por recepción {$folioRecepcion}",
                            'observaciones' => $itemObs,
                            'fecha_hora' => $ahora,
                        ]);
                    } else {
                        if (in_array($lote->estado, ['CUARENTENA', 'CADUCADO'], true)) {
                            throw new CompraException(
                                "El lote '{$numeroLote}' ya existe en estado {$lote->estado} y no puede recibir nuevas entradas."
                            );
                        }

                        if ($lote->fecha_caducidad?->toDateString() !== $caducidadCarbon->toDateString()) {
                            throw new CompraException(
                                "El lote '{$numeroLote}' ya existe con fecha de caducidad {$lote->fecha_caducidad?->toDateString()}; no se pueden mezclar existencias de caducidades distintas."
                            );
                        }

                        if ($fabricacionCarbon !== null && $lote->fecha_fabricacion !== null && $lote->fecha_fabricacion->toDateString() !== $fabricacionCarbon->toDateString()) {
                            throw new CompraException(
                                "El lote '{$numeroLote}' ya existe con otra fecha de fabricación ({$lote->fecha_fabricacion->toDateString()})."
                            );
                        }

                        $lote->cantidad_inicial = (int) $lote->cantidad_inicial + $cantidadRecibida;
                        if ($lote->fecha_recepcion === null) {
                            $lote->fecha_recepcion = $ahora->toDateString();
                        }
                        if ($lote->costo_adquisicion === null) {
                            $lote->costo_adquisicion = $detalleCompra->precio_unitario;
                        }
                        if ($itemObs !== null) {
                            $lote->observaciones = $lote->observaciones
                                ? $lote->observaciones.' | '.$itemObs
                                : $itemObs;
                        }
                        $lote->save();
                    }

                    $this->inventarioService->registrarMovimiento(
                        $lote,
                        $usuarioModel,
                        'ENTRADA',
                        $cantidadRecibida,
                        "Recepción {$folioRecepcion} (Compra ".($compraBloqueada->folio ?? ('#'.$compraBloqueada->id)).") - Lote {$numeroLote}",
                        $detalleRecepcion->id
                    );
                }
            }

            if ($estadoRecepcion !== 'RECHAZADO') {
                $this->compraService->actualizarEstadoCompra($compraBloqueada);
            }

            app(BitacoraService::class)->registrar(
                $usuarioModel->id,
                'RECEPCIONES',
                'REGISTRAR_RECEPCION',
                "Recepción {$folioRecepcion} ({$estadoRecepcion}) para compra ".($compraBloqueada->folio ?? ('#'.$compraBloqueada->id)).'.',
                [
                    'recepcion_id' => $recepcion->id,
                    'folio' => $folioRecepcion,
                    'compra_id' => $compraBloqueada->id,
                    'estado_recepcion' => $estadoRecepcion,
                    'estado_compra' => $compraBloqueada->fresh()->estado,
                ]
            );

            return $recepcion->load(['detalles.lotes', 'usuario', 'compra']);
        });
    }

    protected function generarFolioRecepcion(Carbon $fecha): string
    {
        $fechaCompacta = $fecha->format('Ymd');
        do {
            $folio = 'REC-'.$fechaCompacta.'-'.strtoupper(Str::random(6));
        } while (Recepcion::where('folio', $folio)->exists());

        return $folio;
    }
}
