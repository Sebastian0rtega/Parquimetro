<?php

namespace App\Models;

use App\Support\ChileanRut;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Clientes extends Model
{
    protected $table = 'clientes';

    protected $hidden = [
        'rut_normalizado',
    ];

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

    protected static function booted(): void
    {
        static::saving(function (Clientes $cliente): void {
            if (is_string($cliente->rut)) {
                $cliente->rut_normalizado = ChileanRut::normalize($cliente->rut);
            }
        });
    }
}
