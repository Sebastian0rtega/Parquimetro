<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Operadores extends Model
{
    protected $table = 'operadores';

    protected $fillable = [
        'Rut',
        'nombre',
        'estado',
    ];

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimientos::class, 'operador_id');
    }
}
