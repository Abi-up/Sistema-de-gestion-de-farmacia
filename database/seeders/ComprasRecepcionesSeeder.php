<?php

namespace Database\Seeders;

use App\Models\Compra;
use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\Proveedor;
use App\Models\Recepcion;
use App\Models\User;
use App\Services\CompraService;
use App\Services\RecepcionService;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class ComprasRecepcionesSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Pobla órdenes de compra y recepciones reales mediante CompraService y RecepcionService.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Las compras y recepciones de demostración solo pueden generarse en local o testing.');
        }

        $baseHoy = Carbon::today();
        $compraService = app(CompraService::class);
        $recepcionService = app(RecepcionService::class);

        try {
            DB::transaction(function () use ($baseHoy, $compraService, $recepcionService): void {
                $this->call([
                    UsuariosAdicionalesSeeder::class,
                    ProveedoresSeeder::class,
                    MedicamentosSeeder::class,
                ]);

                $proveedores = Proveedor::pluck('id', 'rfc');
                $usuarios = User::pluck('id', 'usuario');
                $medicamentos = Medicamento::pluck('id', 'codigo_barras');

                $this->seedOrden1($baseHoy, $compraService, $recepcionService, $proveedores, $usuarios, $medicamentos);
                $this->seedOrden2($baseHoy, $compraService, $recepcionService, $proveedores, $usuarios, $medicamentos);
                $this->seedOrden3($baseHoy, $compraService, $recepcionService, $proveedores, $usuarios, $medicamentos);
                $this->seedOrden4($baseHoy, $compraService, $recepcionService, $proveedores, $usuarios, $medicamentos);
                $this->seedOrden5($baseHoy, $compraService, $recepcionService, $proveedores, $usuarios, $medicamentos);
                $this->seedOrden6($baseHoy, $compraService, $recepcionService, $proveedores, $usuarios, $medicamentos);
                $this->seedOrden7($baseHoy, $compraService, $proveedores, $usuarios, $medicamentos);
                $this->seedOrden8($baseHoy, $compraService, $proveedores, $usuarios, $medicamentos);
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    protected function seedOrden1(
        Carbon $baseHoy,
        CompraService $compraService,
        RecepcionService $recepcionService,
        \Illuminate\Support\Collection $proveedores,
        \Illuminate\Support\Collection $usuarios,
        \Illuminate\Support\Collection $medicamentos,
    ): void {
        if (Lote::where('numero_lote', 'LOT-PAR-26CAD')->exists()) {
            return;
        }

        $fechaOrden = $baseHoy->copy()->subDays(60);
        Carbon::setTestNow($fechaOrden->copy()->setTime(10, 15));

        $compra = $compraService->crearOrdenCompra(
            $proveedores->get('DFC040518K92'),
            $usuarios->get('almacen_sofia'),
            [
                ['medicamento_id' => $medicamentos->get('7501001000011'), 'cantidad_solicitada' => 20, 'precio_unitario' => 18.00],
                ['medicamento_id' => $medicamentos->get('7501001000028'), 'cantidad_solicitada' => 15, 'precio_unitario' => 29.00],
                ['medicamento_id' => $medicamentos->get('7501001000042'), 'cantidad_solicitada' => 12, 'precio_unitario' => 52.00],
                ['medicamento_id' => $medicamentos->get('7501001000110'), 'cantidad_solicitada' => 60, 'precio_unitario' => 34.00],
                ['medicamento_id' => $medicamentos->get('7501001000158'), 'cantidad_solicitada' => 45, 'precio_unitario' => 21.00],
            ],
            $fechaOrden->toDateString(),
        );

        Carbon::setTestNow($fechaOrden->copy()->addDays(2)->setTime(11, 30));
        $detalles = $compra->detalles->keyBy('medicamento_id');

        $recepcionService->registrarRecepcion(
            $compra,
            $usuarios->get('almacen_sofia'),
            [
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000011'))->id,
                    'cantidad_recibida' => 20,
                    'numero_lote' => 'LOT-PAR-26CAD',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(12)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->subDays(25)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000028'))->id,
                    'cantidad_recibida' => 15,
                    'numero_lote' => 'LOT-IBU-26CAD',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(11)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->subDays(22)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000042'))->id,
                    'cantidad_recibida' => 12,
                    'numero_lote' => 'LOT-AMO-26CAD',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(14)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->subDays(24)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000110'))->id,
                    'cantidad_recibida' => 60,
                    'numero_lote' => 'LOT-OME-26PC1',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(10)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(14)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000158'))->id,
                    'cantidad_recibida' => 45,
                    'numero_lote' => 'LOT-LOR-26PC1',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(9)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(22)->toDateString(),
                ],
            ],
            'Recepción completa de orden histórica OC-01.',
            'RECIBIDO',
        );
    }

    protected function seedOrden2(
        Carbon $baseHoy,
        CompraService $compraService,
        RecepcionService $recepcionService,
        \Illuminate\Support\Collection $proveedores,
        \Illuminate\Support\Collection $usuarios,
        \Illuminate\Support\Collection $medicamentos,
    ): void {
        if (Lote::where('numero_lote', 'LOT-PAR-26B')->exists()) {
            return;
        }

        $fechaOrden = $baseHoy->copy()->subDays(45);
        Carbon::setTestNow($fechaOrden->copy()->setTime(9, 40));

        $compra = $compraService->crearOrdenCompra(
            $proveedores->get('CMB110924M41'),
            $usuarios->get('demo_inventario'),
            [
                ['medicamento_id' => $medicamentos->get('7501001000011'), 'cantidad_solicitada' => 120, 'precio_unitario' => 18.50],
                ['medicamento_id' => $medicamentos->get('7501001000028'), 'cantidad_solicitada' => 100, 'precio_unitario' => 30.00],
                ['medicamento_id' => $medicamentos->get('7501001000035'), 'cantidad_solicitada' => 60, 'precio_unitario' => 41.00],
                ['medicamento_id' => $medicamentos->get('7501001000165'), 'cantidad_solicitada' => 40, 'precio_unitario' => 38.00],
                ['medicamento_id' => $medicamentos->get('7501001000127'), 'cantidad_solicitada' => 12, 'precio_unitario' => 44.00],
            ],
            $fechaOrden->toDateString(),
        );

        Carbon::setTestNow($fechaOrden->copy()->addDays(1)->setTime(16, 10));
        $detalles = $compra->detalles->keyBy('medicamento_id');

        $recepcionService->registrarRecepcion(
            $compra,
            $usuarios->get('demo_inventario'),
            [
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000011'))->id,
                    'cantidad_recibida' => 120,
                    'numero_lote' => 'LOT-PAR-26B',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(8)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(20)->toDateString(),
                    'observaciones' => 'Lote de rotación prioritaria por caducidad cercana.',
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000028'))->id,
                    'cantidad_recibida' => 100,
                    'numero_lote' => 'LOT-IBU-26B',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(4)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(240)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000035'))->id,
                    'cantidad_recibida' => 60,
                    'numero_lote' => 'LOT-NAP-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(3)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(300)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000165'))->id,
                    'cantidad_recibida' => 40,
                    'numero_lote' => 'LOT-AMB-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(7)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(25)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000127'))->id,
                    'cantidad_recibida' => 12,
                    'numero_lote' => 'LOT-BIS-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(5)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(180)->toDateString(),
                ],
            ],
            'Recepción OC-02 con observación en empaque secundario externo sin daño al producto.',
            'CON_OBSERVACIONES',
        );
    }

    protected function seedOrden3(
        Carbon $baseHoy,
        CompraService $compraService,
        RecepcionService $recepcionService,
        \Illuminate\Support\Collection $proveedores,
        \Illuminate\Support\Collection $usuarios,
        \Illuminate\Support\Collection $medicamentos,
    ): void {
        if (Lote::where('numero_lote', 'LOT-PAR-26C')->exists()) {
            return;
        }

        $fechaOrden = $baseHoy->copy()->subDays(30);
        Carbon::setTestNow($fechaOrden->copy()->setTime(11, 20));

        $compra = $compraService->crearOrdenCompra(
            $proveedores->get('MFN951103P18'),
            $usuarios->get('almacen_sofia'),
            [
                ['medicamento_id' => $medicamentos->get('7501001000011'), 'cantidad_solicitada' => 150, 'precio_unitario' => 18.20],
                ['medicamento_id' => $medicamentos->get('7501001000042'), 'cantidad_solicitada' => 80, 'precio_unitario' => 54.00],
                ['medicamento_id' => $medicamentos->get('7501001000059'), 'cantidad_solicitada' => 50, 'precio_unitario' => 92.00],
                ['medicamento_id' => $medicamentos->get('7501001000066'), 'cantidad_solicitada' => 60, 'precio_unitario' => 68.00],
                ['medicamento_id' => $medicamentos->get('7501001000073'), 'cantidad_solicitada' => 35, 'precio_unitario' => 76.00],
                ['medicamento_id' => $medicamentos->get('7501001000080'), 'cantidad_solicitada' => 90, 'precio_unitario' => 61.00],
                ['medicamento_id' => $medicamentos->get('7501001000097'), 'cantidad_solicitada' => 70, 'precio_unitario' => 84.00],
                ['medicamento_id' => $medicamentos->get('7501001000202'), 'cantidad_solicitada' => 100, 'precio_unitario' => 42.00],
            ],
            $fechaOrden->toDateString(),
        );

        Carbon::setTestNow($fechaOrden->copy()->addDays(2)->setTime(14, 0));
        $detalles = $compra->detalles->keyBy('medicamento_id');

        $recepcionService->registrarRecepcion(
            $compra,
            $usuarios->get('almacen_sofia'),
            [
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000011'))->id,
                    'cantidad_recibida' => 150,
                    'numero_lote' => 'LOT-PAR-26C',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(420)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000042'))->id,
                    'cantidad_recibida' => 80,
                    'numero_lote' => 'LOT-AMO-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(320)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000059'))->id,
                    'cantidad_recibida' => 50,
                    'numero_lote' => 'LOT-AZI-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(280)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000066'))->id,
                    'cantidad_recibida' => 60,
                    'numero_lote' => 'LOT-CIP-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(350)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000073'))->id,
                    'cantidad_recibida' => 35,
                    'numero_lote' => 'LOT-CEF-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(210)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000080'))->id,
                    'cantidad_recibida' => 90,
                    'numero_lote' => 'LOT-LOS-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(390)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000097'))->id,
                    'cantidad_recibida' => 70,
                    'numero_lote' => 'LOT-ATO-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(365)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000202'))->id,
                    'cantidad_recibida' => 100,
                    'numero_lote' => 'LOT-MET-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(400)->toDateString(),
                ],
            ],
            'Recepción completa de medicamentos controlados y alta rotación OC-03.',
            'RECIBIDO',
        );
    }

    protected function seedOrden4(
        Carbon $baseHoy,
        CompraService $compraService,
        RecepcionService $recepcionService,
        \Illuminate\Support\Collection $proveedores,
        \Illuminate\Support\Collection $usuarios,
        \Illuminate\Support\Collection $medicamentos,
    ): void {
        if (Lote::where('numero_lote', 'LOT-AAS-26A')->exists()) {
            return;
        }

        $fechaOrden = $baseHoy->copy()->subDays(22);
        Carbon::setTestNow($fechaOrden->copy()->setTime(10, 5));

        $compra = $compraService->crearOrdenCompra(
            $proveedores->get('ICH080715R73'),
            $usuarios->get('demo_inventario'),
            [
                ['medicamento_id' => $medicamentos->get('7501001000103'), 'cantidad_solicitada' => 80, 'precio_unitario' => 24.00],
                ['medicamento_id' => $medicamentos->get('7501001000134'), 'cantidad_solicitada' => 40, 'precio_unitario' => 51.00],
                ['medicamento_id' => $medicamentos->get('7501001000141'), 'cantidad_solicitada' => 50, 'precio_unitario' => 56.00],
                ['medicamento_id' => $medicamentos->get('7501001000172'), 'cantidad_solicitada' => 60, 'precio_unitario' => 64.00],
                ['medicamento_id' => $medicamentos->get('7501001000189'), 'cantidad_solicitada' => 70, 'precio_unitario' => 43.00],
                ['medicamento_id' => $medicamentos->get('7501001000196'), 'cantidad_solicitada' => 50, 'precio_unitario' => 34.00],
            ],
            $fechaOrden->toDateString(),
        );

        $detalles = $compra->detalles->keyBy('medicamento_id');

        Carbon::setTestNow($fechaOrden->copy()->addDays(2)->setTime(9, 50));
        $recepcionService->registrarRecepcion(
            $compra,
            $usuarios->get('demo_inventario'),
            [
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000103'))->id,
                    'cantidad_recibida' => 50,
                    'numero_lote' => 'LOT-AAS-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(300)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000134'))->id,
                    'cantidad_recibida' => 25,
                    'numero_lote' => 'LOT-HID-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(270)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000141'))->id,
                    'cantidad_recibida' => 50,
                    'numero_lote' => 'LOT-DIC-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(310)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000189'))->id,
                    'cantidad_recibida' => 70,
                    'numero_lote' => 'LOT-ELE-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonths(2)->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(380)->toDateString(),
                ],
            ],
            'Primera entrega parcial OC-04.',
            'RECIBIDO',
        );

        Carbon::setTestNow($fechaOrden->copy()->addDays(5)->setTime(15, 25));
        $recepcionService->registrarRecepcion(
            $compra,
            $usuarios->get('almacen_sofia'),
            [
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000103'))->id,
                    'cantidad_recibida' => 30,
                    'numero_lote' => 'LOT-AAS-26B',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonth()->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(450)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000134'))->id,
                    'cantidad_recibida' => 15,
                    'numero_lote' => 'LOT-HID-26B',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonth()->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(360)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000172'))->id,
                    'cantidad_recibida' => 60,
                    'numero_lote' => 'LOT-COB-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonth()->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(340)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000196'))->id,
                    'cantidad_recibida' => 50,
                    'numero_lote' => 'LOT-PPE-26A',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonth()->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(290)->toDateString(),
                ],
            ],
            'Segunda entrega y cierre completo de OC-04.',
            'RECIBIDO',
        );
    }

    protected function seedOrden5(
        Carbon $baseHoy,
        CompraService $compraService,
        RecepcionService $recepcionService,
        \Illuminate\Support\Collection $proveedores,
        \Illuminate\Support\Collection $usuarios,
        \Illuminate\Support\Collection $medicamentos,
    ): void {
        if (Lote::where('numero_lote', 'LOT-OME-26B')->exists()) {
            return;
        }

        $fechaOrden = $baseHoy->copy()->subDays(10);
        Carbon::setTestNow($fechaOrden->copy()->setTime(12, 0));

        $compra = $compraService->crearOrdenCompra(
            $proveedores->get('LBI160229T55'),
            $usuarios->get('demo_admin'),
            [
                ['medicamento_id' => $medicamentos->get('7501001000110'), 'cantidad_solicitada' => 100, 'precio_unitario' => 35.00],
                ['medicamento_id' => $medicamentos->get('7501001000158'), 'cantidad_solicitada' => 80, 'precio_unitario' => 21.50],
                ['medicamento_id' => $medicamentos->get('7501001000080'), 'cantidad_solicitada' => 60, 'precio_unitario' => 60.00],
            ],
            $fechaOrden->toDateString(),
        );

        Carbon::setTestNow($fechaOrden->copy()->addDays(2)->setTime(17, 10));
        $detalles = $compra->detalles->keyBy('medicamento_id');

        $recepcionService->registrarRecepcion(
            $compra,
            $usuarios->get('demo_inventario'),
            [
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000110'))->id,
                    'cantidad_recibida' => 40,
                    'numero_lote' => 'LOT-OME-26B',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonth()->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(365)->toDateString(),
                ],
                [
                    'detalle_compra_id' => $detalles->get($medicamentos->get('7501001000080'))->id,
                    'cantidad_recibida' => 25,
                    'numero_lote' => 'LOT-LOS-26B',
                    'fecha_fabricacion' => $baseHoy->copy()->subMonth()->toDateString(),
                    'fecha_caducidad' => $baseHoy->copy()->addDays(430)->toDateString(),
                ],
            ],
            'Entrega parcial OC-05; el resto queda programado con proveedor.',
            'RECIBIDO',
        );
    }

    protected function seedOrden6(
        Carbon $baseHoy,
        CompraService $compraService,
        RecepcionService $recepcionService,
        \Illuminate\Support\Collection $proveedores,
        \Illuminate\Support\Collection $usuarios,
        \Illuminate\Support\Collection $medicamentos,
    ): void {
        $obsRechazo = 'Entrega rechazada en andén (OC-06): empaques con humedad visible.';
        if (Recepcion::where('observaciones', $obsRechazo)->exists()) {
            return;
        }

        $fechaOrden = $baseHoy->copy()->subDays(8);
        Carbon::setTestNow($fechaOrden->copy()->setTime(8, 30));

        $compra = $compraService->crearOrdenCompra(
            $proveedores->get('DFC040518K92'),
            $usuarios->get('almacen_sofia'),
            [
                ['medicamento_id' => $medicamentos->get('7501001000042'), 'cantidad_solicitada' => 40, 'precio_unitario' => 53.00],
            ],
            $fechaOrden->toDateString(),
        );

        Carbon::setTestNow($fechaOrden->copy()->addDay()->setTime(13, 15));
        $recepcionService->registrarRecepcion(
            $compra,
            $usuarios->get('almacen_sofia'),
            [
                [
                    'detalle_compra_id' => $compra->detalles->first()->id,
                    'cantidad_recibida' => 40,
                    'observaciones' => 'Cajas húmedas en tarima de transporte.',
                ],
            ],
            $obsRechazo,
            'RECHAZADO',
        );
    }

    protected function seedOrden7(
        Carbon $baseHoy,
        CompraService $compraService,
        \Illuminate\Support\Collection $proveedores,
        \Illuminate\Support\Collection $usuarios,
        \Illuminate\Support\Collection $medicamentos,
    ): void {
        $proveedorId = $proveedores->get('CMB110924M41');
        $usuarioId = $usuarios->get('demo_inventario');
        $ibuId = $medicamentos->get('7501001000028');
        $totalEsperado = 3457.50; // (60 * 29.50) + (45 * 37.50)

        $existe = Compra::query()
            ->where('proveedor_id', $proveedorId)
            ->where('usuario_id', $usuarioId)
            ->where('estado', 'PENDIENTE')
            ->where('total', $totalEsperado)
            ->whereHas('detalles', fn ($q) => $q->where('medicamento_id', $ibuId)->where('cantidad_solicitada', 60))
            ->exists();

        if ($existe) {
            return;
        }

        $fechaOrden = $baseHoy->copy()->subDays(3);
        Carbon::setTestNow($fechaOrden->copy()->setTime(15, 0));

        $compraService->crearOrdenCompra(
            $proveedorId,
            $usuarioId,
            [
                ['medicamento_id' => $ibuId, 'cantidad_solicitada' => 60, 'precio_unitario' => 29.50],
                ['medicamento_id' => $medicamentos->get('7501001000165'), 'cantidad_solicitada' => 45, 'precio_unitario' => 37.50],
            ],
            $fechaOrden->toDateString(),
        );
    }

    protected function seedOrden8(
        Carbon $baseHoy,
        CompraService $compraService,
        \Illuminate\Support\Collection $proveedores,
        \Illuminate\Support\Collection $usuarios,
        \Illuminate\Support\Collection $medicamentos,
    ): void {
        $proveedorId = $proveedores->get('MFN951103P18');
        $usuarioId = $usuarios->get('demo_admin');
        $aziId = $medicamentos->get('7501001000059');
        $totalEsperado = 2850.00; // 30 * 95.00

        $existe = Compra::query()
            ->where('proveedor_id', $proveedorId)
            ->where('usuario_id', $usuarioId)
            ->where('estado', 'CANCELADA')
            ->where('total', $totalEsperado)
            ->whereHas('detalles', fn ($q) => $q->where('medicamento_id', $aziId)->where('cantidad_solicitada', 30))
            ->exists();

        if ($existe) {
            return;
        }

        $fechaOrden = $baseHoy->copy()->subDays(14);
        Carbon::setTestNow($fechaOrden->copy()->setTime(11, 0));

        $compra = $compraService->crearOrdenCompra(
            $proveedorId,
            $usuarioId,
            [
                ['medicamento_id' => $aziId, 'cantidad_solicitada' => 30, 'precio_unitario' => 95.00],
            ],
            $fechaOrden->toDateString(),
        );

        Carbon::setTestNow($fechaOrden->copy()->addHours(4));
        $compraService->cancelarCompra($compra, $usuarioId, 'Actualización de lista de precios del proveedor.');
    }
}
