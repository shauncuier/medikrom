<?php

namespace App\Domain\Doctors\Models;

use App\Domain\Doctors\Policies\VerificationRequestPolicy;
use App\Domain\Doctors\Verification\VerificationDocument;
use App\Domain\Doctors\Verification\VerificationRequestStatus;
use App\Domain\Files\FileAsset;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A doctor's verification documents and their review. Platform-level (no workspace column):
 * admins read it inside Tenancy::system(), the doctor through VerificationRequestPolicy.
 *
 * @property string $id
 * @property string $doctor_profile_id
 * @property VerificationRequestStatus $status
 * @property array<string, string> $documents slot value => file_assets id
 * @property CarbonInterface|null $submitted_at
 * @property string|null $reviewed_by
 * @property CarbonInterface|null $reviewed_at
 * @property string|null $note
 * @property CarbonInterface $created_at
 */
#[Fillable(['doctor_profile_id', 'status', 'documents', 'submitted_at', 'reviewed_by', 'reviewed_at', 'note'])]
#[UsePolicy(VerificationRequestPolicy::class)]
class VerificationRequest extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'status' => VerificationRequestStatus::class,
            'documents' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<DoctorProfile, $this> */
    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @param  Builder<self>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [VerificationRequestStatus::Draft, VerificationRequestStatus::Submitted]);
    }

    public function documentId(VerificationDocument $slot): ?string
    {
        return $this->documents[$slot->value] ?? null;
    }

    /** @return list<VerificationDocument> required slots that have no file yet */
    public function missingRequiredDocuments(): array
    {
        return array_values(array_filter(
            VerificationDocument::required(),
            fn (VerificationDocument $slot) => $this->documentId($slot) === null,
        ));
    }

    /** @return Collection<string, FileAsset> the slot files, keyed by file id */
    public function documentFiles(): Collection
    {
        return FileAsset::query()->whereKey(array_values($this->documents))->get()->keyBy('id');
    }
}
