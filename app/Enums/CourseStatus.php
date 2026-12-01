<?php

namespace App\Enums;

enum CourseStatus: string
{
    case Available = 'available';
    case Unavailable = 'unavailable';
}
