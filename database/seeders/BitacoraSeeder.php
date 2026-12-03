<?php

namespace Database\Seeders;

use App\Models\Bitacora;
use App\Models\User;
use App\Services\BitacoraService;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class BitacoraSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Pobla registros de bitácora administrativos y operativos mediante BitacoraService.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Los registros de bitácora de demostración solo pueden generarse en local o testing.');
        }

        $baseHoy = Carbon::today();
        $baseAhora = Carbon::now();
        $bitacoraService = app(BitacoraService::class);

        try {
            DB::transaction(function () use ($baseHoy, $baseAhora, $bitacoraService): void {
                $this->call([
                    UsuariosAdicionalesSeeder::class,
                ]);

                $usuarios = User::all()->keyBy('usuario');

                foreach ($this->entries($baseHoy, $baseAhora) as $entry) {
                    $usuario = $usuarios->get($entry['usuario']);
                    if (! $usuario instanceof User) {
                        continue;
                    }

                    $yaExiste = Bitacora::query()
                        ->where('usuario_id', $usuario->id)
                        ->where('modulo', strtoupper($entry['modulo']))
                        ->where('accion', strtoupper($entry['accion']))
                        ->where('descripcion', 'like', $entry['descripcion'].'%')
                        ->exists();

                    if ($yaExiste) {
                        continue;
                    }

                    Carbon::setTestNow($entry['fecha_hora']);
                    $bitacoraService->registrar(
                        $usuario,
                        $entry['modulo'],
                        $entry['accion'],
                        $entry['descripcion'],
                        $entry['metadatos'],
                    );
                }
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * @return array<int, array{
     *     usuario: string,
     *     modulo: string,
     *     accion: string,
     *     descripcion: string,
     *     fecha_hora: Carbon,
     *     metadatos: array<string, mixed>,
     * }>
     */
    protected function entries(Carbon $baseHoy, Carbon $baseAhora): array
    {
        return [
            [
                'usuario' => 'demo_admin',
                'modulo' => 'SEGURIDAD',
                'accion' => 'ALTA_TRABAJADOR',
                'descripcion' => 'Registro de personal adicional de caja y almacén para turnos operativos.',
                'fecha_hora' => $baseHoy->copy()->subDays(30)->setTime(9, 10),
                'metadatos' => ['cuentas_habilitadas' => ['cajero_laura', 'cajero_carlos', 'almacen_sofia']],
            ],
            [
                'usuario' => 'demo_inventario',
                'modulo' => 'CATALOGOS',
                'accion' => 'CARGA_INICIAL',
                'descripcion' => 'Actualización de catálogo terapéutico de medicamentos y presentaciones.',
                'fecha_hora' => $baseHoy->copy()->subDays(28)->setTime(10, 30),
                'metadatos' => ['categorias_activas' => 9, 'medicamentos_activos' => 20],
            ],
            [
                'usuario' => 'almacen_sofia',
                'modulo' => 'PROVEEDORES',
                'accion' => 'VERIFICAR_PROVEEDOR',
                'descripcion' => 'Validación fiscal de distribuidores autorizados para órdenes de compra.',
                'fecha_hora' => $baseHoy->copy()->subDays(25)->setTime(11, 15),
                'metadatos' => ['proveedores_activos' => 5],
            ],
            [
                'usuario' => 'almacen_sofia',
                'modulo' => 'COMPRAS',
                'accion' => 'RECEPCION_MERCANCIA',
                'descripcion' => 'Recepción completa de orden histórica y registro de lotes en almacén.',
                'fecha_hora' => $baseHoy->copy()->subDays(22)->setTime(14, 20),
                'metadatos' => ['estado' => 'RECIBIDO'],
            ],
            [
                'usuario' => 'demo_inventario',
                'modulo' => 'INVENTARIO',
                'accion' => 'CUARENTENA_LOTE',
                'descripcion' => 'Resguardo preventivo de lote LOT-AMB-26CUA para inspección de etiquetado.',
                'fecha_hora' => $baseHoy->copy()->subDays(20)->setTime(12, 0),
                'metadatos' => ['numero_lote' => 'LOT-AMB-26CUA', 'estado' => 'CUARENTENA'],
            ],
            [
                'usuario' => 'demo_cajero',
                'modulo' => 'VENTAS',
                'accion' => 'DISPENSAR_VENTA',
                'descripcion' => 'Dispensación de medicamentos en mostrador con asignación FEFO.',
                'fecha_hora' => $baseHoy->copy()->subDays(16)->setTime(14, 15),
                'metadatos' => ['folio' => 'V-SEED-2026-0003', 'con_receta' => true],
            ],
            [
                'usuario' => 'cajero_carlos',
                'modulo' => 'RECETAS',
                'accion' => 'VALIDAR_RECETA',
                'descripcion' => 'Validación de cédula profesional y vigencia de receta REC-2026-0001.',
                'fecha_hora' => $baseHoy->copy()->subDays(16)->setTime(14, 12),
                'metadatos' => ['folio_receta' => 'REC-2026-0001'],
            ],
            [
                'usuario' => 'demo_admin',
                'modulo' => 'COMPRAS',
                'accion' => 'CANCELAR_ORDEN',
                'descripcion' => 'Cancelación de orden de compra por actualización de tarifa del proveedor.',
                'fecha_hora' => $baseHoy->copy()->subDays(14)->setTime(15, 0),
                'metadatos' => ['estado' => 'CANCELADA'],
            ],
            [
                'usuario' => 'demo_inventario',
                'modulo' => 'INVENTARIO',
                'accion' => 'AJUSTE_CONTEO',
                'descripcion' => 'Ajuste positivo en lote LOT-PAR-26C tras inventario físico cíclico.',
                'fecha_hora' => $baseHoy->copy()->subDays(12)->setTime(18, 20),
                'metadatos' => ['numero_lote' => 'LOT-PAR-26C', 'diferencia' => 3],
            ],
            [
                'usuario' => 'demo_admin',
                'modulo' => 'DEVOLUCIONES',
                'accion' => 'PROCESAR_DEVOLUCION',
                'descripcion' => 'Autorización de devolución parcial con reingreso a lote vigente.',
                'fecha_hora' => $baseHoy->copy()->subDays(9)->setTime(11, 25),
                'metadatos' => ['venta_folio' => 'V-SEED-2026-0006', 'destino' => 'REINGRESADO_INVENTARIO'],
            ],
            [
                'usuario' => 'demo_admin',
                'modulo' => 'VENTAS',
                'accion' => 'CANCELAR_VENTA',
                'descripcion' => 'Cancelación de ticket V-SEED-2026-0010 con reintegro automático de existencias.',
                'fecha_hora' => $baseHoy->copy()->subDays(3)->setTime(12, 35),
                'metadatos' => ['folio' => 'V-SEED-2026-0010'],
            ],
            [
                'usuario' => 'demo_inventario',
                'modulo' => 'INVENTARIO',
                'accion' => 'SINCRONIZAR_CADUCIDADES',
                'descripcion' => 'Revisión periódica de alertas de lotes próximos a caducar y caducados.',
                'fecha_hora' => $baseAhora->copy()->subMinutes(15),
                'metadatos' => ['ventana_dias' => 30],
            ],
        ];
    }
}
