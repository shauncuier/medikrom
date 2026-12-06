<?php

namespace App\Domain\Doctors;

enum PracticeRole: string
{
    case Owner = 'PRACTICE_OWNER';
    case Receptionist = 'RECEPTIONIST';
}
