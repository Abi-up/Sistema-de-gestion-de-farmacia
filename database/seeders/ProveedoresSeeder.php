<?php

namespace Database\Seeders;

use App\Models\Proveedor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class ProveedoresSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Pobla proveedores farmacéuticos ficticios de forma idempotente.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Los proveedores de demostración solo pueden generarse en local o testing.');
        }

        DB::transaction(function (): void {
            /** @var array<int, array{nombre: string, rfc: string, direccion: string, telefono: string, correo: string, activo: bool}> $proveedores */
            $proveedores = [
                [
                    'nombre' => 'Distribuidora Farmacéutica del Centro S.A. de C.V.',
                    'rfc' => 'DFC040518K92',
                    'direccion' => 'Av. Industrias 450, Zona Industrial, Querétaro, Qro.',
                    'telefono' => '4422103344',
                    'correo' => 'pedidos.centro@vitalis.test',
                    'activo' => true,
                ],
                [
                    'nombre' => 'Comercializadora Médica del Bajío S.A. de C.V.',
                    'rfc' => 'CMB110924M41',
                    'direccion' => 'Blvd. Adolfo López Mateos 1120, León, Gto.',
                    'telefono' => '4777158890',
                    'correo' => 'ventas.bajio@vitalis.test',
                    'activo' => true,
                ],
                [
                    'nombre' => 'Mayorista Farmacéutico Nacional S. de R.L.',
                    'rfc' => 'MFN951103P18',
                    'direccion' => 'Calz. Vallejo 1820, Gustavo A. Madero, Ciudad de México',
                    'telefono' => '5553684410',
                    'correo' => 'atencion.nacional@vitalis.test',
                    'activo' => true,
                ],
                [
                    'nombre' => 'Insumos Clínicos y Hospitalarios de Occidente S.A.',
                    'rfc' => 'ICH080715R73',
                    'direccion' => 'Av. Vallarta 3290, Col. Vallarta Poniente, Guadalajara, Jal.',
                    'telefono' => '3336157722',
                    'correo' => 'suministros.occidente@vitalis.test',
                    'activo' => true,
                ],
                [
                    'nombre' => 'Logística Biomédica Integral S.A. de C.V.',
                    'rfc' => 'LBI160229T55',
                    'direccion' => 'Carretera Miguel Alemán Km 14.5, Apodaca, N.L.',
                    'telefono' => '8183862200',
                    'correo' => 'logistica.biomedica@vitalis.test',
                    'activo' => true,
                ],
                [
                    'nombre' => 'Proveedor Regional Suspendido S.A.',
                    'rfc' => 'PRS010101X00',
                    'direccion' => 'Calle Morelos 88, Col. Centro, Puebla, Pue.',
                    'telefono' => '2222321100',
                    'correo' => 'suspendido.regional@vitalis.test',
                    'activo' => false,
                ],
            ];

            foreach ($proveedores as $item) {
                $existing = Proveedor::query()
                    ->where('rfc', $item['rfc'])
                    ->orWhere('correo', $item['correo'])
                    ->first();

                if ($existing instanceof Proveedor) {
                    continue;
                }

                Proveedor::create($item);
            }
        });
    }
}
