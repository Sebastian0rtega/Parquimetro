<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Clientes extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'rut',
        'nombre',
        'telefono',
        'correo',
        'estado',
    ];

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculos::class, 'cliente_id');
    }
}
