<?php

namespace App\Domain\Doctors\Models;

use App\Domain\Doctors\PracticeRole;
use App\Models\User;
use Database\Factories\PracticeMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $practice_doctor_id
 * @property string $user_id
 * @property PracticeRole $role
 */
#[Fillable(['practice_doctor_id', 'user_id', 'role'])]
#[UseFactory(PracticeMemberFactory::class)]
class PracticeMember extends Model
{
    /** @use HasFactory<PracticeMemberFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return ['role' => PracticeRole::class];
    }

    /** @return BelongsTo<DoctorProfile, $this> */
    public function practiceDoctor(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class, 'practice_doctor_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
