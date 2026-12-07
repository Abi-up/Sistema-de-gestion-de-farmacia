<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApartadoEstadoHistorial extends Model
{
    use HasFactory;

    /**
     * Tabla asociada al historial de estados de apartados.
     *
     * @var string
     */
    protected $table = 'apartado_estado_historiales';

    /**
     * Atributos asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'apartado_id',
        'usuario_id',
        'estado_anterior',
        'estado_nuevo',
        'accion',
        'motivo',
        'observaciones',
        'fecha_hora',
    ];

    /**
     * Atributos casteados.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
        ];
    }

    /**
     * Apartado al que pertenece el evento de historial.
     */
    public function apartado(): BelongsTo
    {
        return $this->belongsTo(Apartado::class, 'apartado_id');
    }

    /**
     * Usuario responsable del cambio de estado (o null si fue vencimiento automático).
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
