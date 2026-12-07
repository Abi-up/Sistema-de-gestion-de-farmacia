<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Apartado extends Model
{
    use HasFactory;

    public const ESTADO_PENDIENTE = 'PENDIENTE';

    public const ESTADO_EN_PREPARACION = 'EN_PREPARACION';

    public const ESTADO_LISTO_PARA_RECOGER = 'LISTO_PARA_RECOGER';

    /**
     * Conservado por compatibilidad con registros históricos iniciales de Fase 5.
     */
    public const ESTADO_VIGENTE = 'VIGENTE';

    public const ESTADO_CANCELADO = 'CANCELADO';

    public const ESTADO_VENCIDO = 'VENCIDO';

    public const ESTADO_ENTREGADO = 'ENTREGADO';

    public const ESTADOS = [
        self::ESTADO_PENDIENTE,
        self::ESTADO_EN_PREPARACION,
        self::ESTADO_LISTO_PARA_RECOGER,
        self::ESTADO_VIGENTE,
        self::ESTADO_CANCELADO,
        self::ESTADO_VENCIDO,
        self::ESTADO_ENTREGADO,
    ];

    /**
     * Estados activos que mantienen unidades comprometidas mientras no expiren.
     */
    public const ESTADOS_COMPROMETIDOS = [
        self::ESTADO_PENDIENTE,
        self::ESTADO_EN_PREPARACION,
        self::ESTADO_LISTO_PARA_RECOGER,
        self::ESTADO_VIGENTE,
    ];

    /**
     * Estados permitidos para concretar la entrega y venta en caja.
     */
    public const ESTADOS_ENTREGABLES = [
        self::ESTADO_LISTO_PARA_RECOGER,
        self::ESTADO_VIGENTE,
    ];

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'apartados';

    /**
     * Atributos asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'folio',
        'cliente_id',
        'usuario_gestion_id',
        'preparacion_usuario_id',
        'listo_usuario_id',
        'cancelacion_usuario_id',
        'venta_id',
        'estado',
        'fecha_apartado',
        'fecha_vencimiento',
        'fecha_inicio_preparacion',
        'fecha_listo',
        'fecha_entrega',
        'fecha_cancelacion',
        'motivo_cancelacion',
        'observaciones',
        'politica_precio_aplicada',
        'total_estimado',
        'token_operacion',
    ];

    /**
     * Atributos casteados.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_apartado' => 'datetime',
            'fecha_vencimiento' => 'datetime',
            'fecha_inicio_preparacion' => 'datetime',
            'fecha_listo' => 'datetime',
            'fecha_entrega' => 'datetime',
            'fecha_cancelacion' => 'datetime',
            'total_estimado' => 'decimal:2',
        ];
    }

    /**
     * Scope de apartados activos que actualmente comprometen inventario disponible.
     */
    public function scopeActivosVigentemente(Builder $query): Builder
    {
        return $query->whereIn('estado', self::ESTADOS_COMPROMETIDOS)
            ->where('fecha_vencimiento', '>', now());
    }

    /**
     * Cliente propietario del apartado.
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    /**
     * Último trabajador que gestionó o entregó el apartado.
     */
    public function usuarioGestion(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_gestion_id');
    }

    /**
     * Trabajador responsable de iniciar la preparación del apartado.
     */
    public function preparacionUsuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preparacion_usuario_id');
    }

    /**
     * Trabajador responsable de marcar el apartado como listo para recoger.
     */
    public function listoUsuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'listo_usuario_id');
    }

    /**
     * Usuario que canceló administrativamente el apartado.
     */
    public function cancelacionUsuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelacion_usuario_id');
    }

    /**
     * Venta registrada al entregar el apartado en farmacia.
     */
    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    /**
     * Renglones de medicamentos solicitados en el apartado.
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleApartado::class, 'apartado_id');
    }

    /**
     * Historial de cambios de estado del apartado.
     */
    public function estadoHistoriales(): HasMany
    {
        return $this->hasMany(ApartadoEstadoHistorial::class, 'apartado_id');
    }

    public function estaVigente(): bool
    {
        return in_array($this->estado, self::ESTADOS_COMPROMETIDOS, true)
            && $this->fecha_vencimiento !== null
            && $this->fecha_vencimiento->greaterThan(now());
    }

    public function puedeIniciarPreparacion(): bool
    {
        return in_array($this->estado, [self::ESTADO_PENDIENTE, self::ESTADO_VIGENTE], true)
            && $this->fecha_vencimiento !== null
            && $this->fecha_vencimiento->greaterThan(now());
    }

    public function puedeMarcarseListo(): bool
    {
        return $this->estado === self::ESTADO_EN_PREPARACION
            && $this->fecha_vencimiento !== null
            && $this->fecha_vencimiento->greaterThan(now());
    }

    public function puedeEntregarse(): bool
    {
        return in_array($this->estado, self::ESTADOS_ENTREGABLES, true)
            && $this->venta_id === null
            && $this->fecha_vencimiento !== null
            && $this->fecha_vencimiento->greaterThan(now());
    }

    public function requiereReceta(): bool
    {
        return $this->detalles->contains(fn (DetalleApartado $detalle): bool => (bool) $detalle->requiere_receta);
    }
}
