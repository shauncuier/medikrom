<?php

namespace App\Http\Controllers\Doctors;

use App\Domain\Doctors\Models\DoctorProfile;
use App\Http\Controllers\Workspaces\ResolvesCurrentPractice;
use Illuminate\Http\Request;

/**
 * The doctor profile and verification pages belong to the practice's own doctor: co-owners and
 * receptionists get 403, organization workspaces 404 (ResolvesCurrentPractice).
 */
trait ResolvesOwnDoctorProfile
{
    use ResolvesCurrentPractice;

    protected function ownDoctorProfile(Request $request): DoctorProfile
    {
        $profile = $this->currentPractice();

        abort_unless($profile->user_id === $this->signedInUser($request)->id, 403);

        return $profile;
    }
}
