<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

class UsuariosPruebaSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Definición de las cuatro cuentas de prueba por tipo de usuario y rol.
     *
     * @return array<int, array{
     *     usuario: string,
     *     correo: string,
     *     nombre: string,
     *     apellidos: string,
     *     tipo_cuenta: string,
     *     rol: ?string,
     *     password: string,
     * }>
     */
    public static function accounts(): array
    {
        return [
            [
                'usuario' => 'demo_admin',
                'correo' => 'demo_admin@vitalis.test',
                'nombre' => 'Administrador',
                'apellidos' => 'Demostración',
                'tipo_cuenta' => User::TRABAJADOR,
                'rol' => 'Administrador',
                'password' => 'VitalisAdmin2026',
            ],
            [
                'usuario' => 'demo_cajero',
                'correo' => 'demo_cajero@vitalis.test',
                'nombre' => 'Cajero',
                'apellidos' => 'Demostración',
                'tipo_cuenta' => User::TRABAJADOR,
                'rol' => 'Cajero',
                'password' => 'VitalisCajero2026',
            ],
            [
                'usuario' => 'demo_inventario',
                'correo' => 'demo_inventario@vitalis.test',
                'nombre' => 'Almacén',
                'apellidos' => 'Demostración',
                'tipo_cuenta' => User::TRABAJADOR,
                'rol' => 'Encargado de inventario',
                'password' => 'VitalisAlmacen2026',
            ],
            [
                'usuario' => 'demo_cliente',
                'correo' => 'demo_cliente@vitalis.test',
                'nombre' => 'Cliente',
                'apellidos' => 'Demostración',
                'tipo_cuenta' => User::CLIENTE,
                'rol' => null,
                'password' => 'VitalisCliente2026',
            ],
        ];
    }

    /**
     * Registra de forma idempotente las cuentas de prueba únicamente en local o testing.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Los usuarios de prueba solo pueden generarse en local o testing.');
        }

        DB::transaction(function (): void {
            $this->call(RolesPermisosSeeder::class);

            foreach (self::accounts() as $account) {
                $this->seedAccount($account);
            }
        });
    }

    /**
     * @param array{
     *     usuario: string,
     *     correo: string,
     *     nombre: string,
     *     apellidos: string,
     *     tipo_cuenta: string,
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
            if (
                $existing->usuario !== $account['usuario']
                || $existing->correo !== $account['correo']
                || $existing->tipo_cuenta !== $account['tipo_cuenta']
            ) {
                throw new LogicException('Un identificador de demostración ya pertenece a otro usuario.');
            }

            if ($account['rol'] !== null && $existing->roles()->doesntExist()) {
                $this->assignRole($existing, $account['rol']);
            }

            return;
        }

        $user = new User([
            'nombre' => $account['nombre'],
            'apellidos' => $account['apellidos'],
            'correo' => $account['correo'],
            'telefono' => null,
            'usuario' => $account['usuario'],
            'contrasena_hash' => Hash::make($account['password']),
            'estado' => 'ACTIVO',
        ]);
        $user->forceFill([
            'tipo_cuenta' => $account['tipo_cuenta'],
            'session_version' => 1,
        ])->save();

        if ($account['rol'] !== null) {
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
