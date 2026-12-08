<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estacionamientos extends Model
{
    protected $table = 'estacionamientos';

    protected $fillable = [
        'ubicacion_id',
        'codigo_espacio',
        'estado',
        'ocupado',
    ];

    protected $casts = [
        'ocupado' => 'boolean',
    ];

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicaciones::class, 'ubicacion_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimientos::class, 'estacionamiento_id');
    }
}
