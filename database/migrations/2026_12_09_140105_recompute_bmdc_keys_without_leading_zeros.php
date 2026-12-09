<?php

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Workspaces\BmdcNumber;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * BMDC keys now drop leading zeros (A-012345 and A-12345 are one number). Recompute stored keys;
     * if two existing profiles collapse to one key, stop and leave the data for a person to resolve
     * (docs/STATUS.md, "Releasing a squatted BMDC number").
     */
    public function up(): void
    {
        $profiles = DoctorProfile::query()->whereNotNull('bmdc_number')->get(['id', 'bmdc_number', 'bmdc_key']);
        $keys = $profiles->mapWithKeys(fn (DoctorProfile $profile) => [$profile->id => BmdcNumber::key(BmdcNumber::normalize((string) $profile->bmdc_number))]);
        $duplicates = $keys->duplicates();

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException('BMDC keys collide after dropping leading zeros for profiles: '.$keys->filter(fn (string $key) => $duplicates->contains($key))->keys()->implode(', '));
        }

        foreach ($profiles as $profile) {
            if ($profile->bmdc_key !== $keys[$profile->id]) {
                $profile->forceFill(['bmdc_key' => $keys[$profile->id]])->saveQuietly();
            }
        }
    }

    /** Old keys are not restored: the new ones are stricter and stay correct for the old code. */
    public function down(): void {}
};
