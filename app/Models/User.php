<?php

namespace App\Models;

use App\Domain\Auth\Models\UserRole;
use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Organizations\Models\OrganizationMember;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceMembership;
use App\Domain\Tenancy\WorkspaceType;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use LogicException;

/**
 * @property string $id
 * @property string $name
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string|null $phone
 * @property Carbon|null $phone_verified_at
 * @property Carbon|null $locked_until
 * @property int $failed_logins
 * @property Carbon|null $last_failed_at
 * @property string $password
 * @property string|null $locale
 * @property bool $is_demo
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'phone', 'password', 'locale'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'locked_until', 'failed_logins', 'last_failed_at'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** Hours an unproven phone account keeps its number before it can be replaced or purged. */
    public const STALE_UNVERIFIED_HOURS = 24;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'locked_until' => 'datetime',
            'failed_logins' => 'integer',
            'last_failed_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    /** Notifications go out in the user's chosen language; null falls back to the app locale. */
    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    /** The sms channel's route: the normalised +8801… number, or null for email-only accounts. */
    public function routeNotificationForSms(): ?string
    {
        return $this->phone;
    }

    /** Phone-only accounts have no mailbox to verify; they verify their phone by SMS code instead. */
    public function sendEmailVerificationNotification(): void
    {
        if ($this->email !== null) {
            parent::sendEmailVerificationNotification();
        }
    }

    /**
     * An account is verified once the identifier it signed up with has been proven: a phone account
     * by SMS code (a verified email does not prove the number), an email account by link.
     */
    public function isVerified(): bool
    {
        if ($this->phone !== null) {
            return $this->phone_verified_at !== null;
        }

        return $this->email_verified_at !== null;
    }

    /** A phone account whose number nobody has proven yet: whoever holds it may not add credentials. */
    public function hasUnprovenPhone(): bool
    {
        return $this->phone !== null && $this->phone_verified_at === null;
    }

    /**
     * Phone accounts whose number was never proven within STALE_UNVERIFIED_HOURS and that hold no
     * workspace membership or platform role: nobody has shown they own the number, so the number
     * is freed for a new sign-up and the row is purged.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeStaleUnverifiedPhone(Builder $query): Builder
    {
        return $query
            ->whereNotNull('phone')
            ->whereNull('phone_verified_at')
            ->where('created_at', '<=', now()->subHours(self::STALE_UNVERIFIED_HOURS))
            ->whereDoesntHave('organizationMemberships')
            ->whereDoesntHave('practiceMemberships')
            ->whereDoesntHave('platformRoles')
            ->whereDoesntHave('doctorProfile');
    }

    /** Confirmed TOTP or at least one passkey. */
    public function hasMultiFactor(): bool
    {
        return $this->hasEnabledTwoFactorAuthentication() || $this->passkeys()->exists();
    }

    /** Anyone who works in a workspace or holds a doctor/admin platform role; patients-only accounts are not staff. */
    public function isStaff(): bool
    {
        return $this->organizationMemberships()->exists()
            || $this->practiceMemberships()->exists()
            || $this->platformRoles()->whereIn('role', [PlatformRole::Doctor->value, PlatformRole::SuperAdmin->value])->exists();
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** The label shown in authenticator apps: email, else phone. */
    public function twoFactorQrCodeUrl(): string
    {
        return app(TwoFactorAuthenticationProvider::class)->qrCodeUrl(
            (string) config('app.name'),
            $this->email ?? (string) $this->phone,
            Fortify::currentEncrypter()->decrypt((string) $this->two_factor_secret),
        );
    }

    /** @return HasMany<UserRole, $this> */
    public function platformRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    /** @return HasMany<OrganizationMember, $this> */
    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    /** @return HasMany<PracticeMember, $this> */
    public function practiceMemberships(): HasMany
    {
        return $this->hasMany(PracticeMember::class);
    }

    /** @return HasOne<DoctorProfile, $this> */
    public function doctorProfile(): HasOne
    {
        return $this->hasOne(DoctorProfile::class);
    }

    public function hasPlatformRole(PlatformRole $role): bool
    {
        return $this->platformRoles()->where('role', $role->value)->exists();
    }

    /**
     * Every workspace this user may act in, read fresh from the database.
     *
     * @return Collection<int, WorkspaceMembership>
     */
    public function workspaces(): Collection
    {
        $organizations = $this->organizationMemberships()
            ->whereHas('organization', fn (Builder $query) => $query->where('is_active', true))
            ->with('organization')
            ->get()
            ->map(fn (OrganizationMember $member) => new WorkspaceMembership(
                new Workspace(WorkspaceType::Organization, $member->organization_id),
                ($member->organization ?? throw new LogicException('Organization member without organization.'))->name,
                $member->role,
            ));

        $practices = $this->practiceMemberships()
            ->with('practiceDoctor')
            ->get()
            ->map(fn (PracticeMember $member) => new WorkspaceMembership(
                new Workspace(WorkspaceType::Practice, $member->practice_doctor_id),
                ($member->practiceDoctor ?? throw new LogicException('Practice member without doctor profile.'))->workspaceName(),
                $member->role,
            ));

        return collect([...$organizations, ...$practices])
            ->sortBy(fn (WorkspaceMembership $membership) => $membership->name, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
