<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicamento extends Model
{
    use HasFactory;

    public static function firmaCarrito(int $medicamentoId, int $usuarioId, string $operacion): string
    {
        return hash_hmac('sha256', $operacion.'|'.$usuarioId.'|'.$medicamentoId, (string) config('app.key'));
    }

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'medicamentos';

    /**
     * Atributos asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'categoria_id',
        'presentacion_id',
        'marca_id',
        'laboratorio_id',
        'nombre',
        'principio_activo',
        'descripcion',
        'precio_venta',
        'formula',
        'codigo_barras',
        'requiere_receta',
        'activo',
    ];

    /**
     * Atributos casteados.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requiere_receta' => 'boolean',
            'activo' => 'boolean',
            'precio_venta' => 'decimal:2',
        ];
    }

    /**
     * Categoría terapéutica a la que pertenece el medicamento.
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    /**
     * Presentación farmacéutica del medicamento.
     */
    public function presentacion(): BelongsTo
    {
        return $this->belongsTo(Presentacion::class, 'presentacion_id');
    }

    /**
     * Marca comercial del medicamento.
     */
    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class, 'marca_id');
    }

    /**
     * Laboratorio fabricante del medicamento.
     */
    public function laboratorio(): BelongsTo
    {
        return $this->belongsTo(Laboratorio::class, 'laboratorio_id');
    }

    /**
     * Lotes físicos registrados para este medicamento.
     */
    public function lotes(): HasMany
    {
        return $this->hasMany(Lote::class, 'medicamento_id');
    }

    /**
     * Detalles de prescripción médica asociados.
     */
    public function detallesReceta(): HasMany
    {
        return $this->hasMany(DetalleReceta::class, 'medicamento_id');
    }

    /**
     * Renglones de compras en los que se ha ordenado el medicamento.
     */
    public function detallesCompra(): HasMany
    {
        return $this->hasMany(DetalleCompra::class, 'medicamento_id');
    }

    /**
     * Renglones de ventas donde se ha despachado el medicamento.
     */
    public function detallesVenta(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'medicamento_id');
    }

    /**
     * Renglones de apartados donde se ha reservado el medicamento.
     */
    public function detallesApartado(): HasMany
    {
        return $this->hasMany(DetalleApartado::class, 'medicamento_id');
    }

    public function scopeBuscar(Builder $query, ?string $search): Builder
    {
        if ($search === null || trim($search) === '') {
            return $query;
        }

        return $query->where(function (Builder $nested) use ($search): void {
            $nested->where('nombre', 'like', '%'.$search.'%')
                ->orWhere('codigo_barras', 'like', '%'.$search.'%')
                ->orWhere('principio_activo', 'like', '%'.$search.'%')
                ->orWhere('formula', 'like', '%'.$search.'%');
        });
    }

    public function scopeConStockDisponible(Builder $query): Builder
    {
        return $query->withSum(['lotes as stock_disponible' => fn (Builder $lots): Builder => $lots->vendibles()], 'cantidad_disponible');
    }

    public function scopePublicables(Builder $query): Builder
    {
        $query->where('medicamentos.activo', true);

        foreach (['categoria', 'marca', 'laboratorio', 'presentacion'] as $relation) {
            $query->whereHas($relation, fn (Builder $catalog): Builder => $catalog->where('activo', true));
        }

        return $query->whereHas('lotes', fn (Builder $lots): Builder => $lots->vendibles());
    }
}
