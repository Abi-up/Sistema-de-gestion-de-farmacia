<?php

use App\Models\Permiso;
use App\Models\Rol;
use App\Services\BitacoraService;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('apartados:vencer')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('rbac:sincronizar {--restaurar-matriz : Aplicar exactamente los permisos autorizados definidos en config/rbac.php}', function (): void {
    DB::transaction(function (): void {
        (new RolesPermisosSeeder)->run();
        if ($this->option('restaurar-matriz')) {
            foreach (config('rbac.roles') as $name => $allowed) {
                $rol = Rol::where('nombre', $name)->firstOrFail();
                $rol->permisos()->sync(Permiso::whereIn('nombre', $allowed)->pluck('id'));
            }
        }
        app(BitacoraService::class)->registrar(null, 'SEGURIDAD', 'SINCRONIZAR_RBAC', 'Matriz de permisos sincronizada mediante consola', ['restaurar_matriz' => (bool) $this->option('restaurar-matriz')]);
    });
    $this->info('Permisos sincronizados. No se crearon usuarios ni datos de demostración.');
})->purpose('Sincronizar la matriz RBAC conservando cuentas e historial');
