<?php

namespace Tests;

use App\Models\Rol;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class PortalTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisosSeeder::class);
    }

    protected function worker(string $role = 'Cajero'): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Rol::where('nombre', $role)->firstOrFail());
        if ($role === 'Cajero') {
            \App\Models\CajaTurno::create(['usuario_id' => $user->id, 'apertura' => now(), 'fondo_centavos' => 100000]);
        }

        return $user;
    }
}
