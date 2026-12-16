<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AceptacionPrivacidad extends Model
{
    protected $table = 'aceptaciones_privacidad';

    public $timestamps = false;

    protected $fillable = ['usuario_id', 'version', 'huella_aviso', 'aceptado_en'];

    protected function casts(): array
    {
        return ['aceptado_en' => 'immutable_datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('La aceptación registrada no puede modificarse.'));
        static::deleting(fn () => throw new \LogicException('La aceptación registrada no puede eliminarse.'));
    }
}
