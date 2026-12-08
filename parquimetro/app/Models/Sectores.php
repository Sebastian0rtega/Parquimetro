<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sectores extends Model
{
    protected $table = 'sectores';

    protected $fillable = [
        'nombre',
        'tarifa_adicional',
        'signo',
        'disponibilidad',
    ];

    public function ubicaciones(): HasMany
    {
        return $this->hasMany(Ubicaciones::class, 'sector_id');
    }
}
