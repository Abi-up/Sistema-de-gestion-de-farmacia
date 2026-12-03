<?php

namespace Tests\Feature;

use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\User;
use App\Services\InventarioService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_related_demo_data_and_traceable_inventory(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('usuarios', 4);
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('usuario_rol', 3);
        $this->assertDatabaseCount('proveedores', 1);
        $this->assertDatabaseCount('medicamentos', 2);
        $this->assertDatabaseCount('lotes', 2);
        $this->assertDatabaseCount('movimientos_inventario', 2);

        $administrator = User::where('usuario', 'demo_admin')->firstOrFail();
        $this->assertTrue($administrator->roles()->where('nombre', 'Administrador')->exists());

        foreach (Medicamento::with('lotes.movimientosInventario')->get() as $medication) {
            $this->assertNotNull($medication->categoria);
            $this->assertNotNull($medication->presentacion);
            $this->assertNotNull($medication->marca);
            $this->assertNotNull($medication->laboratorio);

            foreach ($medication->lotes as $lot) {
                $this->assertSame($lot->cantidad_inicial, $lot->cantidad_disponible);
                $this->assertSame($lot->cantidad_disponible, (int) $lot->movimientosInventario->sum('cantidad'));
            }
        }
    }

    public function test_reseeding_preserves_passwords_and_consumed_stock_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);

        $administrator = User::where('usuario', 'demo_admin')->firstOrFail();
        $administrator->update(['contrasena_hash' => 'changed-demo-password']);
        $passwordHash = $administrator->fresh()->getAuthPassword();
        $lot = Lote::where('numero_lote', 'DEMO-001-INICIAL')->firstOrFail();

        app(InventarioService::class)->registrarMovimiento($lot, $administrator, 'SALIDA', 5, 'Prueba de repetición del seeder');

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('usuarios', 4);
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('usuario_rol', 3);
        $this->assertDatabaseCount('categorias', 1);
        $this->assertDatabaseCount('presentaciones', 1);
        $this->assertDatabaseCount('marcas', 1);
        $this->assertDatabaseCount('laboratorios', 1);
        $this->assertDatabaseCount('proveedores', 1);
        $this->assertDatabaseCount('medicamentos', 2);
        $this->assertDatabaseCount('lotes', 2);
        $this->assertDatabaseCount('movimientos_inventario', 3);
        $this->assertSame(95, $lot->fresh()->cantidad_disponible);
        $this->assertSame($passwordHash, $administrator->fresh()->getAuthPassword());
        $this->assertTrue(Hash::check('changed-demo-password', $administrator->fresh()->getAuthPassword()));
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
