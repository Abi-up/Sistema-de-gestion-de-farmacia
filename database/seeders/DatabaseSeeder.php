<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Laboratorio;
use App\Models\Lote;
use App\Models\Marca;
use App\Models\Medicamento;
use App\Models\Presentacion;
use App\Models\Proveedor;
use App\Models\Rol;
use App\Models\User;
use App\Services\InventarioService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Prepara datos ficticios repetibles únicamente en desarrollo y pruebas.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Los datos de demostración solo pueden generarse en local o testing.');
        }

        DB::transaction(function (): void {
            $this->call(RolesPermisosSeeder::class);
            $administrator = $this->seedUsers();
            $this->seedInventory($administrator);
        });
    }

    protected function seedUsers(): User
    {
        $administrator = null;

        /** @var array<int, array{usuario: string, nombre: string, rol: string}> $accounts */
        $accounts = [
            ['usuario' => 'demo_admin', 'nombre' => 'Administrador', 'rol' => 'Administrador'],
            ['usuario' => 'demo_inventario', 'nombre' => 'Inventario', 'rol' => 'Encargado de inventario'],
            ['usuario' => 'demo_cajero', 'nombre' => 'Cajero', 'rol' => 'Cajero'],
        ];

        foreach ($accounts as $account) {
            $email = $account['usuario'].'@vitalis.test';
            $user = User::firstOrCreate(
                ['usuario' => $account['usuario']],
                User::factory()->raw([
                    'nombre' => $account['nombre'],
                    'apellidos' => 'Demostración',
                    'correo' => $email,
                    'telefono' => null,
                ]),
            );

            if ($user->correo !== $email) {
                throw new LogicException('Un identificador de demostración ya pertenece a otro usuario.');
            }

            $role = Rol::firstOrCreate(['nombre' => $account['rol']], ['activo' => true]);
            $user->roles()->syncWithoutDetaching([$role->id]);

            if ($account['usuario'] === 'demo_admin') {
                $administrator = $user;
            }
        }

        if (! $administrator instanceof User) {
            throw new LogicException('No se pudo preparar el usuario de demostración.');
        }

        return $administrator;
    }

    protected function seedInventory(User $administrator): void
    {
        $category = Categoria::firstOrCreate(['nombre' => 'Categoría de demostración']);
        $presentation = Presentacion::firstOrCreate(['nombre' => 'Presentación de demostración']);
        $brand = Marca::firstOrCreate(['nombre' => 'Marca de demostración']);
        $laboratory = Laboratorio::firstOrCreate(['nombre' => 'Laboratorio de demostración']);

        Proveedor::firstOrCreate(
            ['correo' => 'proveedor@vitalis.test'],
            ['nombre' => 'Proveedor de demostración', 'activo' => true],
        );

        /** @var array<int, array{codigo: string, nombre: string, receta: bool, cantidad: int, dias: int}> $products */
        $products = [
            ['codigo' => 'DEMO-001', 'nombre' => 'Medicamento de demostración A', 'receta' => false, 'cantidad' => 100, 'dias' => 365],
            ['codigo' => 'DEMO-002', 'nombre' => 'Medicamento de demostración B', 'receta' => true, 'cantidad' => 25, 'dias' => 15],
        ];

        foreach ($products as $product) {
            $medication = Medicamento::firstOrCreate(['codigo_barras' => $product['codigo']], [
                'categoria_id' => $category->id,
                'presentacion_id' => $presentation->id,
                'marca_id' => $brand->id,
                'laboratorio_id' => $laboratory->id,
                'nombre' => $product['nombre'],
                'requiere_receta' => $product['receta'],
                'activo' => true,
            ]);

            $lot = Lote::firstOrCreate([
                'medicamento_id' => $medication->id,
                'numero_lote' => $product['codigo'].'-INICIAL',
            ], [
                'fecha_fabricacion' => today()->subMonth()->toDateString(),
                'fecha_caducidad' => today()->addDays($product['dias'])->toDateString(),
                'cantidad_inicial' => $product['cantidad'],
                'cantidad_disponible' => 0,
                'estado' => 'DISPONIBLE',
            ]);

            if ($lot->wasRecentlyCreated) {
                app(InventarioService::class)->registrarMovimiento(
                    $lot,
                    $administrator,
                    'ENTRADA',
                    $product['cantidad'],
                    'Inventario inicial de demostración',
                );
            }
        }
    }
}
