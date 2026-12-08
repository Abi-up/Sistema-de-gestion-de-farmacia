<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lote extends Model
{
    use HasFactory;

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'lotes';

    /**
     * Atributos asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'medicamento_id',
        'detalle_recepcion_id',
        'numero_lote',
        'fecha_fabricacion',
        'fecha_caducidad',
        'costo_adquisicion',
        'fecha_recepcion',
        'cantidad_inicial',
        'cantidad_disponible',
        'estado',
        'observaciones',
        'motivo_cuarentena',
        'fecha_cuarentena',
        'cuarentena_usuario_id',
        'observaciones_cuarentena',
    ];

    /**
     * Atributos casteados.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_fabricacion' => 'date',
            'fecha_caducidad' => 'date',
            'fecha_recepcion' => 'date',
            'fecha_cuarentena' => 'datetime',
            'costo_adquisicion' => 'decimal:2',
            'cantidad_inicial' => 'integer',
            'cantidad_disponible' => 'integer',
        ];
    }

    public function scopeVendibles(Builder $query): Builder
    {
        return $query->whereIn('estado', ['DISPONIBLE', 'POR_CADUCAR'])
            ->whereDate('fecha_caducidad', '>', today()->toDateString())
            ->where('cantidad_disponible', '>', 0);
    }

    /**
     * Medicamento al que pertenece el lote.
     */
    public function medicamento(): BelongsTo
    {
        return $this->belongsTo(Medicamento::class, 'medicamento_id');
    }

    /**
     * Recepción física de compra que originó este lote (anulable si es inventario inicial).
     */
    public function detalleRecepcion(): BelongsTo
    {
        return $this->belongsTo(DetalleRecepcion::class, 'detalle_recepcion_id');
    }

    /**
     * Dispensaciones o asignaciones de unidades de este lote en ventas.
     */
    public function ventasLotes(): HasMany
    {
        return $this->hasMany(VentaLote::class, 'lote_id');
    }

    /**
     * Historial de movimientos de stock (entradas, salidas, ajustes) de este lote.
     */
    public function movimientosInventario(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'lote_id');
    }

    /**
     * Usuario responsable del último ingreso a cuarentena.
     */
    public function cuarentenaUsuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cuarentena_usuario_id');
    }

    /**
     * Historial de cambios de estado y movimientos administrativos de cuarentena.
     */
    public function estadoHistoriales(): HasMany
    {
        return $this->hasMany(LoteEstadoHistorial::class, 'lote_id');
    }
}
