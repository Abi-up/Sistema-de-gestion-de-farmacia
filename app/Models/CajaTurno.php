<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CajaTurno extends Model
{
    protected $table = 'caja_turnos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['apertura' => 'datetime', 'cierre' => 'datetime', 'fondo_centavos' => 'integer', 'esperado_centavos' => 'integer', 'contado_centavos' => 'integer'];
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(CajaMovimiento::class);
    }

    public function saldoCentavos(): int
    {
        return $this->fondo_centavos + (int) $this->movimientos()->sum('importe_centavos');
    }
}
