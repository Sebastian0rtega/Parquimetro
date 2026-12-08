<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movimientos extends Model
{
    protected $table = 'movimientos';

    protected $fillable = [
        'estacionamiento_id',
        'vehiculo_id',
        'parquimetro_id',
        'operador_id',
        'fecha_hora_ingreso',
        'fecha_hora_salida',
        'minutos_totales',
        'tarifa_aplicada',
        'monto_calculado',
    ];

    protected $casts = [
        'fecha_hora_ingreso' => 'datetime',
        'fecha_hora_salida' => 'datetime',
    ];

    public function estacionamiento(): BelongsTo
    {
        return $this->belongsTo(Estacionamientos::class, 'estacionamiento_id');
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculos::class, 'vehiculo_id');
    }

    public function parquimetro(): BelongsTo
    {
        return $this->belongsTo(Parquimetros::class, 'parquimetro_id');
    }

    public function operador(): BelongsTo
    {
        return $this->belongsTo(Operadores::class, 'operador_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pagos::class, 'movimiento_id');
    }
}
