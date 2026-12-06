<?php

namespace App\Domain\Organizations;

enum OrganizationRole: string
{
    case Owner = 'ORG_OWNER';
    case Admin = 'ORG_ADMIN';
    case Doctor = 'DOCTOR';
    case Receptionist = 'RECEPTIONIST';
    case Accountant = 'ACCOUNTANT';
}
