<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estacionamientos extends Model
{
    protected $table = 'estacionamientos';

    protected $fillable = [
        'vehiculo_id',
        'codigo_espacio',
        'cantidad_disponible',
        'cantidad_ocupada',
        'estado',
    ];

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculos::class, 'vehiculo_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimientos::class, 'estacionamiento_id');
    }
}
