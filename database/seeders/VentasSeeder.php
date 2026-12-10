<?php

namespace Database\Seeders;

use App\Models\CajaTurno;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Models\Receta;
use App\Models\User;
use App\Models\Venta;
use App\Services\VentaService;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class VentasSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Pobla ventas FEFO en diferentes fechas y cajeros utilizando VentaService.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Las ventas de demostración solo pueden generarse en local o testing.');
        }

        $baseHoy = Carbon::today();
        $baseAhora = Carbon::now();
        $ventaService = app(VentaService::class);

        try {
            DB::transaction(function () use ($baseHoy, $baseAhora, $ventaService): void {
                $this->call([
                    InventarioLotesSeeder::class,
                    RecetasSeeder::class,
                ]);

                foreach (User::whereHas('roles', fn ($q) => $q->where('nombre', 'Cajero'))->get() as $cashier) {
                    CajaTurno::firstOrCreate(['usuario_id' => $cashier->id, 'cierre' => null], ['apertura' => $baseHoy->copy()->subDays(30), 'fondo_centavos' => 100000]);
                }
                $usuarios = User::pluck('id', 'usuario');
                $medicamentos = Medicamento::all()->keyBy('codigo_barras');
                $recetas = Receta::pluck('id', 'folio');

                foreach ($this->salesDefinitions($baseHoy, $baseAhora) as $saleDef) {
                    if (Venta::where('folio', $saleDef['folio'])->exists()) {
                        continue;
                    }

                    Carbon::setTestNow($saleDef['fecha_hora']);

                    $items = array_map(
                        static function (array $item) use ($medicamentos): array {
                            /** @var Medicamento $med */
                            $med = $medicamentos->get($item['codigo_barras']);

                            return [
                                'medicamento_id' => $med->id,
                                'cantidad' => $item['cantidad'],
                                'precio_unitario' => (float) $med->precio_venta,
                                'descuento' => $item['descuento'] ?? 0.0,
                            ];
                        },
                        $saleDef['items'],
                    );

                    $recetaIds = array_map(
                        static fn (string $folio): int => (int) $recetas->get($folio),
                        $saleDef['recetas'],
                    );

                    $venta = $ventaService->procesarVenta(
                        $usuarios->get($saleDef['cajero']),
                        $items,
                        $recetaIds,
                        $saleDef['descuento_global'],
                        $saleDef['tasa_impuesto'],
                    );

                    $folioOriginal = $venta->folio;
                    $venta->folio = $saleDef['folio'];
                    $venta->save();

                    $detalleIds = $venta->detalles->pluck('id');
                    MovimientoInventario::whereIn('detalle_venta_id', $detalleIds)
                        ->get()
                        ->each(static function (MovimientoInventario $movimiento) use ($folioOriginal, $saleDef): void {
                            $movimiento->motivo = str_replace($folioOriginal, $saleDef['folio'], (string) $movimiento->motivo);
                            $movimiento->save();
                        });

                    if ($saleDef['cancelar'] !== null) {
                        Carbon::setTestNow($saleDef['fecha_hora']->copy()->addMinutes(25));
                        $ventaService->cancelarVenta(
                            $venta,
                            $usuarios->get($saleDef['cancelar']['usuario']),
                            $saleDef['cancelar']['motivo'],
                        );
                    }
                }
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * @return array<int, array{
     *     folio: string,
     *     fecha_hora: Carbon,
     *     cajero: string,
     *     recetas: array<int, string>,
     *     descuento_global: float,
     *     tasa_impuesto: float,
     *     cancelar: ?array{usuario: string, motivo: string},
     *     items: array<int, array{codigo_barras: string, cantidad: int, descuento?: float}>
     * }>
     */
    protected function salesDefinitions(Carbon $baseHoy, Carbon $baseAhora): array
    {
        return [
            [
                'folio' => 'V-SEED-2026-0001',
                'fecha_hora' => $baseHoy->copy()->subDays(19)->setTime(10, 15),
                'cajero' => 'demo_cajero',
                'recetas' => [],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000011', 'cantidad' => 45],
                    ['codigo_barras' => '7501001000028', 'cantidad' => 10, 'descuento' => 15.0],
                    ['codigo_barras' => '7501001000110', 'cantidad' => 8],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0002',
                'fecha_hora' => $baseHoy->copy()->subDays(17)->setTime(12, 40),
                'cajero' => 'cajero_laura',
                'recetas' => [],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000127', 'cantidad' => 12],
                    ['codigo_barras' => '7501001000189', 'cantidad' => 6],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0003',
                'fecha_hora' => $baseHoy->copy()->subDays(16)->setTime(14, 10),
                'cajero' => 'cajero_carlos',
                'recetas' => ['REC-2026-0001'],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000042', 'cantidad' => 3],
                    ['codigo_barras' => '7501001000011', 'cantidad' => 2],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0004',
                'fecha_hora' => $baseHoy->copy()->subDays(14)->setTime(16, 20),
                'cajero' => 'demo_cajero',
                'recetas' => [],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.16,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000011', 'cantidad' => 50],
                    ['codigo_barras' => '7501001000158', 'cantidad' => 12],
                    ['codigo_barras' => '7501001000172', 'cantidad' => 5, 'descuento' => 25.0],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0005',
                'fecha_hora' => $baseHoy->copy()->subDays(12)->setTime(11, 5),
                'cajero' => 'cajero_laura',
                'recetas' => ['REC-2026-0002'],
                'descuento_global' => 20.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000080', 'cantidad' => 2],
                    ['codigo_barras' => '7501001000097', 'cantidad' => 2],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0006',
                'fecha_hora' => $baseHoy->copy()->subDays(10)->setTime(17, 30),
                'cajero' => 'cajero_carlos',
                'recetas' => [],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000035', 'cantidad' => 8],
                    ['codigo_barras' => '7501001000141', 'cantidad' => 4],
                    ['codigo_barras' => '7501001000134', 'cantidad' => 3],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0007',
                'fecha_hora' => $baseHoy->copy()->subDays(8)->setTime(15, 45),
                'cajero' => 'demo_cajero',
                'recetas' => ['REC-2026-0003'],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000059', 'cantidad' => 2],
                    ['codigo_barras' => '7501001000165', 'cantidad' => 1],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0008',
                'fecha_hora' => $baseHoy->copy()->subDays(6)->setTime(13, 15),
                'cajero' => 'cajero_laura',
                'recetas' => [],
                'descuento_global' => 10.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000011', 'cantidad' => 35],
                    ['codigo_barras' => '7501001000103', 'cantidad' => 10],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0009',
                'fecha_hora' => $baseHoy->copy()->subDays(4)->setTime(18, 0),
                'cajero' => 'cajero_carlos',
                'recetas' => ['REC-2026-0004'],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000202', 'cantidad' => 4],
                    ['codigo_barras' => '7501001000103', 'cantidad' => 6],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0010',
                'fecha_hora' => $baseHoy->copy()->subDays(3)->setTime(12, 10),
                'cajero' => 'demo_admin',
                'recetas' => [],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => [
                    'usuario' => 'demo_admin',
                    'motivo' => 'Cliente canceló pedido en mostrador antes de concluir el cobro.',
                ],
                'items' => [
                    ['codigo_barras' => '7501001000196', 'cantidad' => 5],
                    ['codigo_barras' => '7501001000189', 'cantidad' => 4],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0011',
                'fecha_hora' => $baseHoy->copy()->subDays(1)->setTime(17, 15),
                'cajero' => 'demo_cajero',
                'recetas' => ['REC-2026-0005'],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000066', 'cantidad' => 2],
                    ['codigo_barras' => '7501001000073', 'cantidad' => 3],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0012',
                'fecha_hora' => $baseAhora->copy()->subMinutes(90),
                'cajero' => 'cajero_laura',
                'recetas' => [],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000028', 'cantidad' => 6],
                    ['codigo_barras' => '7501001000110', 'cantidad' => 4],
                    ['codigo_barras' => '7501001000158', 'cantidad' => 5],
                ],
            ],
            [
                'folio' => 'V-SEED-2026-0013',
                'fecha_hora' => $baseAhora->copy()->subMinutes(60),
                'cajero' => 'cajero_carlos',
                'recetas' => [],
                'descuento_global' => 0.0,
                'tasa_impuesto' => 0.0,
                'cancelar' => null,
                'items' => [
                    ['codigo_barras' => '7501001000141', 'cantidad' => 2],
                ],
            ],
        ];
    }
}
