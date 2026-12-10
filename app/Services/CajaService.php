<?php

namespace App\Services;

use App\Models\CajaMovimiento;
use App\Models\CajaTurno;
use App\Models\Devolucion;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CajaService
{
    public function abrir(User $actor, int $fondo): CajaTurno
    {
        return DB::transaction(function () use ($actor, $fondo): CajaTurno {
            User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            if (CajaTurno::where('usuario_id', $actor->id)->whereNull('cierre')->exists()) {
                throw ValidationException::withMessages(['caja' => 'Ya tienes una caja abierta.']);
            }
            $turno = CajaTurno::create(['usuario_id' => $actor->id, 'apertura' => now(), 'fondo_centavos' => $fondo]);
            app(BitacoraService::class)->registrar($actor, 'CAJA', 'ABRIR', 'Apertura de caja', ['caja_id' => $turno->id, 'fondo_centavos' => $fondo]);

            return $turno;
        });
    }

    public function abierta(User $actor): CajaTurno
    {
        return CajaTurno::where('usuario_id', $actor->id)->whereNull('cierre')->lockForUpdate()->first()
            ?? throw ValidationException::withMessages(['caja' => 'Abre tu caja antes de registrar esta operación.']);
    }

    public function movimiento(User $actor, string $tipo, int $centavos, string $motivo): void
    {
        DB::transaction(function () use ($actor, $tipo, $centavos, $motivo): void {
            $turno = $this->abierta($actor);
            $importe = $tipo === 'SALIDA' ? -$centavos : $centavos;
            if ($turno->saldoCentavos() + $importe < 0) {
                throw ValidationException::withMessages(['importe' => 'La salida excede el saldo de caja.']);
            }
            CajaMovimiento::create(['caja_turno_id' => $turno->id, 'usuario_id' => $actor->id, 'tipo' => $tipo, 'importe_centavos' => $importe, 'motivo' => $motivo]);
            app(BitacoraService::class)->registrar($actor, 'CAJA', $tipo, $motivo, ['caja_id' => $turno->id, 'importe_centavos' => $importe]);
        });
    }

    public function registrarVenta(User $actor, Venta $venta, bool $cancelacion = false): void
    {
        $turno = $this->abierta($actor);
        $tipo = $cancelacion ? 'CANCELACION' : 'VENTA';
        $importe = (int) round((float) $venta->total * 100) * ($cancelacion ? -1 : 1);
        CajaMovimiento::firstOrCreate(['venta_id' => $venta->id, 'tipo' => $tipo], [
            'caja_turno_id' => $turno->id, 'usuario_id' => $actor->id,
            'importe_centavos' => $importe, 'motivo' => $tipo.' '.$venta->folio,
        ]);
    }

    public function cerrar(User $actor, int $contado): CajaTurno
    {
        return DB::transaction(function () use ($actor, $contado): CajaTurno {
            $turno = $this->abierta($actor);
            $turno->update(['cierre' => now(), 'esperado_centavos' => $turno->saldoCentavos(), 'contado_centavos' => $contado]);
            app(BitacoraService::class)->registrar($actor, 'CAJA', 'CERRAR', 'Cierre y arqueo de caja', ['caja_id' => $turno->id,
                'esperado_centavos' => $turno->esperado_centavos, 'contado_centavos' => $contado]);

            return $turno;
        });
    }

    public function registrarDevolucion(User $actor, Devolucion $devolucion): void
    {
        $turno = $this->abierta($actor);
        $venta = $devolucion->venta;
        $total = (int) round((float) $venta->total * 100);
        $neto = max(1, (int) round((float) $venta->detalles()->sum('subtotal') * 100));
        $base = 0.0;
        foreach ($devolucion->detalles()->with('ventaLote.detalleVenta')->get() as $detalle) {
            $origen = $detalle->ventaLote->detalleVenta;
            $base += (float) $origen->subtotal * 100 * $detalle->cantidad / $origen->cantidad;
        }
        $reintegrado = abs((int) CajaMovimiento::where('venta_id', $venta->id)->where('tipo', 'DEVOLUCION')->sum('importe_centavos'));
        $importe = $venta->estado === 'DEVUELTA_TOTAL' ? max(0, $total - $reintegrado) : min(max(0, $total - $reintegrado), (int) round($total * $base / $neto));
        CajaMovimiento::firstOrCreate(['devolucion_id' => $devolucion->id], ['caja_turno_id' => $turno->id, 'usuario_id' => $actor->id,
            'venta_id' => $venta->id, 'tipo' => 'DEVOLUCION', 'importe_centavos' => -$importe, 'motivo' => 'Devolución '.$devolucion->id]);
    }
}
