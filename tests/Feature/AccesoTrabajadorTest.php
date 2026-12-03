<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Tests\PortalTestCase;

class AccesoTrabajadorTest extends PortalTestCase
{
    public function test_active_worker_can_log_in_and_access_the_dashboard(): void
    {
        $worker = $this->worker();
        $this->post(route('trabajadores.login.store'), ['usuario' => $worker->usuario, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($worker);
        $this->assertSame(1, session('auth_session_version'));
        $this->get(route('dashboard'))->assertOk()->assertSee($worker->nombre);
    }

    public function test_invalid_credentials_do_not_authenticate(): void
    {
        $worker = $this->worker();
        $this->post(route('trabajadores.login.store'), ['usuario' => $worker->usuario, 'password' => 'incorrect'])
            ->assertSessionHasErrors('usuario');
        $this->assertGuest();
    }

    public function test_inactive_worker_cannot_log_in(): void
    {
        $worker = User::factory()->inactive()->create();
        $this->post(route('trabajadores.login.store'), ['usuario' => $worker->usuario, 'password' => 'password'])
            ->assertSessionHasErrors('usuario');
        $this->assertGuest();
    }

    public function test_worker_logout_clears_authentication_and_private_session_data(): void
    {
        $this->actingAs($this->worker())->withSession(['private_data' => 'private'])
            ->post(route('trabajadores.logout'))->assertRedirect(route('login'))->assertSessionMissing('private_data');
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_guest_routes_are_protected_and_worker_registration_is_not_public(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.trabajadores.index'))->assertRedirect(route('login'));
        $this->getJson('/api/categorias')->assertUnauthorized();
        $this->get('/trabajadores/registro')->assertNotFound();
    }

    public function test_login_is_rate_limited_after_five_invalid_attempts(): void
    {
        $worker = $this->worker();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('trabajadores.login.store'), ['usuario' => $worker->usuario, 'password' => 'incorrect']);
        }

        $this->post(route('trabajadores.login.store'), ['usuario' => $worker->usuario, 'password' => 'password'])
            ->assertSessionHasErrors('usuario');
        $this->assertGuest();
    }

    public function test_deactivated_account_loses_its_existing_session(): void
    {
        $worker = $this->worker();
        $this->post(route('trabajadores.login.store'), ['usuario' => $worker->usuario, 'password' => 'password']);
        $worker->update(['estado' => 'INACTIVO']);
        Auth::forgetGuards();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_worker_without_roles_gets_no_permissions_by_default(): void
    {
        $worker = User::factory()->create();
        $this->assertSame([], $worker->effectivePermissions());
        $this->actingAs($worker)->get(route('dashboard'))->assertForbidden();
        $this->getJson('/api/categorias')->assertForbidden();
    }

    public function test_cashier_can_read_catalogs_but_cannot_modify_them_or_manage_users(): void
    {
        $this->actingAs($this->worker('Cajero'))->getJson('/api/categorias')->assertOk();
        $this->postJson('/api/categorias', ['nombre' => 'No autorizado'])->assertForbidden();
        $this->get(route('admin.trabajadores.index'))->assertForbidden();
        $this->get(route('admin.roles.index'))->assertForbidden();
        $this->getJson('/api/proveedores')->assertForbidden();
    }

    public function test_inventory_worker_can_manage_catalogs_but_cannot_assign_roles(): void
    {
        $this->actingAs($this->worker('Encargado de inventario'))
            ->postJson('/api/categorias', ['nombre' => 'Permitido'])->assertCreated();
        $this->postJson(route('admin.trabajadores.store'), [])->assertForbidden();
    }
}
