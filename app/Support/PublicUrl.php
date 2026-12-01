<?php

namespace App\Support;

class PublicUrl
{
    public static function from(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $value) === 1) {
            return $value;
        }

        return url($value);
    }
}
