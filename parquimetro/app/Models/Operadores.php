<?php

namespace App\Models;

use App\Support\ChileanRut;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Operadores extends Model
{
    protected $table = 'operadores';

    protected $hidden = [
        'rut_normalizado',
    ];

    protected $fillable = [
        'Rut',
        'nombre',
        'estado',
    ];

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimientos::class, 'operador_id');
    }

    protected static function booted(): void
    {
        static::saving(function (Operadores $operador): void {
            if (is_string($operador->Rut)) {
                $operador->rut_normalizado = ChileanRut::normalize($operador->Rut);
            }
        });
    }
}
