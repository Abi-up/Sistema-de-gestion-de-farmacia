<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;

class User extends Authenticatable
{
    public const TRABAJADOR = 'TRABAJADOR';

    public const CLIENTE = 'CLIENTE';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Tabla asociada al modelo en la base de datos.
     */
    protected $table = 'usuarios';

    /** @var array<string, mixed> */
    protected $attributes = [
        'tipo_cuenta' => self::TRABAJADOR,
        'session_version' => 1,
        'privacidad_pendiente' => false,
    ];

    /**
     * Los atributos que son asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nombre',
        'apellidos',
        'correo',
        'telefono',
        'usuario',
        'contrasena_hash',
        'estado',
    ];

    /**
     * Los atributos que deben ocultarse para la serialización.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'contrasena_hash',
        'remember_token',
        'session_version',
        'privacidad_pendiente',
    ];

    /**
     * Columna que Laravel debe utilizar al validar y actualizar la contraseña.
     */
    public function getAuthPasswordName(): string
    {
        return 'contrasena_hash';
    }

    /**
     * Obtiene la contraseña para la autenticación de Laravel.
     */
    public function getAuthPassword(): string
    {
        return (string) $this->getAttribute($this->getAuthPasswordName());
    }

    /**
     * Atributos casteados.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contrasena_hash' => 'hashed',
            'session_version' => 'integer',
            'privacidad_pendiente' => 'boolean',
        ];
    }

    /**
     * Roles asignados al usuario.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'usuario_rol', 'usuario_id', 'rol_id')
            ->withTimestamps();
    }

    /**
     * Registros de bitácora generados por el usuario.
     */
    public function bitacoras(): HasMany
    {
        return $this->hasMany(Bitacora::class, 'usuario_id');
    }

    public function aceptacionesPrivacidad(): HasMany
    {
        return $this->hasMany(AceptacionPrivacidad::class, 'usuario_id');
    }

    /**
     * Solicitudes de recuperación de contraseña del usuario.
     */
    public function recuperacionesContrasena(): HasMany
    {
        return $this->hasMany(RecuperacionContrasena::class, 'usuario_id');
    }

    /**
     * Compras u órdenes registradas por el usuario.
     */
    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'usuario_id');
    }

    /**
     * Recepciones de mercancía gestionadas por el usuario.
     */
    public function recepciones(): HasMany
    {
        return $this->hasMany(Recepcion::class, 'usuario_id');
    }

    /**
     * Ventas concretadas por el usuario/cajero.
     */
    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'usuario_id');
    }

    /**
     * Devoluciones autorizadas o procesadas por el usuario.
     */
    public function devoluciones(): HasMany
    {
        return $this->hasMany(Devolucion::class, 'usuario_id');
    }

    /**
     * Movimientos de almacén/inventario registrados por el usuario.
     */
    public function movimientosInventario(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'usuario_id');
    }

    /**
     * Apartados solicitados por el usuario cuando opera como cliente.
     */
    public function apartados(): HasMany
    {
        return $this->hasMany(Apartado::class, 'cliente_id');
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    public function routeNotificationForMail(?Notification $notification = null): string
    {
        return $this->correo;
    }

    public function hasRole(string $role): bool
    {
        return $this->tipo_cuenta === self::TRABAJADOR
            && $this->estado === 'ACTIVO'
            && $this->roles()->where('activo', true)->where('nombre', $role)->exists();
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->tipo_cuenta !== self::TRABAJADOR || $this->estado !== 'ACTIVO') {
            return false;
        }

        return in_array($permission, $this->effectivePermissions(), true);
    }

    /** @return array<int, string> */
    public function effectivePermissions(): array
    {
        if ($this->tipo_cuenta !== self::TRABAJADOR || $this->estado !== 'ACTIVO') {
            return [];
        }

        $roles = $this->roles()->where('activo', true)->with('permisos')->get();
        if ($roles->contains('nombre', 'Administrador')) {
            $roles = $roles->where('nombre', 'Administrador');
        }

        return $roles->flatMap(fn (Rol $role) => $role->permisos->pluck('nombre')
            ->intersect(config('rbac.roles.'.$role->nombre, [])))
            ->unique()->sort()->values()->all();
    }
}
