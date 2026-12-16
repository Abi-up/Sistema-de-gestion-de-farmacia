<?php

namespace Tests\Feature;

use App\Models\RecuperacionContrasena;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\PortalTestCase;

class RecuperacionContrasenaTest extends PortalTestCase
{
    /** @return array<string, string> */
    private function resetData(User $user, string $token): array
    {
        return ['correo' => $user->correo, 'token' => $token, 'password' => 'NuevaClaveSegura123', 'password_confirmation' => 'NuevaClaveSegura123'];
    }

    public function test_customer_recovery_uses_spanish_schema_and_notifies_the_correct_address(): void
    {
        Notification::fake();
        $customer = User::factory()->customer()->create();
        $this->post(route('clientes.password.email'), ['correo' => $customer->correo])->assertSessionHas('status');
        Notification::assertSentTo($customer, ResetPassword::class, function (ResetPassword $notification) use ($customer): bool {
            $record = RecuperacionContrasena::where('usuario_id', $customer->id)->firstOrFail();
            $this->assertNotSame($notification->token, $record->token_hash);
            $this->assertTrue(Hash::check($notification->token, $record->token_hash));
            $this->assertSame($customer->correo, $customer->routeNotificationFor('mail', $notification));
            $this->assertStringContainsString('/clientes/restablecer-contrasena/', $notification->toMail($customer)->actionUrl);

            return true;
        });
    }

    public function test_worker_recovery_links_to_the_worker_portal(): void
    {
        Notification::fake();
        $worker = $this->worker();
        $this->post(route('trabajadores.password.email'), ['correo' => $worker->correo])->assertSessionHas('status');
        Notification::assertSentTo($worker, ResetPassword::class, function (ResetPassword $notification) use ($worker): bool {
            $this->assertStringContainsString('/trabajadores/restablecer-contrasena/', $notification->toMail($worker)->actionUrl);

            return true;
        });
    }

    public function test_recovery_link_uses_the_configured_origin_instead_of_an_untrusted_host(): void
    {
        Notification::fake();
        $customer = User::factory()->customer()->create();
        $this->withHeader('Host', 'untrusted.example.test')->post(route('clientes.password.email'), ['correo' => $customer->correo]);
        Notification::assertSentTo($customer, ResetPassword::class, function (ResetPassword $notification) use ($customer): bool {
            $url = $notification->toMail($customer)->actionUrl;
            $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/', $url);
            $this->assertStringNotContainsString('untrusted.example.test', $url);

            return true;
        });
    }

    public function test_unknown_addresses_receive_no_message_and_registered_workers_can_request_from_either_portal(): void
    {
        Notification::fake();
        $worker = $this->worker();
        $this->post(route('clientes.password.email'), ['correo' => 'unknown@example.test'])->assertSessionHas('status');
        Notification::assertNothingSent();
        $message = session('status');
        $this->post(route('clientes.password.email'), ['correo' => $worker->correo])->assertSessionHas('status', $message);
        Notification::assertSentTo($worker, ResetPassword::class);
    }

    public function test_valid_token_changes_the_hash_and_is_consumed_once(): void
    {
        $customer = User::factory()->customer()->create();
        $token = Password::broker('users')->createToken($customer);
        $data = $this->resetData($customer, $token);
        $this->post(route('clientes.password.update'), $data)->assertRedirect(route('clientes.login'));
        $this->assertTrue(Hash::check('NuevaClaveSegura123', $customer->fresh()->getAuthPassword()));
        $this->assertSame(2, $customer->fresh()->session_version);
        $this->assertDatabaseHas('recuperacion_contrasena', ['usuario_id' => $customer->id, 'estado' => 'USADO']);
        $this->post(route('clientes.password.update'), $data)->assertSessionHasErrors('correo');
    }

    public function test_expired_and_invalid_tokens_are_rejected(): void
    {
        $customer = User::factory()->customer()->create();
        $token = Password::broker('users')->createToken($customer);
        $originalHash = $customer->getAuthPassword();
        $this->post(route('clientes.password.update'), $this->resetData($customer, 'invalid'))->assertSessionHasErrors('correo');
        $this->travel(61)->minutes();
        $this->post(route('clientes.password.update'), $this->resetData($customer, $token))->assertSessionHasErrors('correo');
        $this->assertSame($originalHash, $customer->fresh()->getAuthPassword());
    }

    public function test_customer_token_cannot_reset_a_worker_or_cross_portals(): void
    {
        $customer = User::factory()->customer()->create();
        $worker = $this->worker();
        $token = Password::broker('users')->createToken($customer);
        $this->post(route('trabajadores.password.update'), $this->resetData($customer, $token))->assertSessionHasErrors('correo');
        $this->post(route('trabajadores.password.update'), $this->resetData($worker, $token))->assertSessionHasErrors('correo');
    }

    public function test_repeated_requests_do_not_send_another_token_within_the_throttle_window(): void
    {
        Notification::fake();
        $customer = User::factory()->customer()->create();
        $this->post(route('clientes.password.email'), ['correo' => $customer->correo]);
        $this->post(route('clientes.password.email'), ['correo' => $customer->correo]);
        Notification::assertSentToTimes($customer, ResetPassword::class, 1);
        $this->assertDatabaseCount('recuperacion_contrasena', 1);
    }

    public function test_a_session_from_before_a_password_change_is_rejected(): void
    {
        $customer = User::factory()->customer()->create();
        $token = Password::broker('users')->createToken($customer);
        $this->post(route('clientes.password.update'), $this->resetData($customer, $token));
        $this->actingAs($customer->fresh())->withSession(['auth_session_version' => 1])
            ->get(route('clientes.inicio'))->assertRedirect(route('clientes.login'));
        $this->assertGuest();
    }

    public function test_authentication_forms_render_without_exposing_password_hashes(): void
    {
        $customer = User::factory()->customer()->create();
        $this->get(route('login'))->assertOk()->assertSee('Acceso de trabajadores');
        $this->get(route('clientes.login'))->assertOk()->assertSee('Acceso de clientes');
        $this->get(route('clientes.register'))->assertOk();
        $this->get(route('clientes.password.request'))->assertOk();
        $this->get(route('clientes.password.reset', ['token' => 'example', 'correo' => $customer->correo]))->assertOk()->assertDontSee($customer->getAuthPassword());
    }
}
