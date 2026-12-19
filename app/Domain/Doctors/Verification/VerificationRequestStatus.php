<?php

namespace App\Domain\Doctors\Verification;

/**
 * One verification request's lifecycle: draft (slots being filled) → submitted → approved or
 * needs_changes. Withdrawing returns a submitted request to draft. Never rename a case.
 */
enum VerificationRequestStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case NeedsChanges = 'needs_changes';
}
