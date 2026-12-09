<?php

namespace App\Domain\Files;

use App\Domain\Files\Policies\FileAssetPolicy;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A stored, scanned upload. Deliberately not BelongsToTenant: platform-level files (doctor
 * verification) have no workspace. Reads go through FileAssetPolicy and signed URLs only.
 * Written only by Files::store.
 *
 * @property string $id
 * @property FilePurpose $purpose
 * @property string|null $owner_type
 * @property string|null $owner_id
 * @property string|null $organization_id
 * @property string|null $practice_doctor_id
 * @property string $disk
 * @property string $path
 * @property string $mime
 * @property int $size
 * @property string $sha256
 * @property string $scanner
 * @property CarbonInterface $scanned_at
 * @property string|null $created_by
 * @property CarbonInterface|null $deleted_at
 */
#[Fillable(['purpose', 'owner_type', 'owner_id', 'organization_id', 'practice_doctor_id', 'disk', 'path', 'mime', 'size', 'sha256', 'scanner', 'scanned_at', 'created_by'])]
#[UsePolicy(FileAssetPolicy::class)]
class FileAsset extends Model
{
    use HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'purpose' => FilePurpose::class,
            'size' => 'integer',
            'scanned_at' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function workspace(): ?Workspace
    {
        return match (true) {
            $this->organization_id !== null => new Workspace(WorkspaceType::Organization, $this->organization_id),
            $this->practice_doctor_id !== null => new Workspace(WorkspaceType::Practice, $this->practice_doctor_id),
            default => null,
        };
    }

    /** Download name: the purpose, never the uploader's original filename. */
    public function downloadName(): string
    {
        return $this->purpose->value.'.'.$this->purpose->extensionFor($this->mime);
    }
}
