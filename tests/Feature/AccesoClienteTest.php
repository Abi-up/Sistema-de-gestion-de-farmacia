<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\PortalTestCase;

class AccesoClienteTest extends PortalTestCase
{
    /** @return array<string, string> */
    private function registrationData(): array
    {
        return ['acepta_privacidad' => '1', 'privacidad_version' => app(\App\Services\PrivacidadService::class)->version(), 'privacidad_huella' => app(\App\Services\PrivacidadService::class)->huella(), 'usuario' => 'Ana.Prueba', 'nombre' => 'Ana', 'apellidos' => 'Prueba', 'correo' => 'ana@example.test',
            'password' => 'ClienteSeguro123', 'password_confirmation' => 'ClienteSeguro123'];
    }

    public function test_public_registration_creates_only_a_customer_without_roles(): void
    {
        $this->post(route('clientes.register.store'), $this->registrationData())->assertRedirect(route('clientes.inicio'));
        $customer = User::where('correo', 'ana@example.test')->firstOrFail();
        $this->assertSame(User::CLIENTE, $customer->tipo_cuenta);
        $this->assertSame(0, $customer->roles()->count());
        $this->assertTrue(Hash::check('ClienteSeguro123', $customer->getAuthPassword()));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_invalid_customer_registration_is_rejected(): void
    {
        $this->postJson(route('clientes.register.store'), ['correo' => 'invalid', 'password' => 'weak'])
            ->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'apellidos', 'correo', 'password']);
        $this->assertDatabaseCount('usuarios', 0);
    }

    public function test_registration_cannot_assign_an_administrative_identity(): void
    {
        $this->postJson(route('clientes.register.store'), [
            ...$this->registrationData(), 'tipo_cuenta' => User::TRABAJADOR,
            'roles' => [Rol::where('nombre', 'Administrador')->firstOrFail()->id],
        ])->assertUnprocessable()->assertJsonValidationErrors(['tipo_cuenta', 'roles']);
        $this->assertDatabaseCount('usuarios', 0);
    }

    public function test_customer_login_and_logout_use_the_customer_portal(): void
    {
        $customer = User::factory()->customer()->create();
        $this->post(route('clientes.login.store'), ['usuario' => $customer->usuario, 'password' => 'password'])->assertRedirect(route('clientes.inicio'));
        $this->get(route('clientes.inicio'))->assertOk()->assertSee($customer->nombre);
        $this->post(route('clientes.logout'))->assertRedirect(route('clientes.login'));
        $this->assertGuest();
    }

    public function test_customer_can_update_only_their_own_profile(): void
    {
        $customer = User::factory()->customer()->create();
        $another = User::factory()->customer()->create();
        $this->actingAs($customer)->get(route('clientes.perfil'))->assertOk()->assertSee($customer->correo)->assertDontSee($another->correo);
        $this->put(route('clientes.perfil.update'), [
            'nombre' => 'Actualizado', 'apellidos' => $customer->apellidos, 'correo' => $customer->correo, 'telefono' => '5551234567', 'id' => $another->id,
        ])->assertRedirect(route('clientes.perfil'));
        $this->assertSame('Actualizado', $customer->fresh()->nombre);
        $this->assertNotSame('Actualizado', $another->fresh()->nombre);
        $this->get('/clientes/perfil/'.$another->id)->assertNotFound();
    }

    public function test_changing_email_requires_the_current_password(): void
    {
        $customer = User::factory()->customer()->create();
        $data = ['nombre' => $customer->nombre, 'apellidos' => $customer->apellidos, 'correo' => 'nuevo@example.test'];
        $this->actingAs($customer)->putJson(route('clientes.perfil.update'), $data)->assertUnprocessable()->assertJsonValidationErrors('password_actual');
        $this->put(route('clientes.perfil.update'), [...$data, 'password_actual' => 'password'])->assertRedirect(route('clientes.perfil'));
        $this->assertSame('nuevo@example.test', $customer->fresh()->correo);
    }

    public function test_customer_cannot_escalate_through_profile_updates(): void
    {
        $customer = User::factory()->customer()->create();
        $this->actingAs($customer)->putJson(route('clientes.perfil.update'), [
            'nombre' => $customer->nombre, 'apellidos' => $customer->apellidos, 'correo' => $customer->correo,
            'tipo_cuenta' => User::TRABAJADOR, 'roles' => [1],
        ])->assertUnprocessable();
        $this->assertSame(User::CLIENTE, $customer->fresh()->tipo_cuenta);
    }

    public function test_customer_cannot_access_administrative_routes_even_with_a_manually_attached_role(): void
    {
        $customer = User::factory()->customer()->create();
        $customer->roles()->attach(Rol::where('nombre', 'Administrador')->firstOrFail());
        $this->assertFalse($customer->hasPermission('trabajadores.gestionar'));
        $this->actingAs($customer)->get(route('dashboard'))->assertForbidden();
        $this->get(route('admin.trabajadores.index'))->assertForbidden();
        $this->postJson('/api/categorias', ['nombre' => 'Bloqueado'])->assertForbidden();
    }

    public function test_portal_credentials_cannot_be_used_in_the_other_login(): void
    {
        $customer = User::factory()->customer()->create();
        $worker = $this->worker();
        $this->post(route('trabajadores.login.store'), ['usuario' => $customer->usuario, 'password' => 'password'])->assertSessionHasErrors('usuario');
        $this->post(route('clientes.login.store'), ['usuario' => $worker->correo, 'password' => 'password'])->assertSessionHasErrors('usuario');
        $this->assertGuest();
    }

    public function test_an_authenticated_identity_cannot_be_mixed_with_another_portal(): void
    {
        $customer = User::factory()->customer()->create();
        $worker = $this->worker('Administrador');
        $this->actingAs($customer)->post(route('trabajadores.login.store'), ['usuario' => $worker->usuario, 'password' => 'password'])
            ->assertRedirect(route('clientes.inicio'));
        $this->assertAuthenticatedAs($customer);
        $this->actingAs($worker)->get(route('clientes.inicio'))->assertForbidden();
    }

    public function test_inactive_customer_cannot_log_in(): void
    {
        $customer = User::factory()->customer()->inactive()->create();
        $this->post(route('clientes.login.store'), ['usuario' => $customer->usuario, 'password' => 'password'])->assertSessionHasErrors('usuario');
        $this->assertGuest();
    }
}
