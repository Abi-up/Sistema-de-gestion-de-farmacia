<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bitacora extends Model
{
    use HasFactory;

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'bitacora';

    /**
     * Atributos asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'usuario_id',
        'fecha_hora',
        'accion',
        'modulo',
        'descripcion',
        'rol_evento', 'registro_tipo', 'registro_id', 'resultado', 'metadatos',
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
            'metadatos' => 'array',
        ];
    }

    /**
     * Usuario que ejecutó la acción auditada.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('La auditoría es inmutable.'));
        static::deleting(fn () => throw new \LogicException('La auditoría no se elimina.'));
    }
}
