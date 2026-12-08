<?php

namespace App\Support;

final class ChileanRut
{
    public static function normalize(string $rut): string
    {
        return strtoupper(str_replace(['.', '-'], '', trim($rut)));
    }

    public static function isValid(string $rut): bool
    {
        if (! preg_match('/^(?:\d{1,8}|\d{1,2}(?:\.\d{3}){1,2})-?[\dkK]$/', trim($rut))) {
            return false;
        }

        $normalized = self::normalize($rut);
        $body = substr($normalized, 0, -1);

        if ($body === '' || strlen($body) > 8 || $body[0] === '0') {
            return false;
        }

        $sum = 0;
        $factor = 2;

        for ($index = strlen($body) - 1; $index >= 0; $index--) {
            $sum += (int) $body[$index] * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $checkValue = 11 - ($sum % 11);
        $expectedCheckDigit = match ($checkValue) {
            11 => '0',
            10 => 'K',
            default => (string) $checkValue,
        };

        return $expectedCheckDigit === substr($normalized, -1);
    }
}
