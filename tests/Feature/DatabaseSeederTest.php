<?php

namespace Tests\Feature;

use App\Models\Bitacora;
use App\Models\Categoria;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleDevolucion;
use App\Models\DetalleRecepcion;
use App\Models\DetalleReceta;
use App\Models\DetalleVenta;
use App\Models\Devolucion;
use App\Models\Laboratorio;
use App\Models\Lote;
use App\Models\Marca;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Models\Presentacion;
use App\Models\Proveedor;
use App\Models\Recepcion;
use App\Models\Receta;
use App\Models\RecuperacionContrasena;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaLote;
use App\Services\CaducidadService;
use App\Services\InventarioService;
use App\Services\ReporteService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UsuariosPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_all_business_tables_with_coherent_referential_integrity(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('permisos', count(config('rbac.permissions')));
        $this->assertDatabaseCount('usuarios', 14);
        $this->assertSame(7, User::where('tipo_cuenta', User::TRABAJADOR)->count());
        $this->assertSame(7, User::where('tipo_cuenta', User::CLIENTE)->count());
        $this->assertDatabaseCount('categorias', 10);
        $this->assertDatabaseCount('presentaciones', 9);
        $this->assertDatabaseCount('marcas', 9);
        $this->assertDatabaseCount('laboratorios', 8);
        $this->assertDatabaseCount('proveedores', 6);
        $this->assertDatabaseCount('medicamentos', 22);
        $this->assertDatabaseCount('compras', 8);
        $this->assertGreaterThan(0, DetalleCompra::count());
        $this->assertGreaterThan(0, Recepcion::count());
        $this->assertGreaterThan(0, DetalleRecepcion::count());
        $this->assertGreaterThan(0, Receta::count());
        $this->assertGreaterThan(0, DetalleReceta::count());
        $this->assertDatabaseCount('ventas', 13);
        $this->assertGreaterThan(0, DetalleVenta::count());
        $this->assertGreaterThan(0, VentaLote::count());
        $this->assertGreaterThan(0, DB::table('venta_receta')->count());
        $this->assertDatabaseCount('devoluciones', 5);
        $this->assertGreaterThan(0, DetalleDevolucion::count());
        $this->assertGreaterThan(0, MovimientoInventario::count());
        $this->assertGreaterThanOrEqual(12, Bitacora::count());
        $this->assertDatabaseCount('recuperacion_contrasena', 2);

        foreach (['DISPONIBLE', 'POR_CADUCAR', 'CADUCADO', 'AGOTADO', 'CUARENTENA'] as $estadoLote) {
            $this->assertTrue(
                Lote::where('estado', $estadoLote)->exists(),
                "Debe existir al menos un lote en estado {$estadoLote}.",
            );
        }

        foreach (Medicamento::with(['categoria', 'presentacion', 'marca', 'laboratorio'])->get() as $medicamento) {
            $this->assertNotNull($medicamento->categoria);
            $this->assertNotNull($medicamento->presentacion);
            $this->assertNotNull($medicamento->marca);
            $this->assertNotNull($medicamento->laboratorio);
        }

        foreach (Lote::with('movimientosInventario')->get() as $lote) {
            $this->assertSame(
                $lote->cantidad_disponible,
                (int) $lote->movimientosInventario->sum('cantidad'),
                "El saldo del lote {$lote->numero_lote} debe coincidir con sus movimientos.",
            );
        }

        foreach (Venta::with(['detalles.ventasLotes', 'recetas'])->get() as $venta) {
            $this->assertNotEmpty($venta->detalles);

            foreach ($venta->detalles as $detalle) {
                $this->assertSame(
                    $detalle->cantidad,
                    (int) $detalle->ventasLotes->sum('cantidad'),
                    "Los lotes asignados deben cuadrar con la cantidad vendida en {$venta->folio}.",
                );
            }
        }

        foreach (Devolucion::with(['venta', 'detalles.ventaLote.detalleVenta'])->get() as $devolucion) {
            $this->assertNotNull($devolucion->venta);
            $this->assertNotEmpty($devolucion->detalles);

            foreach ($devolucion->detalles as $detalleDev) {
                $this->assertSame($devolucion->venta_id, $detalleDev->ventaLote->detalleVenta->venta_id);
            }
        }
    }

    public function test_reseeding_is_idempotent_and_preserves_existing_real_data_passwords_and_stock(): void
    {
        $realCategory = Categoria::create([
            'nombre' => 'analgesicos',
            'descripcion' => 'Registro real previo a los seeders',
            'activo' => true,
        ]);

        $this->seed(DatabaseSeeder::class);

        $administrator = User::where('usuario', 'demo_admin')->firstOrFail();
        $administrator->update(['contrasena_hash' => 'changed-demo-password']);
        $passwordHash = $administrator->fresh()->getAuthPassword();

        $lot = Lote::where('numero_lote', 'LOT-PAR-26C')->firstOrFail();
        $stockAntes = $lot->cantidad_disponible;
        app(InventarioService::class)->registrarMovimiento($lot, $administrator, 'SALIDA', 5, 'Prueba de repetición del seeder');

        $realBitacora = Bitacora::create([
            'usuario_id' => $administrator->id,
            'fecha_hora' => Carbon::now(),
            'accion' => 'LOGIN',
            'modulo' => 'SEGURIDAD',
            'descripcion' => 'Registro real previo que debe conservarse intacto',
        ]);

        $countsBefore = [
            'usuarios' => User::count(),
            'categorias' => Categoria::count(),
            'presentaciones' => Presentacion::count(),
            'marcas' => Marca::count(),
            'laboratorios' => Laboratorio::count(),
            'proveedores' => Proveedor::count(),
            'medicamentos' => Medicamento::count(),
            'compras' => Compra::count(),
            'recepciones' => Recepcion::count(),
            'lotes' => Lote::count(),
            'recetas' => Receta::count(),
            'ventas' => Venta::count(),
            'devoluciones' => Devolucion::count(),
            'movimientos_inventario' => MovimientoInventario::count(),
            'bitacora' => Bitacora::count(),
        ];

        $this->seed(DatabaseSeeder::class);

        foreach ($countsBefore as $table => $expectedCount) {
            $this->assertDatabaseCount($table, $expectedCount);
        }

        $this->assertSame($stockAntes - 5, $lot->fresh()->cantidad_disponible);
        $this->assertSame($passwordHash, $administrator->fresh()->getAuthPassword());
        $this->assertTrue(Hash::check('changed-demo-password', $administrator->fresh()->getAuthPassword()));
        $this->assertSame('Registro real previo a los seeders', $realCategory->fresh()->descripcion);
        $this->assertDatabaseHas('bitacora', ['id' => $realBitacora->id, 'descripcion' => 'Registro real previo que debe conservarse intacto']);
    }

    public function test_four_demo_users_keep_login_and_permissions_and_reports_read_seeded_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (UsuariosPruebaSeeder::accounts() as $account) {
            $isCustomer = $account['tipo_cuenta'] === User::CLIENTE;
            $loginRoute = $isCustomer ? 'clientes.login.store' : 'trabajadores.login.store';
            $expectedRedirect = $isCustomer ? route('clientes.inicio') : route('dashboard');
            $logoutRoute = $isCustomer ? 'clientes.logout' : 'trabajadores.logout';

            $this->post(route($loginRoute), [
                'usuario' => $account['usuario'],
                'password' => $account['password'],
            ])->assertRedirect($expectedRedirect);

            $this->assertAuthenticated();
            $this->post(route($logoutRoute));
            Auth::forgetGuards();
        }

        $reporteService = app(ReporteService::class);
        $caducidadService = app(CaducidadService::class);

        $desde = Carbon::today()->subDays(65)->toDateString();
        $hasta = Carbon::today()->toDateString();

        $this->assertNotEmpty($reporteService->reporteExistencias());
        $caducidades = $reporteService->reporteLotesPorCaducarYCaducados();
        $this->assertGreaterThan(0, $caducidades['resumen']['caducados_count']);
        $this->assertGreaterThan(0, $caducidades['resumen']['por_caducar_count']);

        $movimientos = $reporteService->reporteMovimientosInventario($desde, $hasta);
        $this->assertGreaterThan(0, $movimientos['totales_por_tipo']['ENTRADA']);
        $this->assertGreaterThan(0, $movimientos['totales_por_tipo']['SALIDA']);

        $ventas = $reporteService->reporteVentasPorPeriodo($desde, $hasta);
        $this->assertSame(12, $ventas['conteo_ventas']);
        $this->assertGreaterThan(0, $ventas['total_neto']);

        $this->assertNotEmpty($reporteService->reporteProductosMasVendidos($desde, $hasta));
        $this->assertNotEmpty($reporteService->reporteComprasYRecepcionesPendientes());
        $this->assertSame(5, $reporteService->reporteDevoluciones($desde, $hasta)['total_devoluciones']);

        $loteTrazable = Lote::whereNotNull('detalle_recepcion_id')->firstOrFail();
        $trazabilidad = $reporteService->reporteTrazabilidadLote($loteTrazable->id);
        $this->assertNotNull($trazabilidad['origen_recepcion']);

        $resumen = $caducidadService->obtenerResumenLotes();
        $this->assertGreaterThan(0, $resumen['lotes_disponibles']);
        $this->assertGreaterThan(0, $resumen['lotes_caducados']);
        $this->assertGreaterThan(0, $resumen['lotes_por_caducar']);
        $this->assertGreaterThan(0, $resumen['lotes_cuarentena']);
    }

    public function test_demo_data_is_rejected_outside_local_and_testing(): void
    {
        $this->app->instance('env', 'production');

        try {
            $this->app->make(DatabaseSeeder::class)->run();
            $this->fail('El seeder de demostración debe rechazar el entorno de producción.');
        } catch (LogicException) {
            $this->assertDatabaseCount('usuarios', 0);
            $this->assertDatabaseCount('medicamentos', 0);
        } finally {
            $this->app->instance('env', 'testing');
        }
    }
}
