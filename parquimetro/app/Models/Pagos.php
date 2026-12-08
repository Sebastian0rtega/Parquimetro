<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pagos extends Model
{
    protected $table = 'pagos';

    protected $fillable = [
        'movimiento_id',
        'total',
        'forma_pago',
        'fecha_pago',
        'estado',
    ];

    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimientos::class, 'movimiento_id');
    }
}
