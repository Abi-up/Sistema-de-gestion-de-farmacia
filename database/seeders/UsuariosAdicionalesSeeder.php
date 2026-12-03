<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

class UsuariosAdicionalesSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Definición de trabajadores y clientes adicionales para pruebas de operación y filtros.
     *
     * @return array<int, array{
     *     usuario: string,
     *     correo: string,
     *     nombre: string,
     *     apellidos: string,
     *     telefono: string,
     *     tipo_cuenta: string,
     *     estado: string,
     *     rol: ?string,
     *     password: string,
     * }>
     */
    public static function accounts(): array
    {
        return [
            [
                'usuario' => 'cajero_laura',
                'correo' => 'laura.martinez@vitalis.test',
                'nombre' => 'Laura',
                'apellidos' => 'Martínez Gómez',
                'telefono' => '5511223344',
                'tipo_cuenta' => User::TRABAJADOR,
                'estado' => 'ACTIVO',
                'rol' => 'Cajero',
                'password' => 'VitalisCajero2026!',
            ],
            [
                'usuario' => 'cajero_carlos',
                'correo' => 'carlos.ramirez@vitalis.test',
                'nombre' => 'Carlos',
                'apellidos' => 'Ramírez Soto',
                'telefono' => '5511223345',
                'tipo_cuenta' => User::TRABAJADOR,
                'estado' => 'ACTIVO',
                'rol' => 'Cajero',
                'password' => 'VitalisCajero2026!',
            ],
            [
                'usuario' => 'almacen_sofia',
                'correo' => 'sofia.hernandez@vitalis.test',
                'nombre' => 'Sofía',
                'apellidos' => 'Hernández Ruiz',
                'telefono' => '5511223346',
                'tipo_cuenta' => User::TRABAJADOR,
                'estado' => 'ACTIVO',
                'rol' => 'Encargado de inventario',
                'password' => 'VitalisAlmacen2026!',
            ],
            [
                'usuario' => 'cajero_inactivo',
                'correo' => 'miguel.torres@vitalis.test',
                'nombre' => 'Miguel Ángel',
                'apellidos' => 'Torres Vega',
                'telefono' => '5511223347',
                'tipo_cuenta' => User::TRABAJADOR,
                'estado' => 'INACTIVO',
                'rol' => 'Cajero',
                'password' => 'VitalisInactivo2026!',
            ],
            [
                'usuario' => 'cli_andrea',
                'correo' => 'andrea.lopez@vitalis.test',
                'nombre' => 'Andrea',
                'apellidos' => 'López Mendoza',
                'telefono' => '5520010001',
                'tipo_cuenta' => User::CLIENTE,
                'estado' => 'ACTIVO',
                'rol' => null,
                'password' => 'VitalisCliente2026!',
            ],
            [
                'usuario' => 'cli_roberto',
                'correo' => 'roberto.sanchez@vitalis.test',
                'nombre' => 'Roberto',
                'apellidos' => 'Sánchez Navarro',
                'telefono' => '5520010002',
                'tipo_cuenta' => User::CLIENTE,
                'estado' => 'ACTIVO',
                'rol' => null,
                'password' => 'VitalisCliente2026!',
            ],
            [
                'usuario' => 'cli_valeria',
                'correo' => 'valeria.castro@vitalis.test',
                'nombre' => 'Valeria',
                'apellidos' => 'Castro Jiménez',
                'telefono' => '5520010003',
                'tipo_cuenta' => User::CLIENTE,
                'estado' => 'ACTIVO',
                'rol' => null,
                'password' => 'VitalisCliente2026!',
            ],
            [
                'usuario' => 'cli_fernando',
                'correo' => 'fernando.ortiz@vitalis.test',
                'nombre' => 'Fernando',
                'apellidos' => 'Ortiz Morales',
                'telefono' => '5520010004',
                'tipo_cuenta' => User::CLIENTE,
                'estado' => 'ACTIVO',
                'rol' => null,
                'password' => 'VitalisCliente2026!',
            ],
            [
                'usuario' => 'cli_patricia',
                'correo' => 'patricia.dominguez@vitalis.test',
                'nombre' => 'Patricia',
                'apellidos' => 'Domínguez Flores',
                'telefono' => '5520010005',
                'tipo_cuenta' => User::CLIENTE,
                'estado' => 'ACTIVO',
                'rol' => null,
                'password' => 'VitalisCliente2026!',
            ],
            [
                'usuario' => 'cli_eduardo',
                'correo' => 'eduardo.herrera@vitalis.test',
                'nombre' => 'Eduardo',
                'apellidos' => 'Herrera Paredes',
                'telefono' => '5520010006',
                'tipo_cuenta' => User::CLIENTE,
                'estado' => 'INACTIVO',
                'rol' => null,
                'password' => 'VitalisCliente2026!',
            ],
        ];
    }

    /**
     * Registra trabajadores adicionales y clientes de prueba de forma idempotente.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Los usuarios adicionales de demostración solo pueden generarse en local o testing.');
        }

        DB::transaction(function (): void {
            $this->call([
                RolesPermisosSeeder::class,
                UsuariosPruebaSeeder::class,
            ]);

            foreach (self::accounts() as $account) {
                $this->seedAccount($account);
            }
        });
    }

    /**
     * Crea una cuenta adicional si aún no existe, preservando registros existentes.
     *
     * @param array{
     *     usuario: string,
     *     correo: string,
     *     nombre: string,
     *     apellidos: string,
     *     telefono: string,
     *     tipo_cuenta: string,
     *     estado: string,
     *     rol: ?string,
     *     password: string,
     * } $account
     */
    protected function seedAccount(array $account): void
    {
        $existing = User::query()
            ->where('usuario', $account['usuario'])
            ->orWhere('correo', $account['correo'])
            ->first();

        if ($existing instanceof User) {
            if ($account['rol'] !== null && $existing->tipo_cuenta === User::TRABAJADOR && $existing->roles()->doesntExist()) {
                $this->assignRole($existing, $account['rol']);
            }

            return;
        }

        $user = new User([
            'nombre' => $account['nombre'],
            'apellidos' => $account['apellidos'],
            'correo' => $account['correo'],
            'telefono' => $account['telefono'],
            'usuario' => $account['usuario'],
            'contrasena_hash' => Hash::make($account['password']),
            'estado' => $account['estado'],
        ]);

        $user->forceFill([
            'tipo_cuenta' => $account['tipo_cuenta'],
            'session_version' => 1,
        ])->save();

        if ($account['rol'] !== null && $account['tipo_cuenta'] === User::TRABAJADOR) {
            $this->assignRole($user, $account['rol']);
        }
    }

    protected function assignRole(User $user, string $roleName): void
    {
        $role = Rol::query()
            ->where('nombre', $roleName)
            ->where('activo', true)
            ->firstOrFail();

        $user->roles()->syncWithoutDetaching([$role->id]);
    }
}
