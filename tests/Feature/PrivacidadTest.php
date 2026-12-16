<?php

namespace Tests\Feature;

use App\Models\AceptacionPrivacidad;
use App\Models\Rol;
use App\Models\User;
use App\Services\PrivacidadService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\MedicamentoTestCase;

class PrivacidadTest extends MedicamentoTestCase
{
    /** @return array<string, mixed> */
    private function acceptance(): array
    {
        return ['acepta_privacidad' => '1', 'privacidad_version' => app(PrivacidadService::class)->version(), 'privacidad_huella' => app(PrivacidadService::class)->huella()];
    }

    /** @return array<string, mixed> */
    private function customer(): array
    {
        return [...$this->acceptance(), 'usuario' => 'Cliente.Privacidad', 'nombre' => 'Nombre reservado', 'apellidos' => 'Prueba', 'correo' => 'privacidad@example.test',
            'password' => 'ClaveSeguraNueva123', 'password_confirmation' => 'ClaveSeguraNueva123'];
    }

    public function test_notices_and_json_are_public_without_personal_data_and_are_marked_as_drafts(): void
    {
        $person = User::factory()->customer()->create(['nombre' => 'IDENTIDAD-PRIVADA', 'correo' => 'dato.privado@example.test']);
        $metadata = $this->getJson('/api/privacidad/vigente?usuario_id='.$person->id)->assertOk()
            ->assertJsonPath('estado', 'BORRADOR')->assertJsonPath('version', 'borrador-1')->assertJsonPath('aceptacion_habilitada', true)
            ->assertDontSee($person->correo)->assertDontSee($person->nombre);
        $this->assertSame(['version', 'huella', 'estado', 'aceptacion_habilitada', 'integral_url', 'simplificado_url'], array_keys($metadata->json()));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $metadata->json('huella'));
        $this->assertStringContainsString('no-store', $metadata->headers->get('Cache-Control'));
        $integral = $this->get('/aviso-de-privacidad')->assertOk()->assertSee('Aviso de privacidad integral')->assertSee('Borrador')
            ->assertSee('PENDIENTE:')->assertSee('No es un aviso legalmente validado')->assertDontSee($person->correo)->assertDontSee($person->nombre);
        $this->get('/aviso-de-privacidad/simplificado')->assertOk()->assertSee('Qué datos utiliza el sistema y para qué')->assertSee(route('privacidad.integral'));
        $this->get('/farmacia')->assertOk()->assertSee(route('privacidad.integral'))->assertSee(route('privacidad.simplificado'));
        $this->postJson('/api/privacidad/vigente')->assertStatus(405);
        $this->assertDatabaseCount('aceptaciones_privacidad', 0);
        if (getenv('EXPORT_BROWSER_FIXTURES') === '1') {
            $directory = storage_path('framework/testing/carrito');
            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            file_put_contents($directory.'/privacidad.html', $integral->getContent());
            file_put_contents($directory.'/privacidad-registro.html', $this->get(route('clientes.register'))->assertOk()->getContent());
            file_put_contents($directory.'/privacidad.json', $metadata->getContent());
        }
    }

    public function test_registration_requires_acceptance_current_version_and_current_content(): void
    {
        $data = $this->customer();
        unset($data['acepta_privacidad']);
        $this->postJson(route('clientes.register.store'), $data)->assertJsonValidationErrors('acepta_privacidad');
        $this->postJson(route('clientes.register.store'), [...$data, 'acepta_privacidad' => '0'])->assertJsonValidationErrors('acepta_privacidad');
        $this->postJson(route('clientes.register.store'), [...$this->customer(), 'privacidad_version' => 'anterior'])->assertJsonValidationErrors('privacidad_version');
        $this->postJson(route('clientes.register.store'), [...$this->customer(), 'privacidad_huella' => str_repeat('0', 64)])->assertJsonValidationErrors('privacidad_huella');
        $this->assertDatabaseCount('usuarios', 0);
        $this->assertDatabaseCount('aceptaciones_privacidad', 0);
        $this->get(route('clientes.register'))->assertOk()->assertSee('data-privacy-checkbox', false)->assertSee('name="acepta_privacidad"', false);
    }

    public function test_customer_acceptance_is_linked_to_its_account_with_server_time_and_minimal_fields(): void
    {
        $this->freezeTime();
        $this->post(route('clientes.register.store'), $this->customer())->assertRedirect(route('clientes.inicio'));
        $user = User::where('usuario', 'Cliente.Privacidad')->firstOrFail();
        $record = AceptacionPrivacidad::firstOrFail();
        $this->assertSame($user->id, $record->usuario_id);
        $this->assertSame(app(PrivacidadService::class)->version(), $record->version);
        $this->assertSame(app(PrivacidadService::class)->huella(), $record->huella_aviso);
        $this->assertSame(now()->toDateTimeString(), $record->aceptado_en->toDateTimeString());
        $this->assertSame(['id', 'usuario_id', 'version', 'huella_aviso', 'aceptado_en'], Schema::getColumnListing('aceptaciones_privacidad'));
        $this->assertFalse($user->privacidad_pendiente);
    }

    public function test_acceptance_is_own_immutable_and_idempotent(): void
    {
        $user = User::factory()->customer()->create();
        $another = User::factory()->customer()->create();
        $this->actingAs($user)->postJson(route('privacidad.guardar'), [...$this->acceptance(), 'usuario_id' => $another->id, 'aceptado_en' => '2000-01-01'])
            ->assertJsonValidationErrors(['usuario_id', 'aceptado_en']);
        $this->post(route('privacidad.guardar'), $this->acceptance())->assertRedirect(route('clientes.inicio'));
        $time = AceptacionPrivacidad::firstOrFail()->aceptado_en->toDateTimeString();
        $this->travel(1)->hour();
        $this->post(route('privacidad.guardar'), $this->acceptance())->assertRedirect(route('clientes.inicio'));
        $this->assertDatabaseCount('aceptaciones_privacidad', 1);
        $this->assertSame($time, AceptacionPrivacidad::firstOrFail()->aceptado_en->toDateTimeString());
        $this->actingAs($another)->get(route('privacidad.aceptar'))->assertOk()->assertSee('No hay aceptaciones registradas');
        $this->deleteJson('/privacidad/aceptar')->assertStatus(405);
        $this->expectException(\LogicException::class);
        AceptacionPrivacidad::firstOrFail()->update(['version' => 'alterada']);
    }

    public function test_unauthenticated_visitors_cannot_read_or_create_acceptances(): void
    {
        $this->get(route('privacidad.aceptar'))->assertRedirect(route('login'));
        $this->postJson(route('privacidad.guardar'), $this->acceptance())->assertUnauthorized();
        $this->getJson('/privacidad/aceptar/1')->assertNotFound();
    }

    public function test_staff_is_not_consented_by_admin_and_must_accept_personally_before_working(): void
    {
        $admin = $this->worker('Administrador');
        $data = ['nombre' => 'Nuevo', 'apellidos' => 'Trabajador', 'correo' => 'nuevo.trabajador@example.test', 'usuario' => 'NuevoTrabajador',
            'password' => 'TrabajadorSeguro123', 'password_confirmation' => 'TrabajadorSeguro123', 'estado' => 'ACTIVO',
            'roles' => [Rol::where('nombre', 'Cajero')->firstOrFail()->id], 'privacidad_version' => app(PrivacidadService::class)->version(), 'privacidad_huella' => app(PrivacidadService::class)->huella()];
        $this->actingAs($admin)->postJson(route('admin.trabajadores.store'), $data)->assertJsonValidationErrors('aviso_entregado');
        $this->post(route('admin.trabajadores.store'), [...$data, 'aviso_entregado' => '1'])->assertSessionHasNoErrors();
        $employee = User::where('usuario', 'NuevoTrabajador')->firstOrFail();
        $this->assertTrue($employee->privacidad_pendiente);
        $this->assertDatabaseCount('aceptaciones_privacidad', 0);
        $this->post(route('trabajadores.logout'));
        $this->post(route('trabajadores.login.store'), ['usuario' => 'NuevoTrabajador', 'password' => 'TrabajadorSeguro123'])->assertRedirect(route('privacidad.aceptar'));
        $this->get(route('dashboard'))->assertRedirect(route('privacidad.aceptar'));
        $this->getJson('/api/ventas')->assertForbidden();
        $this->get('/aviso-de-privacidad')->assertOk();
        $this->post(route('privacidad.guardar'), $this->acceptance())->assertRedirect(route('dashboard'));
        $this->assertFalse($employee->fresh()->privacidad_pendiente);
        $this->assertDatabaseHas('aceptaciones_privacidad', ['usuario_id' => $employee->id]);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_existing_accounts_are_not_retroactively_consented_and_versions_are_preserved(): void
    {
        $user = $this->worker();
        $this->assertFalse($user->privacidad_pendiente);
        $this->assertDatabaseCount('aceptaciones_privacidad', 0);
        $this->actingAs($user)->post(route('privacidad.guardar'), $this->acceptance())->assertRedirect(route('dashboard'));
        config(['privacidad.version' => 'borrador-2']);
        $this->post(route('privacidad.guardar'), $this->acceptance())->assertRedirect(route('dashboard'));
        $this->assertDatabaseCount('aceptaciones_privacidad', 2);
        config(['privacidad.resumen' => ['Contenido corregido sin cambiar la versión']]);
        $this->postJson(route('privacidad.guardar'), $this->acceptance())->assertJsonValidationErrors('privacidad_version');
        $this->assertDatabaseCount('aceptaciones_privacidad', 2);
    }

    public function test_draft_acceptance_is_blocked_in_production_until_owner_completes_and_approves_it(): void
    {
        $user = User::factory()->customer()->create();
        $this->app->instance('env', 'production');
        try {
            try {
                app(PrivacidadService::class)->aceptar($user, app(PrivacidadService::class)->version(), app(PrivacidadService::class)->huella());
                $this->fail('No debe aceptarse el borrador en producción.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('aceptaciones_privacidad', 0);
            }
            config(['privacidad.validado' => true, 'privacidad.version' => '1.0']);
            $this->assertFalse(app(PrivacidadService::class)->publicado());
            foreach (array_keys(config('privacidad.legales')) as $field) {
                config(['privacidad.legales.'.$field.'.valor' => 'Dato proporcionado solo para esta prueba automatizada']);
            }
            $this->assertTrue(app(PrivacidadService::class)->publicado());
            app(PrivacidadService::class)->aceptar($user, app(PrivacidadService::class)->version(), app(PrivacidadService::class)->huella());
            $this->assertDatabaseCount('aceptaciones_privacidad', 1);
        } finally {
            $this->app->instance('env', 'testing');
        }
    }

    public function test_public_privacy_does_not_unlock_private_modules_or_other_customers_data(): void
    {
        $customer = User::factory()->customer()->create();
        foreach (['/api/recetas', '/api/ventas', '/api/devoluciones', '/api/reportes', '/gestion/bitacora', '/admin/clientes'] as $path) {
            $this->actingAs($customer)->getJson($path)->assertForbidden();
        }
        $this->getJson('/api/privacidad/vigente')->assertOk()->assertDontSee($customer->correo)->assertDontSee($customer->nombre);
        $another = User::factory()->customer()->create();
        $this->actingAs($another)->getJson('/api/clientes/apartados?cliente_id='.$customer->id)->assertOk()->assertDontSee($customer->correo);
    }
}
