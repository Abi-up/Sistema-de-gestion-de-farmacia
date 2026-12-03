<?php

namespace Database\Seeders;

use App\Models\Devolucion;
use App\Models\Medicamento;
use App\Models\User;
use App\Models\Venta;
use App\Services\DevolucionService;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class DevolucionesSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Pobla devoluciones vinculadas a ventas reales mediante DevolucionService.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Las devoluciones de demostración solo pueden generarse en local o testing.');
        }

        $baseHoy = Carbon::today();
        $baseAhora = Carbon::now();
        $devolucionService = app(DevolucionService::class);

        try {
            DB::transaction(function () use ($baseHoy, $baseAhora, $devolucionService): void {
                $this->call([
                    VentasSeeder::class,
                ]);

                $admin = User::where('usuario', 'demo_admin')->firstOrFail();
                $cajero = User::where('usuario', 'demo_cajero')->firstOrFail();
                $laura = User::where('usuario', 'cajero_laura')->firstOrFail();

                $this->seedDevolucionParcialReingreso($baseHoy, $devolucionService, $admin);
                $this->seedDevolucionTotalMerma($baseAhora, $devolucionService, $admin);
                $this->seedDevolucionMixtaAprobada($baseHoy, $devolucionService, $admin);
                $this->seedDevolucionSolicitada($baseAhora, $devolucionService, $cajero);
                $this->seedDevolucionRechazada($baseHoy, $devolucionService, $laura);
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    protected function seedDevolucionParcialReingreso(
        Carbon $baseHoy,
        DevolucionService $devolucionService,
        User $autorizador,
    ): void {
        $venta = Venta::with('detalles.ventasLotes')->where('folio', 'V-SEED-2026-0006')->firstOrFail();
        $motivo = 'Cliente devolvió cajas cerradas por cambio de prescripción médica.';

        if (Devolucion::where('venta_id', $venta->id)->where('motivo', $motivo)->exists()) {
            return;
        }

        $naproxenoId = Medicamento::where('codigo_barras', '7501001000035')->value('id');
        $detalle = $venta->detalles->firstWhere('medicamento_id', $naproxenoId);
        $ventaLote = $detalle?->ventasLotes->first();

        if (! $ventaLote) {
            return;
        }

        Carbon::setTestNow($baseHoy->copy()->subDays(9)->setTime(11, 20));
        $devolucionService->procesarDevolucion(
            $venta,
            $autorizador,
            $motivo,
            [
                [
                    'venta_lote_id' => $ventaLote->id,
                    'cantidad' => 2,
                    'motivo' => 'Caja sellada e íntegra apta para reingreso.',
                    'destino_producto' => 'REINGRESADO_INVENTARIO',
                ],
            ],
            'Devolución parcial verificada en mostrador con reingreso a lote vigente.',
            'PROCESADA',
        );
    }

    protected function seedDevolucionTotalMerma(
        Carbon $baseAhora,
        DevolucionService $devolucionService,
        User $autorizador,
    ): void {
        $venta = Venta::with('detalles.ventasLotes')->where('folio', 'V-SEED-2026-0013')->firstOrFail();
        $motivo = 'Tubo abollado con sello de seguridad perforado al momento de entrega.';

        if (Devolucion::where('venta_id', $venta->id)->where('motivo', $motivo)->exists()) {
            return;
        }

        $ventaLote = $venta->detalles->first()?->ventasLotes->first();
        if (! $ventaLote) {
            return;
        }

        Carbon::setTestNow($baseAhora->copy()->subMinutes(20));
        $devolucionService->procesarDevolucion(
            $venta,
            $autorizador,
            $motivo,
            [
                [
                    'venta_lote_id' => $ventaLote->id,
                    'cantidad' => $ventaLote->cantidad,
                    'motivo' => 'Sello violado; se canaliza a destrucción controlada.',
                    'destino_producto' => 'MERMA_DESTRUIDO',
                ],
            ],
            'Devolución total procesada como merma no reutilizable.',
            'PROCESADA',
        );
    }

    protected function seedDevolucionMixtaAprobada(
        Carbon $baseHoy,
        DevolucionService $devolucionService,
        User $autorizador,
    ): void {
        $venta = Venta::with('detalles.ventasLotes')->where('folio', 'V-SEED-2026-0001')->firstOrFail();
        $motivo = 'Devolución parcial mixta por error en cantidad solicitada por familiar.';

        if (Devolucion::where('venta_id', $venta->id)->where('motivo', $motivo)->exists()) {
            return;
        }

        $ibuId = Medicamento::where('codigo_barras', '7501001000028')->value('id');
        $omeId = Medicamento::where('codigo_barras', '7501001000110')->value('id');

        $vlIbu = $venta->detalles->firstWhere('medicamento_id', $ibuId)?->ventasLotes->first();
        $vlOme = $venta->detalles->firstWhere('medicamento_id', $omeId)?->ventasLotes->first();

        if (! $vlIbu || ! $vlOme) {
            return;
        }

        Carbon::setTestNow($baseHoy->copy()->subDays(18)->setTime(13, 45));
        $devolucionService->procesarDevolucion(
            $venta,
            $autorizador,
            $motivo,
            [
                [
                    'venta_lote_id' => $vlIbu->id,
                    'cantidad' => 2,
                    'motivo' => 'Cajas cerradas sin alteraciones.',
                    'destino_producto' => 'REINGRESADO_INVENTARIO',
                ],
                [
                    'venta_lote_id' => $vlOme->id,
                    'cantidad' => 1,
                    'motivo' => 'Frasco abierto por el cliente.',
                    'destino_producto' => 'MERMA_DESTRUIDO',
                ],
            ],
            'Autorizada por administrador en turno vespertino.',
            'APROBADA',
        );
    }

    protected function seedDevolucionSolicitada(
        Carbon $baseAhora,
        DevolucionService $devolucionService,
        User $cajero,
    ): void {
        $venta = Venta::with('detalles.ventasLotes')->where('folio', 'V-SEED-2026-0011')->firstOrFail();
        $motivo = 'Solicitud de devolución por cambio de esquema médico pendiente de revisión.';

        if (Devolucion::where('venta_id', $venta->id)->where('motivo', $motivo)->exists()) {
            return;
        }

        $cipId = Medicamento::where('codigo_barras', '7501001000066')->value('id');
        $vlCip = $venta->detalles->firstWhere('medicamento_id', $cipId)?->ventasLotes->first();

        if (! $vlCip) {
            return;
        }

        Carbon::setTestNow($baseAhora->copy()->subMinutes(40));
        $devolucionService->procesarDevolucion(
            $venta,
            $cajero,
            $motivo,
            [
                [
                    'venta_lote_id' => $vlCip->id,
                    'cantidad' => 1,
                    'motivo' => 'En espera de autorización de encargado.',
                    'destino_producto' => 'REINGRESADO_INVENTARIO',
                ],
            ],
            'Requiere validación física del blíster antes de aprobar.',
            'SOLICITADA',
        );
    }

    protected function seedDevolucionRechazada(
        Carbon $baseHoy,
        DevolucionService $devolucionService,
        User $cajero,
    ): void {
        $venta = Venta::with('detalles.ventasLotes')->where('folio', 'V-SEED-2026-0004')->firstOrFail();
        $motivo = 'Intento de devolución fuera de política sin empaque original.';

        if (Devolucion::where('venta_id', $venta->id)->where('motivo', $motivo)->exists()) {
            return;
        }

        $lorId = Medicamento::where('codigo_barras', '7501001000158')->value('id');
        $vlLor = $venta->detalles->firstWhere('medicamento_id', $lorId)?->ventasLotes->first();

        if (! $vlLor) {
            return;
        }

        Carbon::setTestNow($baseHoy->copy()->subDays(12)->setTime(19, 10));
        $devolucionService->procesarDevolucion(
            $venta,
            $cajero,
            $motivo,
            [
                [
                    'venta_lote_id' => $vlLor->id,
                    'cantidad' => 2,
                    'motivo' => 'Producto sin caja ni comprobante íntegro.',
                    'destino_producto' => 'MERMA_DESTRUIDO',
                ],
            ],
            'Rechazada conforme a lineamientos sanitarios.',
            'RECHAZADA',
        );
    }
}
