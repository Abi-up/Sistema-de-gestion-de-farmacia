<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleApartado extends Model
{
    use HasFactory;

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'detalles_apartado';

    /**
     * Atributos asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'apartado_id',
        'medicamento_id',
        'cantidad',
        'precio_unitario_referencia',
        'subtotal_referencia',
        'requiere_receta',
    ];

    /**
     * Atributos casteados.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio_unitario_referencia' => 'decimal:2',
            'subtotal_referencia' => 'decimal:2',
            'requiere_receta' => 'boolean',
        ];
    }

    /**
     * Apartado cabecera al que pertenece el detalle.
     */
    public function apartado(): BelongsTo
    {
        return $this->belongsTo(Apartado::class, 'apartado_id');
    }

    /**
     * Medicamento reservado en este renglón.
     */
    public function medicamento(): BelongsTo
    {
        return $this->belongsTo(Medicamento::class, 'medicamento_id');
    }
}
