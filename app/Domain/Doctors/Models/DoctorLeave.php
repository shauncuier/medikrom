<?php

namespace App\Domain\Doctors\Models;

use App\Domain\Tenancy\BelongsToTenant;
use Database\Factories\DoctorLeaveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Days the doctor does not sit at any chamber (inclusive local dates). `notify_patients` is acted on
 * once bookings exist.
 *
 * @property string $id
 * @property string|null $organization_id
 * @property string|null $practice_doctor_id
 * @property string $doctor_profile_id
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property string|null $reason
 * @property bool $notify_patients
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DoctorProfile $doctorProfile
 */
#[Fillable(['doctor_profile_id', 'starts_on', 'ends_on', 'reason', 'notify_patients'])]
#[UseFactory(DoctorLeaveFactory::class)]
class DoctorLeave extends Model
{
    /** @use HasFactory<DoctorLeaveFactory> */
    use BelongsToTenant, HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
            'notify_patients' => 'boolean',
        ];
    }

    /** @return BelongsTo<DoctorProfile, $this> */
    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class);
    }
}
