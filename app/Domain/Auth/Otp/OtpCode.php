<?php

namespace App\Domain\Auth\Otp;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * A one-time code sent by SMS. Holds only hashes: never the raw code or number.
 * Platform-level (no tenant column): codes are issued before anyone is in a workspace.
 *
 * @property string $id
 * @property OtpPurpose $purpose
 * @property string $phone_hash
 * @property string $code_hash
 * @property int $attempts
 * @property CarbonInterface $expires_at
 * @property CarbonInterface|null $consumed_at
 * @property CarbonInterface|null $created_at
 */
class OtpCode extends Model
{
    use HasUuids, MassPrunable;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $hidden = ['code_hash', 'phone_hash'];

    protected function casts(): array
    {
        return [
            'purpose' => OtpPurpose::class,
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    /**
     * Expired codes are useless after a day; the rows only help spot abuse.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('expires_at', '<', now()->subDay());
    }
}
