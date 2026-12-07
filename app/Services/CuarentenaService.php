<?php

namespace App\Services;

use App\Exceptions\InventarioException;
use App\Exceptions\LoteNoAptoException;
use App\Models\Lote;
use App\Models\LoteEstadoHistorial;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CuarentenaService
{
    public function __construct(
        protected InventarioService $inventarioService,
        protected CaducidadService $caducidadService
    ) {
    }

    /**
     * Ingresa un lote a estado CUARENTENA registrando motivo, responsable, fecha e historial.
     *
     * @throws InventarioException
     */
    public function ponerEnCuarentena(
        Lote|int $lote,
        User|int $usuario,
        string $motivo,
        ?string $observaciones = null
    ): Lote {
        $motivoLimpio = trim($motivo);
        if (mb_strlen($motivoLimpio) < 5) {
            throw new InventarioException('Debe especificar un motivo detallado (al menos 5 caracteres) para ingresar el lote a cuarentena.');
        }

        $loteId = $lote instanceof Lote ? $lote->id : $lote;
        $usuarioModel = $usuario instanceof User ? $usuario : User::findOrFail($usuario);

        if ($usuarioModel->estado !== 'ACTIVO') {
            throw new InventarioException("El usuario '{$usuarioModel->usuario}' no está activo para gestionar cuarentenas.");
        }

        $obsLimpias = $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null;

        return DB::transaction(function () use ($loteId, $usuarioModel, $motivoLimpio, $obsLimpias): Lote {
            /** @var Lote $loteBloqueado */
            $loteBloqueado = Lote::where('id', $loteId)->lockForUpdate()->firstOrFail();

            if ($loteBloqueado->estado === 'CUARENTENA') {
                throw new LoteNoAptoException("El lote '{$loteBloqueado->numero_lote}' ya se encuentra en CUARENTENA.");
            }

            $estadoAnterior = $loteBloqueado->estado;
            $ahora = Carbon::now();

            $loteBloqueado->estado = 'CUARENTENA';
            $loteBloqueado->motivo_cuarentena = $motivoLimpio;
            $loteBloqueado->fecha_cuarentena = $ahora;
            $loteBloqueado->cuarentena_usuario_id = $usuarioModel->id;
            $loteBloqueado->observaciones_cuarentena = $obsLimpias;
            $loteBloqueado->save();

            LoteEstadoHistorial::create([
                'lote_id' => $loteBloqueado->id,
                'usuario_id' => $usuarioModel->id,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => 'CUARENTENA',
                'accion' => 'INGRESO_CUARENTENA',
                'motivo' => $motivoLimpio,
                'observaciones' => $obsLimpias,
                'fecha_hora' => $ahora,
            ]);

            app(BitacoraService::class)->registrar(
                $usuarioModel->id,
                'CUARENTENA',
                'INGRESAR_LOTE',
                "Lote {$loteBloqueado->numero_lote} ingresado a cuarentena.",
                [
                    'lote_id' => $loteBloqueado->id,
                    'estado_anterior' => $estadoAnterior,
                    'motivo' => $motivoLimpio,
                ]
            );

            return $loteBloqueado->fresh(['medicamento', 'cuarentenaUsuario']);
        });
    }

    /**
     * Libera un lote de cuarentena únicamente tras validar caducidad, integridad y aceptación.
     *
     * @throws LoteNoAptoException
     * @throws InventarioException
     */
    public function liberarDeCuarentena(
        Lote|int $lote,
        User|int $usuario,
        bool $integridadVerificada,
        bool $condicionesAceptacion,
        string $observaciones
    ): Lote {
        if (! $integridadVerificada || ! $condicionesAceptacion) {
            throw new LoteNoAptoException(
                'No se puede liberar un lote de cuarentena sin confirmar su integridad física y condiciones de aceptación.'
            );
        }

        $obsLimpias = trim($observaciones);
        if (mb_strlen($obsLimpias) < 5) {
            throw new InventarioException('Debe registrar observaciones de liberación (al menos 5 caracteres).');
        }

        $loteId = $lote instanceof Lote ? $lote->id : $lote;
        $usuarioModel = $usuario instanceof User ? $usuario : User::findOrFail($usuario);

        if ($usuarioModel->estado !== 'ACTIVO') {
            throw new InventarioException("El usuario '{$usuarioModel->usuario}' no está activo para liberar lotes.");
        }

        return DB::transaction(function () use ($loteId, $usuarioModel, $obsLimpias): Lote {
            /** @var Lote $loteBloqueado */
            $loteBloqueado = Lote::where('id', $loteId)->lockForUpdate()->firstOrFail();

            if ($loteBloqueado->estado !== 'CUARENTENA') {
                throw new LoteNoAptoException(
                    "El lote '{$loteBloqueado->numero_lote}' no se encuentra en CUARENTENA (estado actual: {$loteBloqueado->estado})."
                );
            }

            $fechaCaducidad = $loteBloqueado->fecha_caducidad
                ? Carbon::parse($loteBloqueado->fecha_caducidad)->startOfDay()
                : null;

            if ($fechaCaducidad !== null && $fechaCaducidad->lessThanOrEqualTo(Carbon::today())) {
                throw new LoteNoAptoException(
                    "No se puede liberar el lote '{$loteBloqueado->numero_lote}' porque está caducado ({$fechaCaducidad->toDateString()}). Procede con el rechazo definitivo."
                );
            }

            if ((int) $loteBloqueado->cantidad_disponible <= 0) {
                throw new LoteNoAptoException(
                    "No se puede liberar como disponible el lote '{$loteBloqueado->numero_lote}' porque no tiene existencias disponibles."
                );
            }

            // Se evalúa el estado resultante con CaducidadService como fuente única de verdad
            $loteBloqueado->estado = 'DISPONIBLE';
            $nuevoEstado = $this->caducidadService->determinarEstadoPorStock(
                $loteBloqueado,
                (int) $loteBloqueado->cantidad_disponible
            );

            $ahora = Carbon::now();
            $loteBloqueado->estado = $nuevoEstado;
            $loteBloqueado->observaciones_cuarentena = $obsLimpias;
            $loteBloqueado->save();

            LoteEstadoHistorial::create([
                'lote_id' => $loteBloqueado->id,
                'usuario_id' => $usuarioModel->id,
                'estado_anterior' => 'CUARENTENA',
                'estado_nuevo' => $nuevoEstado,
                'accion' => 'LIBERACION',
                'motivo' => 'Liberación autorizada tras validación de caducidad e integridad',
                'observaciones' => $obsLimpias,
                'fecha_hora' => $ahora,
            ]);

            app(BitacoraService::class)->registrar(
                $usuarioModel->id,
                'CUARENTENA',
                'LIBERAR_LOTE',
                "Lote {$loteBloqueado->numero_lote} liberado de cuarentena hacia {$nuevoEstado}.",
                [
                    'lote_id' => $loteBloqueado->id,
                    'estado_nuevo' => $nuevoEstado,
                    'observaciones' => $obsLimpias,
                ]
            );

            return $loteBloqueado->fresh(['medicamento', 'cuarentenaUsuario']);
        });
    }

    /**
     * Rechaza definitivamente un lote en cuarentena, dando de baja sus existencias mediante movimiento trazable.
     *
     * @throws LoteNoAptoException
     * @throws InventarioException
     */
    public function rechazarDefinitivamente(
        Lote|int $lote,
        User|int $usuario,
        string $motivo,
        ?string $observaciones = null
    ): Lote {
        $motivoLimpio = trim($motivo);
        if (mb_strlen($motivoLimpio) < 5) {
            throw new InventarioException('Debe especificar un motivo de rechazo definitivo (al menos 5 caracteres).');
        }

        $loteId = $lote instanceof Lote ? $lote->id : $lote;
        $usuarioModel = $usuario instanceof User ? $usuario : User::findOrFail($usuario);

        if ($usuarioModel->estado !== 'ACTIVO') {
            throw new InventarioException("El usuario '{$usuarioModel->usuario}' no está activo para rechazar lotes.");
        }

        $obsLimpias = $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null;

        return DB::transaction(function () use ($loteId, $usuarioModel, $motivoLimpio, $obsLimpias): Lote {
            /** @var Lote $loteBloqueado */
            $loteBloqueado = Lote::where('id', $loteId)->lockForUpdate()->firstOrFail();

            if ($loteBloqueado->estado !== 'CUARENTENA') {
                throw new LoteNoAptoException(
                    "Solo pueden rechazarse definitivamente lotes que se encuentren en CUARENTENA (estado actual: {$loteBloqueado->estado})."
                );
            }

            $disponible = (int) $loteBloqueado->cantidad_disponible;
            if ($disponible > 0) {
                $this->inventarioService->registrarMovimiento(
                    $loteBloqueado,
                    $usuarioModel,
                    'AJUSTE',
                    -$disponible,
                    "Rechazo definitivo de cuarentena: {$motivoLimpio}"
                );
                $loteBloqueado->refresh();
            }

            $fechaCaducidad = $loteBloqueado->fecha_caducidad
                ? Carbon::parse($loteBloqueado->fecha_caducidad)->startOfDay()
                : null;
            $estaCaducado = $fechaCaducidad !== null && $fechaCaducidad->lessThanOrEqualTo(Carbon::today());

            $nuevoEstado = $estaCaducado ? 'CADUCADO' : 'AGOTADO';
            $ahora = Carbon::now();

            $loteBloqueado->estado = $nuevoEstado;
            $loteBloqueado->observaciones_cuarentena = $obsLimpias ?? $motivoLimpio;
            $loteBloqueado->save();

            LoteEstadoHistorial::create([
                'lote_id' => $loteBloqueado->id,
                'usuario_id' => $usuarioModel->id,
                'estado_anterior' => 'CUARENTENA',
                'estado_nuevo' => $nuevoEstado,
                'accion' => 'RECHAZO_DEFINITIVO',
                'motivo' => $motivoLimpio,
                'observaciones' => $obsLimpias,
                'fecha_hora' => $ahora,
            ]);

            app(BitacoraService::class)->registrar(
                $usuarioModel->id,
                'CUARENTENA',
                'RECHAZAR_LOTE',
                "Lote {$loteBloqueado->numero_lote} rechazado definitivamente ({$disponible} unidades dadas de baja).",
                [
                    'lote_id' => $loteBloqueado->id,
                    'unidades_baja' => $disponible,
                    'estado_nuevo' => $nuevoEstado,
                    'motivo' => $motivoLimpio,
                ]
            );

            return $loteBloqueado->fresh(['medicamento', 'cuarentenaUsuario']);
        });
    }
}
