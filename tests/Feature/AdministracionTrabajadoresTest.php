<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Tests\PortalTestCase;

class AdministracionTrabajadoresTest extends PortalTestCase
{
    /** @return array<string, mixed> */
    private function workerData(User $worker): array
    {
        return ['nombre' => $worker->nombre, 'apellidos' => $worker->apellidos, 'correo' => $worker->correo,
            'usuario' => $worker->usuario, 'estado' => 'ACTIVO', 'roles' => $worker->roles()->pluck('roles.id')->all()];
    }

    public function test_administrator_can_view_management_forms(): void
    {
        $this->actingAs($this->worker('Administrador'))->get(route('admin.trabajadores.index'))->assertOk();
        $this->get(route('admin.trabajadores.create'))->assertOk();
        $this->get(route('admin.roles.index'))->assertOk();
    }

    public function test_administrator_can_create_a_worker_and_assign_a_role(): void
    {
        $this->actingAs($this->worker('Administrador'))->post(route('admin.trabajadores.store'), [
            'aviso_entregado' => '1', 'privacidad_version' => app(\App\Services\PrivacidadService::class)->version(), 'privacidad_huella' => app(\App\Services\PrivacidadService::class)->huella(), 'nombre' => 'Nuevo', 'apellidos' => 'Trabajador', 'correo' => 'nuevo@example.test', 'usuario' => 'nuevo',
            'estado' => 'ACTIVO', 'roles' => [Rol::where('nombre', 'Cajero')->firstOrFail()->id],
            'password' => 'TrabajadorSeguro123', 'password_confirmation' => 'TrabajadorSeguro123',
        ])->assertRedirect(route('admin.trabajadores.index'));
        $worker = User::where('usuario', 'nuevo')->firstOrFail();
        $this->assertSame(User::TRABAJADOR, $worker->tipo_cuenta);
        $this->assertTrue($worker->hasRole('Cajero'));
        $this->assertFalse($worker->hasPermission('roles.gestionar'));
    }

    public function test_administrator_can_deactivate_and_reactivate_another_worker(): void
    {
        $admin = $this->worker('Administrador');
        $worker = $this->worker();
        $data = $this->workerData($worker);
        $this->actingAs($admin)->put(route('admin.trabajadores.update', $worker), [...$data, 'estado' => 'INACTIVO'])
            ->assertRedirect(route('admin.trabajadores.index'));
        $this->assertSame('INACTIVO', $worker->fresh()->estado);
        $this->assertSame(2, $worker->fresh()->session_version);
        $this->put(route('admin.trabajadores.update', $worker), $data)->assertRedirect(route('admin.trabajadores.index'));
        $this->assertSame('ACTIVO', $worker->fresh()->estado);
    }

    public function test_administrator_cannot_change_own_roles_or_status(): void
    {
        $admin = $this->worker('Administrador');
        $data = $this->workerData($admin);
        $this->actingAs($admin)->putJson(route('admin.trabajadores.update', $admin), [...$data, 'estado' => 'INACTIVO'])->assertForbidden();
        $this->putJson(route('admin.trabajadores.update', $admin), [...$data, 'roles' => [Rol::where('nombre', 'Cajero')->firstOrFail()->id]])->assertForbidden();
        $this->assertTrue($admin->fresh()->hasRole('Administrador'));
    }

    public function test_worker_management_cannot_convert_a_customer(): void
    {
        $customer = User::factory()->customer()->create();
        $this->actingAs($this->worker('Administrador'))->get(route('admin.trabajadores.edit', $customer))->assertNotFound();
        $data = $this->workerData($this->worker());
        $data['correo'] = $customer->correo;
        $data['usuario'] = $customer->usuario;
        $this->putJson(route('admin.trabajadores.update', $customer), $data)->assertNotFound();
        $this->assertSame(User::CLIENTE, $customer->fresh()->tipo_cuenta);
    }

    public function test_administrator_cannot_change_permissions_of_own_role(): void
    {
        $adminRole = Rol::where('nombre', 'Administrador')->firstOrFail();
        $this->actingAs($this->worker('Administrador'))->putJson(route('admin.roles.update', $adminRole), ['permisos' => []])->assertForbidden();
    }

    public function test_cashier_permissions_cannot_be_escalated_beyond_the_allowed_matrix(): void
    {
        $role = Rol::where('nombre', 'Cajero')->firstOrFail();
        $this->actingAs($this->worker('Administrador'))->putJson(route('admin.roles.update', $role), ['permisos' => ['roles.gestionar']])
            ->assertUnprocessable()->assertJsonValidationErrors('permisos.0');
    }

    public function test_revoked_permissions_take_effect_and_reseeding_does_not_restore_them(): void
    {
        $cashier = $this->worker();
        $role = Rol::where('nombre', 'Cajero')->firstOrFail();
        $this->actingAs($this->worker('Administrador'))->put(route('admin.roles.update', $role), ['permisos' => ['dashboard.consultar']])
            ->assertRedirect(route('admin.roles.index'));
        $this->seed(RolesPermisosSeeder::class);
        $this->assertFalse($cashier->hasPermission('catalogos.consultar'));
        $this->actingAs($cashier)->getJson('/api/categorias')->assertForbidden();
    }
}
