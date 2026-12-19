<?php

namespace App\Domain\Doctors\Models;

use App\Domain\Doctors\VerificationStatus;
use App\Domain\Files\FileAsset;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\DoctorProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A doctor's profile; its id is also the practice workspace id.
 *
 * @property string $id
 * @property string $user_id
 * @property string $display_name
 * @property string|null $name_bn
 * @property string|null $bmdc_number
 * @property string|null $bmdc_key
 * @property string|null $specialty
 * @property string|null $practice_name
 * @property list<string>|null $qualifications
 * @property string|null $bio_en
 * @property string|null $bio_bn
 * @property list<string>|null $languages
 * @property string|null $photo_file_id
 * @property string|null $signature_file_id
 * @property VerificationStatus $verification_status
 * @property CarbonInterface|null $verified_at
 * @property bool $is_demo
 */
#[Fillable(['user_id', 'display_name', 'name_bn', 'bmdc_number', 'bmdc_key', 'specialty', 'practice_name', 'qualifications', 'bio_en', 'bio_bn', 'languages', 'is_demo'])]
#[UseFactory(DoctorProfileFactory::class)]
class DoctorProfile extends Model
{
    /** @use HasFactory<DoctorProfileFactory> */
    use HasFactory, HasUuids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'verification_status' => 'not_submitted',
    ];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'qualifications' => 'array',
            'languages' => 'array',
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Whether Medikrom staff approved this doctor's documents. Downstream modules gate printing
     * prescriptions and public listing on it.
     */
    public function isVerified(): bool
    {
        return $this->verification_status === VerificationStatus::Verified && $this->verified_at !== null;
    }

    /** The name the practice workspace is shown under. */
    public function workspaceName(): string
    {
        return $this->practice_name ?? $this->display_name;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PracticeMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(PracticeMember::class, 'practice_doctor_id');
    }

    /** @return BelongsToMany<Specialization, $this> */
    public function specializations(): BelongsToMany
    {
        return $this->belongsToMany(Specialization::class, 'doctor_specializations')->orderBy('sort_order');
    }

    /** @return HasMany<VerificationRequest, $this> */
    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    /** @return HasOne<VerificationRequest, $this> the newest request, whatever its status */
    public function latestVerificationRequest(): HasOne
    {
        return $this->hasOne(VerificationRequest::class)->latestOfMany(['created_at', 'id']);
    }

    /** @return BelongsTo<FileAsset, $this> */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'photo_file_id');
    }

    /** @return BelongsTo<FileAsset, $this> */
    public function signature(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'signature_file_id');
    }
}
