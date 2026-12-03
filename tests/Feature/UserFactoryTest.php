<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_creates_valid_users_with_unique_identifiers(): void
    {
        $users = User::factory()->count(3)->create();

        $this->assertDatabaseCount('usuarios', 3);
        $this->assertCount(3, $users->pluck('usuario')->unique());
        $this->assertCount(3, $users->pluck('correo')->unique());

        foreach ($users as $user) {
            $this->assertNotEmpty($user->nombre);
            $this->assertNotEmpty($user->apellidos);
            $this->assertSame('ACTIVO', $user->estado);
            $this->assertTrue(Hash::check('password', $user->getAuthPassword()));
            $this->assertArrayNotHasKey('contrasena_hash', $user->toArray());
        }
    }

    public function test_factory_can_create_an_inactive_user(): void
    {
        $user = User::factory()->inactive()->create();

        $this->assertSame('INACTIVO', $user->fresh()->estado);
    }

    public function test_password_rehash_updates_the_actual_password_column(): void
    {
        $user = User::factory()->create();
        $originalHash = $user->getAuthPassword();
        $provider = new EloquentUserProvider(app('hash'), User::class);

        $provider->rehashPasswordIfRequired($user, ['password' => 'password'], force: true);

        $user->refresh();

        $this->assertSame('contrasena_hash', $user->getAuthPasswordName());
        $this->assertNotSame($originalHash, $user->getAuthPassword());
        $this->assertTrue($provider->validateCredentials($user, ['password' => 'password']));
    }
}
