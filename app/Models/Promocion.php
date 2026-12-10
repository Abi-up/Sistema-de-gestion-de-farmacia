<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Promocion extends Model
{
    protected $table = 'promociones';

    protected $fillable = ['titulo', 'descripcion', 'desde', 'hasta', 'activo'];

    protected function casts(): array
    {
        return ['desde' => 'date', 'hasta' => 'date', 'activo' => 'boolean'];
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('activo', true)->whereDate('desde', '<=', today())->whereDate('hasta', '>=', today());
    }
}
