<?php

namespace App\Domain\Chambers;

enum ChamberType: string
{
    case PrivateChamber = 'private_chamber';
    case Clinic = 'clinic';
    case Hospital = 'hospital';
    case DiagnosticCentre = 'diagnostic_centre';

    public function label(): string
    {
        return __('app.chambers.types.'.$this->value);
    }
}
