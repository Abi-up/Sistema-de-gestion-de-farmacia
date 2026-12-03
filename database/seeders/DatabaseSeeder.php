<?php

namespace Database\Seeders;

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
            $this->call([
                RolesPermisosSeeder::class,
                UsuariosPruebaSeeder::class,
                UsuariosAdicionalesSeeder::class,
                CatalogosSeeder::class,
                ProveedoresSeeder::class,
                MedicamentosSeeder::class,
                ComprasRecepcionesSeeder::class,
                InventarioLotesSeeder::class,
                RecetasSeeder::class,
                VentasSeeder::class,
                DevolucionesSeeder::class,
                BitacoraSeeder::class,
                SeguridadDemoSeeder::class,
            ]);
        });
    }
}
