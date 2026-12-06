<?php

namespace App\Domain\Organizations;

enum OrganizationType: string
{
    case Clinic = 'CLINIC';
    case Hospital = 'HOSPITAL';
    case DiagnosticCenter = 'DIAGNOSTIC_CENTER';
    case MedicalCenter = 'MEDICAL_CENTER';
}
