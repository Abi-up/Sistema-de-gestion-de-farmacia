<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'correo' => fake()->unique()->safeEmail(),
            'telefono' => fake()->numerify('##########'),
            'usuario' => fake()->unique()->bothify('usuario_????_########'),
            'contrasena_hash' => static::$password ??= Hash::make('password'),
            'estado' => 'ACTIVO',
            'tipo_cuenta' => User::TRABAJADOR,
            'session_version' => 1,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Genera un usuario inactivo sin inventar columnas de verificación de correo.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => 'INACTIVO',
        ]);
    }

    public function customer(): static
    {
        return $this->state(fn (array $attributes): array => ['tipo_cuenta' => User::CLIENTE]);
    }
}
