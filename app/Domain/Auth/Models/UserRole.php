<?php

namespace App\Domain\Auth\Models;

use App\Domain\Auth\PlatformRole;
use App\Models\User;
use Database\Factories\UserRoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $user_id
 * @property PlatformRole $role
 */
#[Fillable(['user_id', 'role'])]
#[UseFactory(UserRoleFactory::class)]
class UserRole extends Model
{
    /** @use HasFactory<UserRoleFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return ['role' => PlatformRole::class];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
