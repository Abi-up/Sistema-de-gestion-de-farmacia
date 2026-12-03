<?php

namespace Database\Seeders;

use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Models\User;
use App\Services\CaducidadService;
use App\Services\InventarioService;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class InventarioLotesSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Complementa lotes en cuarentena, ajustes físicos de inventario y sincronización de caducidades.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('El inventario de demostración solo puede generarse en local o testing.');
        }

        $baseHoy = Carbon::today();
        $inventarioService = app(InventarioService::class);
        $caducidadService = app(CaducidadService::class);

        try {
            DB::transaction(function () use ($baseHoy, $inventarioService, $caducidadService): void {
                $this->call([
                    ComprasRecepcionesSeeder::class,
                ]);

                $almacenista = User::where('usuario', 'demo_inventario')->firstOrFail();
                $sofia = User::where('usuario', 'almacen_sofia')->firstOrFail();

                $this->seedLoteCuarentena($baseHoy, $inventarioService, $almacenista, '7501001000165', 'LOT-AMB-26CUA', 15, -2, 'Resguardo preventivo por revisión de etiqueta de proveedor.');
                $this->seedLoteCuarentena($baseHoy, $inventarioService, $sofia, '7501001000066', 'LOT-CIP-26CUA', 10, 0, 'Cuarentena preventiva por control interno de calidad.');

                $this->seedAjusteUnico(
                    'LOT-PAR-26C',
                    $almacenista,
                    'AJUSTE',
                    3,
                    'Ajuste positivo por conteo físico cíclico en anaquel A-02.',
                    $baseHoy->copy()->subDays(12)->setTime(18, 15),
                );

                $this->seedAjusteUnico(
                    'LOT-NAP-26A',
                    $sofia,
                    'AJUSTE',
                    -2,
                    'Ajuste negativo por deterioro de caja durante reacomodo en vitrina.',
                    $baseHoy->copy()->subDays(9)->setTime(19, 0),
                );

                Carbon::setTestNow($baseHoy->copy()->setTime(8, 0));
                $caducidadService->sincronizarEstadosCaducidad();
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    protected function seedLoteCuarentena(
        Carbon $baseHoy,
        InventarioService $inventarioService,
        User $responsable,
        string $codigoBarras,
        string $numeroLote,
        int $cantidadInicial,
        int $ajusteCalidad,
        string $motivoCuarentena,
    ): void {
        if (Lote::where('numero_lote', $numeroLote)->exists()) {
            return;
        }

        $medicamento = Medicamento::where('codigo_barras', $codigoBarras)->firstOrFail();

        Carbon::setTestNow($baseHoy->copy()->subDays(25)->setTime(10, 0));
        $lote = Lote::create([
            'medicamento_id' => $medicamento->id,
            'detalle_recepcion_id' => null,
            'numero_lote' => $numeroLote,
            'fecha_fabricacion' => $baseHoy->copy()->subMonths(4)->toDateString(),
            'fecha_caducidad' => $baseHoy->copy()->addDays(200)->toDateString(),
            'cantidad_inicial' => $cantidadInicial,
            'cantidad_disponible' => 0,
            'estado' => 'DISPONIBLE',
        ]);

        $inventarioService->registrarMovimiento(
            $lote,
            $responsable,
            'ENTRADA',
            $cantidadInicial,
            "Ingreso inicial previo a inspección - {$numeroLote}",
        );

        if ($ajusteCalidad !== 0) {
            Carbon::setTestNow($baseHoy->copy()->subDays(24)->setTime(11, 30));
            $inventarioService->registrarMovimiento(
                $lote->fresh(),
                $responsable,
                'AJUSTE',
                $ajusteCalidad,
                "Muestra retenida para verificación física ({$numeroLote})",
            );
        }

        $lote->refresh();
        $lote->estado = 'CUARENTENA';
        $lote->save();
    }

    protected function seedAjusteUnico(
        string $numeroLote,
        User $responsable,
        string $tipoMovimiento,
        int $cantidad,
        string $motivo,
        Carbon $fechaHora,
    ): void {
        $lote = Lote::where('numero_lote', $numeroLote)->first();
        if (! $lote instanceof Lote) {
            return;
        }

        $yaExiste = MovimientoInventario::query()
            ->where('lote_id', $lote->id)
            ->where('tipo_movimiento', $tipoMovimiento)
            ->where('motivo', $motivo)
            ->exists();

        if ($yaExiste) {
            return;
        }

        Carbon::setTestNow($fechaHora);
        app(InventarioService::class)->registrarMovimiento(
            $lote,
            $responsable,
            $tipoMovimiento,
            $cantidad,
            $motivo,
        );
    }
}
