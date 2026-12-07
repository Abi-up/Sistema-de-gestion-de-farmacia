<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoteEstadoHistorial extends Model
{
    use HasFactory;

    /**
     * Tabla asociada al historial de cambios de estado de lotes.
     *
     * @var string
     */
    protected $table = 'lote_estado_historiales';

    /**
     * Atributos asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'lote_id',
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
     * Lote al que pertenece el registro de historial.
     */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class, 'lote_id');
    }

    /**
     * Usuario responsable del cambio de estado.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
