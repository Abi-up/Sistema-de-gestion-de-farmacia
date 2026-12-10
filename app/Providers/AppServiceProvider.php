<?php

namespace App\Providers;

use App\Models\Configuracion;
use App\Models\User;
use App\Services\PasswordBrokerManager;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->extend('auth.password', fn (mixed $manager, Application $app): PasswordBrokerManager => new PasswordBrokerManager($app));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        view()->composer('layouts.public', function (View $view): void {
            $view->with('datosFarmacia', Schema::hasTable('configuraciones')
                ? Configuracion::pluck('valor', 'clave') : collect());
        });
        Blade::if('permission', fn (string $permission): bool => auth()->user()?->hasPermission($permission) ?? false);

        RateLimiter::for('auth-portal', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('password-portal', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));

        $resetUrl = static function (User $user, string $token): string {
            return rtrim((string) config('app.url'), '/').route($user->tipo_cuenta === User::CLIENTE ? 'clientes.password.reset' : 'trabajadores.password.reset', [
                'token' => $token,
                'correo' => $user->correo,
            ], false);
        };
        ResetPassword::createUrlUsing($resetUrl);

        ResetPassword::toMailUsing(static function (User $user, string $token) use ($resetUrl): MailMessage {
            $url = $resetUrl($user, $token);

            return (new MailMessage)->subject('Restablecer tu contraseña — Vitalis PharmaSys')
                ->greeting('Hola, '.$user->nombre)
                ->line('Recibimos una solicitud para restablecer tu contraseña.')
                ->action('Restablecer contraseña', $url)
                ->line('Este enlace vence en '.config('auth.passwords.users.expire').' minutos y solo puede utilizarse una vez.')
                ->line('Si no solicitaste este cambio, puedes ignorar este mensaje.');
        });
    }
}
