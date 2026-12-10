<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CajaMovimiento extends Model
{
    protected $table = 'caja_movimientos';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Los movimientos de caja no se modifican.'));
        static::deleting(fn () => throw new \LogicException('Los movimientos de caja no se eliminan.'));
    }
}
