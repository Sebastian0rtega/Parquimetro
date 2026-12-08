<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ubicaciones extends Model
{
    protected $table = 'ubicaciones';

    protected $fillable = [
        'sector_id',
        'nombre',
        'tarifa',
        'disponibilidad',
    ];

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sectores::class, 'sector_id');
    }

    public function parquimetros(): HasMany
    {
        return $this->hasMany(Parquimetros::class, 'ubicacion_id');
    }

    public function estacionamientos(): HasMany
    {
        return $this->hasMany(Estacionamientos::class, 'ubicacion_id');
    }
}
