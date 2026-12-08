<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehiculos extends Model
{
    protected $table = 'vehiculos';

    protected $fillable = [
        'cliente_id',
        'patente',
        'tipo_vehiculo',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Clientes::class, 'cliente_id');
    }

    public function estacionamientos(): HasMany
    {
        return $this->hasMany(Estacionamientos::class, 'vehiculo_id');
    }
}
