<?php

namespace App\Rules;

use App\Support\ChileanRut;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class UniqueChileanRut implements ValidationRule
{
    public function __construct(
        private readonly string $table,
        private readonly ?int $ignoreId = null,
        private readonly string $duplicateMessage = 'Ya existe un registro con este RUT.'
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! ChileanRut::isValid($value)) {
            $fail('Ingresa un RUT chileno válido.');

            return;
        }

        $query = DB::table($this->table)
            ->where('rut_normalizado', ChileanRut::normalize($value));

        if ($this->ignoreId !== null) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if ($query->exists()) {
            $fail($this->duplicateMessage);
        }
    }
}
