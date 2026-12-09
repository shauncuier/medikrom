<?php

namespace App\Domain\Doctors\Models;

use App\Models\User;
use Database\Factories\DoctorProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
 * @property bool $is_demo
 */
#[Fillable(['user_id', 'display_name', 'name_bn', 'bmdc_number', 'bmdc_key', 'specialty', 'practice_name', 'is_demo'])]
#[UseFactory(DoctorProfileFactory::class)]
class DoctorProfile extends Model
{
    /** @use HasFactory<DoctorProfileFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return ['is_demo' => 'boolean'];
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
}
