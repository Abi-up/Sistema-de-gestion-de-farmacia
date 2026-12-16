<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Configuracion extends Model
{
    protected $table = 'configuraciones';

    protected $primaryKey = 'clave';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['clave', 'valor'];

    /** @return Collection<string, string> */
    public static function contactoPublico(): Collection
    {
        return Schema::hasTable('configuraciones')
            ? static::whereIn('clave', ['nombre_farmacia', 'telefono', 'direccion', 'horario'])->pluck('valor', 'clave')
            : collect();
    }
}
