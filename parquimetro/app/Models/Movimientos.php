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
        'fecha',
        'hora_ingreso',
        'hora_salida',
        'minutos_totales',
        'monto_calculado',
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
