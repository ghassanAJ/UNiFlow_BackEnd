<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Studying = 'studying';
    case Passed = 'passed';
    case Withdrawn = 'withdrawn';

    public function grantsAccess(): bool
    {
        return $this === self::Studying || $this === self::Passed;
    }
}
