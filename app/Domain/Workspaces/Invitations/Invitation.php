<?php

namespace App\Domain\Workspaces\Invitations;

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\Models\Organization;
use App\Domain\Tenancy\BelongsToTenant;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Models\User;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * An invitation to join a workspace. Tenant-owned; a link holder's lookup by token runs inside
 * Tenancy::system() because the holder is not a member yet.
 *
 * @property string $id
 * @property string|null $organization_id
 * @property string|null $practice_doctor_id
 * @property string $role
 * @property InvitationChannel $channel
 * @property string $recipient_hash
 * @property string $recipient_hint
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property string|null $invited_by
 * @property Carbon|null $accepted_at
 * @property string|null $accepted_by
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['role', 'channel', 'recipient_hash', 'recipient_hint', 'token_hash', 'expires_at', 'invited_by'])]
#[Hidden(['token_hash', 'recipient_hash'])]
#[UseFactory(InvitationFactory::class)]
class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use BelongsToTenant, HasFactory, HasUuids;

    public const TTL_DAYS = 7;

    public const TOKEN_LENGTH = 40;

    protected function casts(): array
    {
        return [
            'channel' => InvitationChannel::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** 40 characters from a CSPRNG (random_bytes), about 238 bits. */
    public static function newToken(): string
    {
        return Str::random(self::TOKEN_LENGTH);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function isWellFormedToken(string $token): bool
    {
        return preg_match('/^[A-Za-z0-9]{'.self::TOKEN_LENGTH.'}$/D', $token) === 1;
    }

    /**
     * Not accepted, not revoked and not expired.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePending(Builder $query): Builder
    {
        return $this->scopeOpen($query)->where('expires_at', '>', now());
    }

    /**
     * Not accepted and not revoked (it may have expired): at most one per recipient and workspace.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('accepted_at')->whereNull('revoked_at');
    }

    public function state(): InvitationState
    {
        return match (true) {
            $this->accepted_at !== null => InvitationState::Accepted,
            $this->revoked_at !== null => InvitationState::Revoked,
            $this->expires_at->isPast() => InvitationState::Expired,
            default => InvitationState::Pending,
        };
    }

    public function workspace(): Workspace
    {
        return $this->practice_doctor_id !== null
            ? new Workspace(WorkspaceType::Practice, $this->practice_doctor_id)
            : new Workspace(WorkspaceType::Organization, (string) $this->organization_id);
    }

    public function practiceRole(): PracticeRole
    {
        return PracticeRole::from($this->role);
    }

    public function isFor(User $user): bool
    {
        $recipient = match ($this->channel) {
            InvitationChannel::Phone => $user->phone !== null && $user->phone_verified_at !== null ? Recipient::phone($user->phone) : null,
            InvitationChannel::Email => $user->email !== null && $user->email_verified_at !== null && ! $user->hasUnprovenPhone() ? Recipient::email($user->email) : null,
        };

        return $recipient !== null && hash_equals($this->recipient_hash, $recipient->hash());
    }

    /** "•••• 5678" or "a•••@example.com". */
    public function displayRecipient(): string
    {
        return $this->channel === InvitationChannel::Phone ? '•••• '.$this->recipient_hint : $this->recipient_hint;
    }

    /** @return BelongsTo<DoctorProfile, $this> */
    public function practice(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class, 'practice_doctor_id');
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
