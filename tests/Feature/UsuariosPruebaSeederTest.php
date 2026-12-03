<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UsuariosPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class UsuariosPruebaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_four_test_accounts_with_expected_roles_and_permissions(): void
    {
        $this->seed(UsuariosPruebaSeeder::class);

        $this->assertDatabaseCount('usuarios', 4);
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('permisos', count(config('rbac.permissions')));
        $this->assertDatabaseCount('usuario_rol', 3);
        $this->assertDatabaseCount('medicamentos', 0);

        $admin = User::where('usuario', 'demo_admin')->firstOrFail();
        $this->assertSame(User::TRABAJADOR, $admin->tipo_cuenta);
        $this->assertSame('ACTIVO', $admin->estado);
        $this->assertTrue($admin->hasRole('Administrador'));
        $expectedAllPermissions = array_keys(config('rbac.permissions'));
        sort($expectedAllPermissions);
        $this->assertSame($expectedAllPermissions, $admin->effectivePermissions());

        $cashier = User::where('usuario', 'demo_cajero')->firstOrFail();
        $this->assertSame(User::TRABAJADOR, $cashier->tipo_cuenta);
        $this->assertTrue($cashier->hasRole('Cajero'));
        $expectedCashierPermissions = config('rbac.roles.Cajero');
        sort($expectedCashierPermissions);
        $this->assertSame($expectedCashierPermissions, $cashier->effectivePermissions());
        $this->assertFalse($cashier->hasPermission('inventario.gestionar'));
        $this->assertFalse($cashier->hasPermission('trabajadores.gestionar'));

        $warehouse = User::where('usuario', 'demo_inventario')->firstOrFail();
        $this->assertSame(User::TRABAJADOR, $warehouse->tipo_cuenta);
        $this->assertTrue($warehouse->hasRole('Encargado de inventario'));
        $expectedWarehousePermissions = config('rbac.roles.Encargado de inventario');
        sort($expectedWarehousePermissions);
        $this->assertSame($expectedWarehousePermissions, $warehouse->effectivePermissions());
        $this->assertFalse($warehouse->hasPermission('ventas.gestionar'));
        $this->assertFalse($warehouse->hasPermission('trabajadores.gestionar'));

        $customer = User::where('usuario', 'demo_cliente')->firstOrFail();
        $this->assertSame(User::CLIENTE, $customer->tipo_cuenta);
        $this->assertSame('ACTIVO', $customer->estado);
        $this->assertSame(0, $customer->roles()->count());
        $this->assertSame([], $customer->effectivePermissions());
    }

    public function test_all_four_test_accounts_can_authenticate_only_on_their_portal(): void
    {
        $this->seed(UsuariosPruebaSeeder::class);

        foreach (UsuariosPruebaSeeder::accounts() as $account) {
            $isCustomer = $account['tipo_cuenta'] === User::CLIENTE;
            $loginRoute = $isCustomer ? 'clientes.login.store' : 'trabajadores.login.store';
            $expectedRedirect = $isCustomer ? route('clientes.inicio') : route('dashboard');
            $wrongRoute = $isCustomer ? 'trabajadores.login.store' : 'clientes.login.store';
            $logoutRoute = $isCustomer ? 'clientes.logout' : 'trabajadores.logout';

            $this->post(route($wrongRoute), [
                'usuario' => $account['usuario'],
                'password' => $account['password'],
            ])->assertSessionHasErrors('usuario');
            $this->assertGuest();

            $this->post(route($loginRoute), [
                'usuario' => $account['usuario'],
                'password' => $account['password'],
            ])->assertRedirect($expectedRedirect);
            $this->assertAuthenticated();

            $this->post(route($logoutRoute));
            Auth::forgetGuards();
        }
    }

    public function test_seeder_is_idempotent_and_preserves_existing_passwords_and_users(): void
    {
        $this->seed(UsuariosPruebaSeeder::class);

        $admin = User::where('usuario', 'demo_admin')->firstOrFail();
        $admin->update(['contrasena_hash' => 'ClavePersonalizada2026', 'nombre' => 'Admin Real']);
        $preservedHash = $admin->fresh()->getAuthPassword();

        $this->seed(UsuariosPruebaSeeder::class);

        $this->assertDatabaseCount('usuarios', 4);
        $this->assertDatabaseCount('usuario_rol', 3);
        $this->assertSame('Admin Real', $admin->fresh()->nombre);
        $this->assertSame($preservedHash, $admin->fresh()->getAuthPassword());
        $this->assertTrue(Hash::check('ClavePersonalizada2026', $admin->fresh()->getAuthPassword()));
    }

    public function test_seeder_does_not_overwrite_existing_user_on_email_conflict(): void
    {
        User::factory()->create([
            'usuario' => 'admin_real',
            'correo' => 'demo_admin@vitalis.test',
            'nombre' => 'Usuario Existente',
        ]);

        try {
            $this->seed(UsuariosPruebaSeeder::class);
            $this->fail('El seeder debe proteger usuarios existentes ante conflictos de correo.');
        } catch (LogicException) {
            $this->assertDatabaseHas('usuarios', [
                'usuario' => 'admin_real',
                'nombre' => 'Usuario Existente',
            ]);
        }
    }

    public function test_seeder_rejects_production_environment(): void
    {
        $this->app->instance('env', 'production');

        try {
            $this->app->make(UsuariosPruebaSeeder::class)->run();
            $this->fail('El seeder de usuarios de prueba debe rechazar producción.');
        } catch (LogicException) {
            $this->assertDatabaseCount('usuarios', 0);
        } finally {
            $this->app->instance('env', 'testing');
        }
    }
}
