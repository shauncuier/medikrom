<?php

namespace App\Domain\Doctors\Verification;

/**
 * The document slots on Settings → Verification. Values are keys of verification_requests.documents:
 * never rename a case.
 */
enum VerificationDocument: string
{
    case BmdcCertificate = 'bmdc_certificate';
    case NidFront = 'nid_front';
    case NidBack = 'nid_back';
    case SpecialistDegree = 'specialist_degree';

    public function isRequired(): bool
    {
        return $this !== self::SpecialistDegree;
    }

    /** @return list<self> */
    public static function required(): array
    {
        return array_values(array_filter(self::cases(), fn (self $slot) => $slot->isRequired()));
    }
}
