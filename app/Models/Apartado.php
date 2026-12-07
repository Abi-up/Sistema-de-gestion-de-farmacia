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

    public const ESTADO_VIGENTE = 'VIGENTE';

    public const ESTADO_CANCELADO = 'CANCELADO';

    public const ESTADO_VENCIDO = 'VENCIDO';

    public const ESTADO_ENTREGADO = 'ENTREGADO';

    public const ESTADOS = [
        self::ESTADO_VIGENTE,
        self::ESTADO_CANCELADO,
        self::ESTADO_VENCIDO,
        self::ESTADO_ENTREGADO,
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
        'venta_id',
        'estado',
        'fecha_apartado',
        'fecha_vencimiento',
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
            'fecha_entrega' => 'datetime',
            'fecha_cancelacion' => 'datetime',
            'total_estimado' => 'decimal:2',
        ];
    }

    /**
     * Scope de apartados que actualmente comprometen inventario disponible.
     */
    public function scopeActivosVigentemente(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_VIGENTE)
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
     * Trabajador que gestionó, canceló o entregó el apartado.
     */
    public function usuarioGestion(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_gestion_id');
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
        return $this->estado === self::ESTADO_VIGENTE
            && $this->fecha_vencimiento !== null
            && $this->fecha_vencimiento->greaterThan(now());
    }

    public function requiereReceta(): bool
    {
        return $this->detalles->contains(fn (DetalleApartado $detalle): bool => (bool) $detalle->requiere_receta);
    }
}
