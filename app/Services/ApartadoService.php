<?php

namespace App\Services;

use App\Exceptions\ApartadoException;
use App\Models\Apartado;
use App\Models\ApartadoEstadoHistorial;
use App\Models\Medicamento;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class ApartadoService
{
    public function __construct(
        protected DisponibilidadApartadoService $disponibilidadService,
        protected VentaService $ventaService
    ) {}

    /**
     * Crea un apartado de medicamentos en estado PENDIENTE para un cliente autenticado y activo,
     * bloqueando filas clave para evitar sobreapartados por concurrencia.
     * No descuenta existencias físicas.
     *
     * @param  array<int, array{medicamento_id: int, cantidad: int}>  $partidas
     *
     * @throws ApartadoException
     * @throws InvalidArgumentException
     */
    public function crearApartado(
        User|int $cliente,
        array $partidas,
        ?string $observaciones = null,
        ?string $tokenOperacion = null
    ): Apartado {
        if (empty($partidas)) {
            throw new InvalidArgumentException('El apartado debe incluir al menos un medicamento.');
        }

        $clienteId = $cliente instanceof User ? $cliente->id : $cliente;
        $tokenLimpio = $tokenOperacion !== null && trim($tokenOperacion) !== '' ? trim($tokenOperacion) : null;
        $obsLimpias = $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null;

        $partidasNormalizadas = [];
        $medicamentoIds = [];
        $maxUnidadesMed = config('apartados.max_unidades_por_medicamento');

        foreach ($partidas as $indice => $partida) {
            $medId = isset($partida['medicamento_id']) && is_numeric($partida['medicamento_id'])
                ? (int) $partida['medicamento_id']
                : 0;
            $cantidadRaw = $partida['cantidad'] ?? null;

            if ($medId <= 0) {
                throw new InvalidArgumentException("El medicamento especificado en la partida #{$indice} es inválido.");
            }

            if (! is_numeric($cantidadRaw) || (int) $cantidadRaw != $cantidadRaw || (int) $cantidadRaw <= 0) {
                throw new InvalidArgumentException("La cantidad solicitada en la partida #{$indice} debe ser un entero positivo.");
            }

            $cantidad = (int) $cantidadRaw;

            if ($maxUnidadesMed !== null && $cantidad > (int) $maxUnidadesMed) {
                throw new ApartadoException(
                    "La cantidad solicitada ({$cantidad}) supera el máximo permitido por medicamento ({$maxUnidadesMed})."
                );
            }

            if (in_array($medId, $medicamentoIds, true)) {
                throw new ApartadoException("El medicamento ID {$medId} está duplicado en la misma solicitud de apartado.");
            }

            $medicamentoIds[] = $medId;
            $partidasNormalizadas[$medId] = $cantidad;
        }

        sort($medicamentoIds);

        return DB::transaction(function () use (
            $clienteId,
            $medicamentoIds,
            $partidasNormalizadas,
            $obsLimpias,
            $tokenLimpio
        ): Apartado {
            /** @var User $clienteBloqueado */
            $clienteBloqueado = User::where('id', $clienteId)->lockForUpdate()->firstOrFail();

            if ($clienteBloqueado->tipo_cuenta !== User::CLIENTE) {
                throw new ApartadoException('Solo las cuentas de clientes pueden generar apartados de mostrador.');
            }

            if ($clienteBloqueado->estado !== 'ACTIVO') {
                throw new ApartadoException('La cuenta del cliente se encuentra inactiva y no puede crear apartados.');
            }

            if ($tokenLimpio !== null) {
                $duplicado = Apartado::where('token_operacion', $tokenLimpio)
                    ->lockForUpdate()
                    ->first();

                if ($duplicado) {
                    throw new ApartadoException(
                        "La solicitud de apartado ya fue procesada previamente (Folio {$duplicado->folio})."
                    );
                }
            }

            $ahora = Carbon::now();
            $maxActivos = max(1, (int) config('apartados.max_activos_por_cliente', 3));
            $activosCliente = Apartado::where('cliente_id', $clienteBloqueado->id)
                ->whereIn('estado', Apartado::ESTADOS_COMPROMETIDOS)
                ->where('fecha_vencimiento', '>', $ahora)
                ->lockForUpdate()
                ->count();

            if ($activosCliente >= $maxActivos) {
                throw new ApartadoException(
                    "Alcanzaste el límite máximo de {$maxActivos} apartados vigentes simultáneos."
                );
            }

            $medicamentos = Medicamento::with(['categoria', 'marca', 'laboratorio', 'presentacion'])
                ->whereIn('id', $medicamentoIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalEstimado = 0.00;
            $detallesParaCrear = [];

            foreach ($medicamentoIds as $medId) {
                /** @var Medicamento|null $medicamento */
                $medicamento = $medicamentos->get($medId);
                if (! $medicamento) {
                    throw new ApartadoException("El medicamento ID {$medId} no existe.");
                }

                $this->disponibilidadService->validarElegibilidadMedicamento($medicamento);

                $cantidadSolicitada = $partidasNormalizadas[$medId];
                $disponible = $this->disponibilidadService->obtenerDisponibleParaApartarBloqueado($medId);

                if ($cantidadSolicitada > $disponible) {
                    throw new ApartadoException(
                        "Disponibilidad insuficiente para '{$medicamento->nombre}'. Disponible para apartar: {$disponible}, solicitado: {$cantidadSolicitada}."
                    );
                }

                $precioReferencia = $medicamento->precio_venta !== null
                    ? round((float) $medicamento->precio_venta, 2)
                    : null;
                $subtotalReferencia = $precioReferencia !== null
                    ? round($precioReferencia * $cantidadSolicitada, 2)
                    : 0.00;
                $totalEstimado += $subtotalReferencia;

                $detallesParaCrear[] = [
                    'medicamento_id' => $medId,
                    'cantidad' => $cantidadSolicitada,
                    'precio_unitario_referencia' => $precioReferencia,
                    'subtotal_referencia' => $subtotalReferencia,
                    'requiere_receta' => (bool) $medicamento->requiere_receta,
                ];
            }

            $duracionHoras = max(1, (int) config('apartados.duracion_horas', 48));
            $politicaPrecio = (string) config('apartados.politica_precio', 'PRECIO_REFERENCIA_CATALOGO');

            $apartado = Apartado::create([
                'folio' => $this->generarFolioApartado($ahora),
                'cliente_id' => $clienteBloqueado->id,
                'estado' => Apartado::ESTADO_PENDIENTE,
                'fecha_apartado' => $ahora,
                'fecha_vencimiento' => $ahora->copy()->addHours($duracionHoras),
                'observaciones' => $obsLimpias,
                'politica_precio_aplicada' => $politicaPrecio,
                'total_estimado' => round($totalEstimado, 2),
                'token_operacion' => $tokenLimpio,
            ]);

            foreach ($detallesParaCrear as $detalle) {
                $apartado->detalles()->create($detalle);
            }

            ApartadoEstadoHistorial::create([
                'apartado_id' => $apartado->id,
                'usuario_id' => $clienteBloqueado->id,
                'estado_anterior' => 'NUEVO',
                'estado_nuevo' => Apartado::ESTADO_PENDIENTE,
                'accion' => 'CREACION',
                'motivo' => 'Apartado generado por el cliente',
                'observaciones' => $obsLimpias,
                'fecha_hora' => $ahora,
            ]);

            app(BitacoraService::class)->registrar(
                $clienteBloqueado->id,
                'APARTADOS',
                'CREAR_APARTADO',
                "Apartado {$apartado->folio} creado por cliente.",
                [
                    'apartado_id' => $apartado->id,
                    'folio' => $apartado->folio,
                    'fecha_vencimiento' => $apartado->fecha_vencimiento->toDateTimeString(),
                    'total_estimado' => (float) $apartado->total_estimado,
                ]
            );

            return $apartado->load(['detalles.medicamento.presentacion', 'cliente', 'estadoHistoriales']);
        });
    }

    /**
     * Inicia la preparación de un apartado PENDIENTE (o legado VIGENTE).
     * Mantiene las unidades comprometidas y NO descuenta inventario físico.
     *
     * @throws ApartadoException
     */
    public function iniciarPreparacion(
        Apartado|int $apartado,
        User|int $trabajador,
        ?string $observaciones = null
    ): Apartado {
        $apartadoId = $apartado instanceof Apartado ? $apartado->id : $apartado;
        $trabajadorModel = $trabajador instanceof User ? $trabajador : User::findOrFail($trabajador);

        if ($trabajadorModel->tipo_cuenta !== User::TRABAJADOR || $trabajadorModel->estado !== 'ACTIVO') {
            throw new ApartadoException('Solo un trabajador activo puede iniciar la preparación de apartados.');
        }

        if (! $trabajadorModel->hasPermission('apartados.preparar')) {
            throw new ApartadoException('No tienes permiso para preparar apartados.');
        }

        $obsLimpias = $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null;

        return DB::transaction(function () use ($apartadoId, $trabajadorModel, $obsLimpias): Apartado {
            /** @var Apartado $apartadoBloqueado */
            $apartadoBloqueado = Apartado::where('id', $apartadoId)->lockForUpdate()->firstOrFail();

            if (! in_array($apartadoBloqueado->estado, [Apartado::ESTADO_PENDIENTE, Apartado::ESTADO_VIGENTE], true)) {
                throw new ApartadoException(
                    "No se puede iniciar la preparación del apartado {$apartadoBloqueado->folio} porque su estado actual es {$apartadoBloqueado->estado}."
                );
            }

            if ($apartadoBloqueado->fecha_vencimiento !== null && $apartadoBloqueado->fecha_vencimiento->lessThanOrEqualTo(Carbon::now())) {
                throw new ApartadoException(
                    "El apartado {$apartadoBloqueado->folio} ha vencido y no puede iniciar preparación."
                );
            }

            $estadoAnterior = $apartadoBloqueado->estado;
            $ahora = Carbon::now();

            $apartadoBloqueado->estado = Apartado::ESTADO_EN_PREPARACION;
            $apartadoBloqueado->preparacion_usuario_id = $trabajadorModel->id;
            $apartadoBloqueado->fecha_inicio_preparacion = $ahora;
            $apartadoBloqueado->usuario_gestion_id = $trabajadorModel->id;
            $apartadoBloqueado->save();

            ApartadoEstadoHistorial::create([
                'apartado_id' => $apartadoBloqueado->id,
                'usuario_id' => $trabajadorModel->id,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => Apartado::ESTADO_EN_PREPARACION,
                'accion' => 'INICIO_PREPARACION',
                'motivo' => 'Inicio de preparación operativa en farmacia',
                'observaciones' => $obsLimpias,
                'fecha_hora' => $ahora,
            ]);

            app(BitacoraService::class)->registrar(
                $trabajadorModel->id,
                'APARTADOS',
                'INICIAR_PREPARACION',
                "Preparación iniciada para apartado {$apartadoBloqueado->folio}.",
                [
                    'apartado_id' => $apartadoBloqueado->id,
                    'folio' => $apartadoBloqueado->folio,
                    'estado_anterior' => $estadoAnterior,
                ]
            );

            return $apartadoBloqueado->fresh([
                'cliente',
                'usuarioGestion',
                'preparacionUsuario',
                'listoUsuario',
                'cancelacionUsuario',
                'detalles.medicamento.presentacion',
                'estadoHistoriales.usuario',
            ]);
        });
    }

    /**
     * Marca un apartado EN_PREPARACION como LISTO_PARA_RECOGER.
     * Mantiene las unidades comprometidas, NO genera venta ni descuenta inventario físico.
     *
     * @throws ApartadoException
     */
    public function marcarListoParaRecoger(
        Apartado|int $apartado,
        User|int $trabajador,
        ?string $observaciones = null
    ): Apartado {
        $apartadoId = $apartado instanceof Apartado ? $apartado->id : $apartado;
        $trabajadorModel = $trabajador instanceof User ? $trabajador : User::findOrFail($trabajador);

        if ($trabajadorModel->tipo_cuenta !== User::TRABAJADOR || $trabajadorModel->estado !== 'ACTIVO') {
            throw new ApartadoException('Solo un trabajador activo puede marcar apartados como listos para recoger.');
        }

        if (! $trabajadorModel->hasPermission('apartados.preparar')) {
            throw new ApartadoException('No tienes permiso para finalizar la preparación de apartados.');
        }

        $obsLimpias = $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null;

        return DB::transaction(function () use ($apartadoId, $trabajadorModel, $obsLimpias): Apartado {
            /** @var Apartado $apartadoBloqueado */
            $apartadoBloqueado = Apartado::where('id', $apartadoId)->lockForUpdate()->firstOrFail();

            if ($apartadoBloqueado->estado !== Apartado::ESTADO_EN_PREPARACION) {
                throw new ApartadoException(
                    "El apartado {$apartadoBloqueado->folio} debe estar EN_PREPARACION para marcarse como LISTO_PARA_RECOGER (estado actual: {$apartadoBloqueado->estado})."
                );
            }

            if ($apartadoBloqueado->fecha_vencimiento !== null && $apartadoBloqueado->fecha_vencimiento->lessThanOrEqualTo(Carbon::now())) {
                throw new ApartadoException(
                    "El apartado {$apartadoBloqueado->folio} ha vencido y no puede marcarse como listo para recoger."
                );
            }

            $ahora = Carbon::now();

            $apartadoBloqueado->estado = Apartado::ESTADO_LISTO_PARA_RECOGER;
            $apartadoBloqueado->listo_usuario_id = $trabajadorModel->id;
            $apartadoBloqueado->fecha_listo = $ahora;
            $apartadoBloqueado->usuario_gestion_id = $trabajadorModel->id;
            $apartadoBloqueado->save();

            ApartadoEstadoHistorial::create([
                'apartado_id' => $apartadoBloqueado->id,
                'usuario_id' => $trabajadorModel->id,
                'estado_anterior' => Apartado::ESTADO_EN_PREPARACION,
                'estado_nuevo' => Apartado::ESTADO_LISTO_PARA_RECOGER,
                'accion' => 'LISTO_PARA_RECOGER',
                'motivo' => 'Preparación completada y lista para entrega en mostrador',
                'observaciones' => $obsLimpias,
                'fecha_hora' => $ahora,
            ]);

            app(BitacoraService::class)->registrar(
                $trabajadorModel->id,
                'APARTADOS',
                'MARCAR_LISTO',
                "Apartado {$apartadoBloqueado->folio} marcado como LISTO_PARA_RECOGER.",
                [
                    'apartado_id' => $apartadoBloqueado->id,
                    'folio' => $apartadoBloqueado->folio,
                ]
            );

            return $apartadoBloqueado->fresh([
                'cliente',
                'usuarioGestion',
                'preparacionUsuario',
                'listoUsuario',
                'cancelacionUsuario',
                'detalles.medicamento.presentacion',
                'estadoHistoriales.usuario',
            ]);
        });
    }

    /**
     * Cancela un apartado activo (PENDIENTE, EN_PREPARACION, LISTO_PARA_RECOGER o legado VIGENTE)
     * liberando inmediatamente las unidades comprometidas sin tocar stock físico.
     *
     * @throws ApartadoException
     */
    public function cancelarApartado(
        Apartado|int $apartado,
        User|int $actor,
        ?string $motivo = null
    ): Apartado {
        $apartadoId = $apartado instanceof Apartado ? $apartado->id : $apartado;
        $actorModel = $actor instanceof User ? $actor : User::findOrFail($actor);

        if ($actorModel->estado !== 'ACTIVO') {
            throw new ApartadoException('Tu cuenta no está activa para realizar cancelaciones.');
        }

        $motivoLimpio = $motivo !== null ? trim($motivo) : '';

        return DB::transaction(function () use ($apartadoId, $actorModel, $motivoLimpio): Apartado {
            /** @var Apartado $apartadoBloqueado */
            $apartadoBloqueado = Apartado::where('id', $apartadoId)->lockForUpdate()->firstOrFail();

            if ($actorModel->tipo_cuenta === User::CLIENTE) {
                if ((int) $apartadoBloqueado->cliente_id !== (int) $actorModel->id) {
                    throw new ApartadoException('No tienes autorización para cancelar un apartado de otro cliente.');
                }
                $accion = 'CANCELACION_CLIENTE';
                $motivoFinal = $motivoLimpio !== '' ? $motivoLimpio : 'Cancelado por el cliente';
                $usuarioGestionId = null;
                $cancelacionUsuarioId = $actorModel->id;
            } elseif ($actorModel->tipo_cuenta === User::TRABAJADOR) {
                if (! $actorModel->hasPermission('apartados.gestionar')) {
                    throw new ApartadoException('No tienes permiso para cancelar apartados administrativos.');
                }
                if (mb_strlen($motivoLimpio) < 5) {
                    throw new ApartadoException('Debe indicarse un motivo de cancelación de al menos 5 caracteres.');
                }
                $accion = 'CANCELACION_ADMIN';
                $motivoFinal = $motivoLimpio;
                $usuarioGestionId = $actorModel->id;
                $cancelacionUsuarioId = $actorModel->id;
            } else {
                throw new ApartadoException('Tipo de cuenta no autorizado para cancelar apartados.');
            }

            if (! in_array($apartadoBloqueado->estado, Apartado::ESTADOS_COMPROMETIDOS, true)) {
                throw new ApartadoException(
                    "El apartado {$apartadoBloqueado->folio} no puede cancelarse porque su estado es {$apartadoBloqueado->estado}."
                );
            }

            if ($apartadoBloqueado->fecha_vencimiento !== null && $apartadoBloqueado->fecha_vencimiento->lessThanOrEqualTo(Carbon::now())) {
                throw new ApartadoException(
                    "El apartado {$apartadoBloqueado->folio} ya alcanzó su fecha de vencimiento y no puede cancelarse."
                );
            }

            $estadoAnterior = $apartadoBloqueado->estado;
            $ahora = Carbon::now();

            $apartadoBloqueado->estado = Apartado::ESTADO_CANCELADO;
            $apartadoBloqueado->fecha_cancelacion = $ahora;
            $apartadoBloqueado->motivo_cancelacion = $motivoFinal;
            $apartadoBloqueado->cancelacion_usuario_id = $cancelacionUsuarioId;
            if ($usuarioGestionId !== null) {
                $apartadoBloqueado->usuario_gestion_id = $usuarioGestionId;
            }
            $apartadoBloqueado->save();

            ApartadoEstadoHistorial::create([
                'apartado_id' => $apartadoBloqueado->id,
                'usuario_id' => $actorModel->id,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => Apartado::ESTADO_CANCELADO,
                'accion' => $accion,
                'motivo' => $motivoFinal,
                'fecha_hora' => $ahora,
            ]);

            app(BitacoraService::class)->registrar(
                $actorModel->id,
                'APARTADOS',
                $accion,
                "Apartado {$apartadoBloqueado->folio} cancelado desde estado {$estadoAnterior}.",
                [
                    'apartado_id' => $apartadoBloqueado->id,
                    'folio' => $apartadoBloqueado->folio,
                    'estado_anterior' => $estadoAnterior,
                    'motivo' => $motivoFinal,
                ]
            );

            return $apartadoBloqueado->fresh([
                'detalles.medicamento',
                'cliente',
                'preparacionUsuario',
                'listoUsuario',
                'cancelacionUsuario',
                'estadoHistoriales.usuario',
            ]);
        });
    }

    /**
     * Marca como VENCIDO todos los apartados activos cuya fecha límite ya expiró,
     * liberando sus unidades comprometidas de forma idempotente.
     *
     * @return array{vencidos: int, folios: array<int, string>}
     */
    public function vencerApartadosExpirados(?User $actor = null): array
    {
        return DB::transaction(function () use ($actor): array {
            $ahora = Carbon::now();

            $expirados = Apartado::query()
                ->whereIn('estado', Apartado::ESTADOS_COMPROMETIDOS)
                ->where('fecha_vencimiento', '<=', $ahora)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $folios = [];
            foreach ($expirados as $apartado) {
                if (! in_array($apartado->estado, Apartado::ESTADOS_COMPROMETIDOS, true)) {
                    continue;
                }

                $estadoAnterior = $apartado->estado;
                $apartado->estado = Apartado::ESTADO_VENCIDO;
                if ($actor !== null) {
                    $apartado->usuario_gestion_id = $actor->id;
                }
                $apartado->save();

                ApartadoEstadoHistorial::create([
                    'apartado_id' => $apartado->id,
                    'usuario_id' => $actor?->id,
                    'estado_anterior' => $estadoAnterior,
                    'estado_nuevo' => Apartado::ESTADO_VENCIDO,
                    'accion' => 'VENCIMIENTO_AUTOMATICO',
                    'motivo' => 'Vencimiento automático por expiración del plazo límite',
                    'fecha_hora' => $ahora,
                ]);

                app(BitacoraService::class)->registrar(
                    $actor?->id ?? $apartado->cliente_id,
                    'APARTADOS',
                    'VENCIMIENTO_AUTOMATICO',
                    "Apartado {$apartado->folio} marcado como VENCIDO por expiración de plazo.",
                    [
                        'apartado_id' => $apartado->id,
                        'folio' => $apartado->folio,
                        'estado_anterior' => $estadoAnterior,
                        'ejecutado_por' => $actor?->usuario ?? 'SISTEMA_SCHEDULER',
                    ]
                );

                $folios[] = $apartado->folio;
            }

            return [
                'vencidos' => count($folios),
                'folios' => $folios,
            ];
        });
    }

    /**
     * Entrega un apartado LISTO_PARA_RECOGER (o legado VIGENTE) generando la venta real mediante VentaService
     * (FEFO + recetas + Kardex) dentro de una única transacción atómica.
     *
     * @param  array<int, int>  $recetaIds
     *
     * @throws ApartadoException
     */
    public function entregarApartado(
        Apartado|int $apartado,
        User|int $trabajador,
        array $recetaIds = [],
        float $descuentoGlobal = 0.0,
        float $tasaImpuesto = 0.0,
        array $lotesSeleccionados = []
    ): Apartado {
        $apartadoId = $apartado instanceof Apartado ? $apartado->id : $apartado;
        $trabajadorModel = $trabajador instanceof User ? $trabajador : User::findOrFail($trabajador);

        if ($trabajadorModel->tipo_cuenta !== User::TRABAJADOR || $trabajadorModel->estado !== 'ACTIVO') {
            throw new ApartadoException('Solo un trabajador activo puede entregar apartados.');
        }

        if (! $trabajadorModel->hasPermission('apartados.entregar') || ! $trabajadorModel->hasPermission('ventas.registrar')) {
            throw new ApartadoException('No tienes permisos autorizados para entregar apartados y registrar ventas.');
        }

        try {
            return DB::transaction(function () use (
                $apartadoId,
                $trabajadorModel,
                $recetaIds,
                $descuentoGlobal,
                $tasaImpuesto,
                $lotesSeleccionados
            ): Apartado {
                /** @var Apartado $apartadoBloqueado */
                $apartadoBloqueado = Apartado::with(['detalles.medicamento', 'cliente'])
                    ->where('id', $apartadoId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($apartadoBloqueado->venta_id !== null || $apartadoBloqueado->estado === Apartado::ESTADO_ENTREGADO) {
                    throw new ApartadoException(
                        "El apartado {$apartadoBloqueado->folio} ya fue entregado previamente."
                    );
                }

                if (! in_array($apartadoBloqueado->estado, Apartado::ESTADOS_ENTREGABLES, true)) {
                    throw new ApartadoException(
                        "El apartado {$apartadoBloqueado->folio} debe estar LISTO_PARA_RECOGER antes de entregarse (estado actual: {$apartadoBloqueado->estado})."
                    );
                }

                if ($apartadoBloqueado->fecha_vencimiento !== null && $apartadoBloqueado->fecha_vencimiento->lessThanOrEqualTo(Carbon::now())) {
                    throw new ApartadoException(
                        "El apartado {$apartadoBloqueado->folio} ha vencido y no puede entregarse."
                    );
                }

                if (! $apartadoBloqueado->cliente || $apartadoBloqueado->cliente->tipo_cuenta !== User::CLIENTE || $apartadoBloqueado->cliente->estado !== 'ACTIVO') {
                    throw new ApartadoException('El cliente propietario del apartado no es válido o se encuentra inactivo.');
                }

                if ($apartadoBloqueado->detalles->isEmpty()) {
                    throw new ApartadoException("El apartado {$apartadoBloqueado->folio} no contiene partidas para entregar.");
                }

                $medIds = $apartadoBloqueado->detalles->pluck('medicamento_id')->unique()->sort()->values()->all();
                $medicamentos = Medicamento::whereIn('id', $medIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $itemsVenta = [];
                foreach ($apartadoBloqueado->detalles as $detalle) {
                    if (empty($lotesSeleccionados[$detalle->medicamento_id])) {
                        throw new ApartadoException('Selecciona el lote de cada medicamento antes de cobrar el apartado.');
                    }
                    /** @var Medicamento|null $med */
                    $med = $medicamentos->get($detalle->medicamento_id);
                    if (! $med || ! $med->activo) {
                        throw new ApartadoException(
                            'Uno de los medicamentos del apartado dejó de estar activo para venta.'
                        );
                    }

                    if ($apartadoBloqueado->politica_precio_aplicada === 'PRECIO_CONGELADO_VIGENTE'
                        && $detalle->precio_unitario_referencia !== null) {
                        $precioUnitario = (float) $detalle->precio_unitario_referencia;
                    } else {
                        $precioUnitario = (float) ($med->precio_venta ?? $detalle->precio_unitario_referencia ?? 0.0);
                    }

                    $itemsVenta[] = [
                        'lote_id' => (int) $lotesSeleccionados[$detalle->medicamento_id],
                        'medicamento_id' => $detalle->medicamento_id,
                        'cantidad' => (int) $detalle->cantidad,
                        'precio_unitario' => $precioUnitario,
                    ];
                }

                $venta = $this->ventaService->procesarVenta(
                    $trabajadorModel,
                    $itemsVenta,
                    $recetaIds,
                    $descuentoGlobal,
                    $tasaImpuesto,
                    $apartadoBloqueado->id
                );

                $estadoAnterior = $apartadoBloqueado->estado;
                $ahora = Carbon::now();
                $apartadoBloqueado->venta_id = $venta->id;
                $apartadoBloqueado->estado = Apartado::ESTADO_ENTREGADO;
                $apartadoBloqueado->fecha_entrega = $ahora;
                $apartadoBloqueado->usuario_gestion_id = $trabajadorModel->id;
                $apartadoBloqueado->save();

                ApartadoEstadoHistorial::create([
                    'apartado_id' => $apartadoBloqueado->id,
                    'usuario_id' => $trabajadorModel->id,
                    'estado_anterior' => $estadoAnterior,
                    'estado_nuevo' => Apartado::ESTADO_ENTREGADO,
                    'accion' => 'ENTREGA_VENTA',
                    'motivo' => "Entregado en farmacia con venta {$venta->folio}",
                    'fecha_hora' => $ahora,
                ]);

                app(BitacoraService::class)->registrar(
                    $trabajadorModel->id,
                    'APARTADOS',
                    'ENTREGAR_APARTADO',
                    "Apartado {$apartadoBloqueado->folio} entregado con venta {$venta->folio}.",
                    [
                        'apartado_id' => $apartadoBloqueado->id,
                        'folio' => $apartadoBloqueado->folio,
                        'venta_id' => $venta->id,
                        'venta_folio' => $venta->folio,
                    ]
                );

                return $apartadoBloqueado->fresh([
                    'detalles.medicamento.presentacion',
                    'cliente',
                    'usuarioGestion',
                    'preparacionUsuario',
                    'listoUsuario',
                    'cancelacionUsuario',
                    'venta.detalles.ventasLotes.lote',
                    'venta.recetas',
                    'estadoHistoriales.usuario',
                ]);
            });
        } catch (Throwable $e) {
            app(BitacoraService::class)->registrar(
                $trabajadorModel->id,
                'APARTADOS',
                'ERROR_ENTREGA',
                "Fallo al entregar apartado #{$apartadoId}: {$e->getMessage()}",
                ['apartado_id' => $apartadoId]
            );

            throw $e;
        }
    }

    protected function generarFolioApartado(Carbon $fecha): string
    {
        $fechaCompacta = $fecha->format('Ymd');
        do {
            $folio = 'AP-'.$fechaCompacta.'-'.strtoupper(Str::random(6));
        } while (Apartado::where('folio', $folio)->exists());

        return $folio;
    }
}
