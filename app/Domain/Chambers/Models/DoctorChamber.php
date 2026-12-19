<?php

namespace App\Domain\Chambers\Models;

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Tenancy\BelongsToTenant;
use Database\Factories\DoctorChamberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A doctor sitting at a chamber, with the fees charged there. Booking rules join this row in `online-booking`.
 *
 * @property string $id
 * @property string|null $organization_id
 * @property string|null $practice_doctor_id
 * @property string $doctor_profile_id
 * @property string $chamber_id
 * @property int $fee
 * @property int|null $follow_up_fee
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Chamber $chamber
 * @property-read DoctorProfile $doctorProfile
 */
#[Fillable(['doctor_profile_id', 'chamber_id', 'fee', 'follow_up_fee'])]
#[UseFactory(DoctorChamberFactory::class)]
class DoctorChamber extends Model
{
    /** @use HasFactory<DoctorChamberFactory> */
    use BelongsToTenant, HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'fee' => 'integer',
            'follow_up_fee' => 'integer',
        ];
    }

    /** @return BelongsTo<Chamber, $this> */
    public function chamber(): BelongsTo
    {
        return $this->belongsTo(Chamber::class);
    }

    /** @return BelongsTo<DoctorProfile, $this> */
    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class);
    }

    /** @return HasMany<ChamberSchedule, $this> */
    public function schedules(): HasMany
    {
        return $this->hasMany(ChamberSchedule::class)->orderBy('weekday')->orderBy('start_time');
    }
}
