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
        'estado',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Clientes::class, 'cliente_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimientos::class, 'vehiculo_id');
    }
}
