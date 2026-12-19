<?php

namespace App\Domain\Doctors;

/**
 * A doctor's verification status, shown on Settings → Verification. Never rename a case:
 * doctor_profiles rows carry these values.
 */
enum VerificationStatus: string
{
    case NotSubmitted = 'not_submitted';
    case UnderReview = 'under_review';
    case Verified = 'verified';
    case NeedsChanges = 'needs_changes';

    /** Whether the doctor may still change their documents. */
    public function allowsDocumentChanges(): bool
    {
        return $this === self::NotSubmitted || $this === self::NeedsChanges;
    }
}
