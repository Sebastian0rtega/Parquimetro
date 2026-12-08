<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parquimetros extends Model
{
    protected $table = 'parquimetros';

    protected $fillable = [
        'ubicacion_id',
        'codigo',
        'descripcion',
        'disponibilidad',
    ];

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicaciones::class, 'ubicacion_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimientos::class, 'parquimetro_id');
    }
}
