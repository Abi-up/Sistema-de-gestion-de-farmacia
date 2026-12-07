<?php

namespace App\Services;

use App\Exceptions\CompraException;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleRecepcion;
use App\Models\Medicamento;
use App\Models\Proveedor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CompraService
{
    public const ESTADOS_COMPRA = [
        'PENDIENTE',
        'PARCIAL',
        'RECIBIDA',
        'CANCELADA',
    ];

    /**
     * Registra una nueva orden de compra a proveedor calculando subtotales y total en el servidor.
     *
     * @param Proveedor|int $proveedor
     * @param User|int $usuario
     * @param array<int, array{
     *     medicamento_id: int,
     *     cantidad_solicitada: int,
     *     precio_unitario: float|int|string
     * }> $partidas
     * @param string|null $fecha
     * @param string|null $observaciones
     * @return Compra
     *
     * @throws CompraException
     * @throws InvalidArgumentException
     */
    public function crearOrdenCompra(
        Proveedor|int $proveedor,
        User|int $usuario,
        array $partidas,
        ?string $fecha = null,
        ?string $observaciones = null
    ): Compra {
        $proveedorId = $proveedor instanceof Proveedor ? $proveedor->id : $proveedor;
        $usuarioId = $usuario instanceof User ? $usuario->id : $usuario;

        if (empty($partidas)) {
            throw new InvalidArgumentException('La orden de compra debe contener al menos una partida.');
        }

        if (! Proveedor::where('id', $proveedorId)->where('activo', true)->exists()) {
            throw new CompraException("El proveedor con ID {$proveedorId} no existe o se encuentra inactivo.");
        }

        if (! User::where('id', $usuarioId)->where('estado', 'ACTIVO')->exists()) {
            throw new CompraException("El usuario con ID {$usuarioId} no existe o se encuentra inactivo.");
        }

        return DB::transaction(function () use ($proveedorId, $usuarioId, $partidas, $fecha, $observaciones): Compra {
            /** @var Proveedor|null $proveedorActivo */
            $proveedorActivo = Proveedor::where('id', $proveedorId)
                ->where('activo', true)
                ->lockForUpdate()
                ->first();

            if (! $proveedorActivo) {
                throw new CompraException("El proveedor con ID {$proveedorId} no existe o se encuentra inactivo.");
            }

            $totalCompra = 0.00;
            $detallesParaInsertar = [];
            $medicamentosVistos = [];

            foreach ($partidas as $indice => $partida) {
                $medicamentoId = isset($partida['medicamento_id']) ? (int) $partida['medicamento_id'] : null;
                $cantidad = (int) ($partida['cantidad_solicitada'] ?? 0);
                $precioUnitario = round((float) ($partida['precio_unitario'] ?? -1), 2);

                if (! $medicamentoId || ! Medicamento::where('id', $medicamentoId)->where('activo', true)->exists()) {
                    throw new CompraException("El medicamento especificado en la partida #{$indice} no existe o no está activo.");
                }

                if (in_array($medicamentoId, $medicamentosVistos, true)) {
                    throw new CompraException("El medicamento ID {$medicamentoId} está duplicado dentro de la misma orden de compra.");
                }
                $medicamentosVistos[] = $medicamentoId;

                if ($cantidad <= 0) {
                    throw new InvalidArgumentException("La cantidad solicitada en la partida #{$indice} debe ser mayor a cero.");
                }

                if (! is_numeric($partida['precio_unitario'] ?? null) || $precioUnitario < 0) {
                    throw new InvalidArgumentException("El precio unitario en la partida #{$indice} no puede ser negativo.");
                }

                $subtotal = round($cantidad * $precioUnitario, 2);
                $totalCompra += $subtotal;

                $detallesParaInsertar[] = [
                    'medicamento_id' => $medicamentoId,
                    'cantidad_solicitada' => $cantidad,
                    'precio_unitario' => $precioUnitario,
                    'subtotal' => $subtotal,
                ];
            }

            $fechaEmision = $fecha ? Carbon::parse($fecha)->toDateString() : Carbon::today()->toDateString();

            $compra = Compra::create([
                'proveedor_id' => $proveedorActivo->id,
                'usuario_id' => $usuarioId,
                'folio' => $this->generarFolioCompra($fechaEmision),
                'fecha' => $fechaEmision,
                'estado' => 'PENDIENTE',
                'total' => round($totalCompra, 2),
                'observaciones' => $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null,
            ]);

            foreach ($detallesParaInsertar as $detalle) {
                $compra->detalles()->create($detalle);
            }

            app(BitacoraService::class)->registrar(
                $usuarioId,
                'COMPRAS',
                'CREAR_ORDEN',
                "Orden de compra {$compra->folio} registrada.",
                [
                    'compra_id' => $compra->id,
                    'folio' => $compra->folio,
                    'proveedor_id' => $compra->proveedor_id,
                    'total' => (float) $compra->total,
                ]
            );

            return $compra->load(['detalles.medicamento', 'proveedor', 'usuario']);
        });
    }

    /**
     * Calcula la cantidad física recibida (excluyendo recepciones rechazadas) para un renglón.
     */
    public function obtenerCantidadRecibidaPorDetalle(DetalleCompra $detalle): int
    {
        return (int) DetalleRecepcion::where('detalle_compra_id', $detalle->id)
            ->whereHas('recepcion', fn ($query) => $query->where('estado', '!=', 'RECHAZADO'))
            ->sum('cantidad_recibida');
    }

    /**
     * Calcula la cantidad física pendiente de recibir para un renglón de orden de compra.
     */
    public function obtenerCantidadPendientePorDetalle(DetalleCompra $detalle): int
    {
        $recibido = $this->obtenerCantidadRecibidaPorDetalle($detalle);

        return max(0, (int) $detalle->cantidad_solicitada - $recibido);
    }

    /**
     * Reevalúa y actualiza de forma coherente el estado de la compra según las cantidades recibidas.
     *
     * @return string Estado resultante ('PENDIENTE', 'PARCIAL', 'RECIBIDA', 'CANCELADA')
     */
    public function actualizarEstadoCompra(Compra $compra): string
    {
        if ($compra->estado === 'CANCELADA') {
            return 'CANCELADA';
        }

        $detalles = $compra->detalles()->with([
            'detallesRecepcion' => fn ($query) => $query->whereHas(
                'recepcion',
                fn ($recepcionQuery) => $recepcionQuery->where('estado', '!=', 'RECHAZADO')
            ),
        ])->get();

        if ($detalles->isEmpty()) {
            return $compra->estado;
        }

        $totalSolicitado = $detalles->sum('cantidad_solicitada');
        $totalRecibido = 0;
        $todasPartidasCompletas = true;

        foreach ($detalles as $detalle) {
            $recibido = (int) $detalle->detallesRecepcion->sum('cantidad_recibida');
            $totalRecibido += $recibido;
            if ($recibido < $detalle->cantidad_solicitada) {
                $todasPartidasCompletas = false;
            }
        }

        if ($totalRecibido === 0) {
            $nuevoEstado = 'PENDIENTE';
        } elseif ($todasPartidasCompletas || $totalRecibido >= $totalSolicitado) {
            $nuevoEstado = 'RECIBIDA';
        } else {
            $nuevoEstado = 'PARCIAL';
        }

        if ($compra->estado !== $nuevoEstado) {
            $compra->estado = $nuevoEstado;
            $compra->save();
        }

        return $nuevoEstado;
    }

    /**
     * Cancela una orden de compra siempre que no haya tenido recepciones aceptadas previas.
     *
     * @throws CompraException
     */
    public function cancelarCompra(Compra|int $compra, User|int $usuario, string $motivo): Compra
    {
        $compraId = $compra instanceof Compra ? $compra->id : $compra;
        $usuarioId = $usuario instanceof User ? $usuario->id : $usuario;
        $motivoLimpio = trim($motivo);

        if ($motivoLimpio === '') {
            throw new InvalidArgumentException('Debe especificarse un motivo para cancelar la orden de compra.');
        }

        return DB::transaction(function () use ($compraId, $usuarioId, $motivoLimpio): Compra {
            /** @var Compra $compraModel */
            $compraModel = Compra::where('id', $compraId)->lockForUpdate()->firstOrFail();

            if ($compraModel->estado === 'CANCELADA') {
                throw new CompraException("La orden de compra #{$compraModel->id} ya se encuentra cancelada.");
            }

            if ($compraModel->estado === 'RECIBIDA' || $compraModel->estado === 'PARCIAL') {
                throw new CompraException(
                    "No se puede cancelar la orden de compra #{$compraModel->id} porque ya cuenta con mercancía recibida."
                );
            }

            $tieneRecepcionesValidas = $compraModel->recepciones()
                ->where('estado', '!=', 'RECHAZADO')
                ->exists();

            if ($tieneRecepcionesValidas) {
                throw new CompraException(
                    "No se puede cancelar la orden de compra #{$compraModel->id} porque tiene recepciones registradas."
                );
            }

            $compraModel->estado = 'CANCELADA';
            $compraModel->motivo_cancelacion = $motivoLimpio;
            $compraModel->save();

            app(BitacoraService::class)->registrar(
                $usuarioId,
                'COMPRAS',
                'CANCELAR_ORDEN',
                "Orden de compra {$compraModel->folio} cancelada.",
                [
                    'compra_id' => $compraModel->id,
                    'motivo' => $motivoLimpio,
                ]
            );

            return $compraModel;
        });
    }

    protected function generarFolioCompra(string $fecha): string
    {
        $fechaCompacta = Carbon::parse($fecha)->format('Ymd');
        do {
            $folio = 'OC-'.$fechaCompacta.'-'.strtoupper(Str::random(6));
        } while (Compra::where('folio', $folio)->exists());

        return $folio;
    }
}
