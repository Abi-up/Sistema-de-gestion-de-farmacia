<?php

namespace Database\Seeders;

use App\Models\RecuperacionContrasena;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

class SeguridadDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Registra historial demostrativo no usable en recuperacion_contrasena para pruebas administrativas.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Los registros de seguridad de demostración solo pueden generarse en local o testing.');
        }

        $baseHoy = Carbon::today();

        DB::transaction(function () use ($baseHoy): void {
            $this->call(UsuariosAdicionalesSeeder::class);

            $trabajador = User::where('usuario', 'cajero_laura')->first();
            $cliente = User::where('usuario', 'cli_andrea')->first();

            if ($trabajador instanceof User && ! RecuperacionContrasena::where('usuario_id', $trabajador->id)->where('estado', 'USADO')->exists()) {
                RecuperacionContrasena::create([
                    'usuario_id' => $trabajador->id,
                    'token_hash' => Hash::make('demo-token-usado-2026'),
                    'fecha_solicitud' => $baseHoy->copy()->subDays(15)->setTime(10, 0),
                    'fecha_expiracion' => $baseHoy->copy()->subDays(15)->setTime(11, 0),
                    'fecha_uso' => $baseHoy->copy()->subDays(15)->setTime(10, 12),
                    'estado' => 'USADO',
                ]);
            }

            if ($cliente instanceof User && ! RecuperacionContrasena::where('usuario_id', $cliente->id)->where('estado', 'EXPIRADO')->exists()) {
                RecuperacionContrasena::create([
                    'usuario_id' => $cliente->id,
                    'token_hash' => Hash::make('demo-token-expirado-2026'),
                    'fecha_solicitud' => $baseHoy->copy()->subDays(7)->setTime(16, 0),
                    'fecha_expiracion' => $baseHoy->copy()->subDays(7)->setTime(17, 0),
                    'fecha_uso' => null,
                    'estado' => 'EXPIRADO',
                ]);
            }
        });
    }
}
