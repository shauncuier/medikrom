<?php

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Workspaces\ActionRefused;
use App\Domain\Workspaces\LastOwnerGuard;
use App\Domain\Workspaces\Members\ChangeRole;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
 * PostgreSQL only: SQLite has no row locks, so this can only be proven on PostgreSQL. Run in the
 * PostgreSQL CI job before production (docs/STATUS.md). The rows are committed (outside the
 * RefreshDatabase transaction) so a second connection can see them, and removed afterwards; no
 * audit row is written, because audit_logs is append-only.
 */
/**
 * FK-safe cleanup of the committed rows: memberships, then the practice (doctor profile), then the
 * users. Runs from `finally`, so a failing assertion still leaves the database clean.
 *
 * @param  list<string>  $userIds
 */
function removeConcurrencyFixtures(?string $practiceId, array $userIds): void
{
    if ($practiceId !== null) {
        PracticeMember::query()->where('practice_doctor_id', $practiceId)->delete();
        DoctorProfile::query()->whereKey($practiceId)->delete();
    }
    PracticeMember::query()->whereIn('user_id', $userIds)->delete();
    DoctorProfile::query()->whereIn('user_id', $userIds)->delete();
    User::query()->whereIn('id', $userIds)->delete();
}

it('cleans up its committed fixtures in foreign-key order', function () {
    $founder = User::factory()->withPhone()->create();
    $practice = ownPractice($founder);
    $other = joinPracticeAs($practice, User::factory()->withPhone()->create(), PracticeRole::Owner);

    removeConcurrencyFixtures($practice->id, [$founder->id, $other->user_id]);

    expect(PracticeMember::query()->count())->toBe(0)
        ->and(DoctorProfile::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

it('serialises two concurrent demotions so the last owner survives', function () {
    DB::rollBack(0);

    $default = DB::getDefaultConnection();
    config(["database.connections.{$default}_second" => config("database.connections.{$default}")]);
    $second = "{$default}_second";

    $users = User::factory()->withPhone()->count(3)->create();
    [$founder, $userA, $userB] = $users->all();
    $practiceId = null;

    try {
        $practice = ownPractice($founder);
        $practiceId = $practice->id;
        $ownerA = joinPracticeAs($practice, $userA, PracticeRole::Owner);
        $ownerB = joinPracticeAs($practice, $userB, PracticeRole::Owner);
        PracticeMember::query()->where('user_id', $founder->id)->delete();

        // Connection one demotes A and holds the owner-row locks until it commits.
        DB::beginTransaction();
        LastOwnerGuard::assertNotLastOwner($ownerA);
        $ownerA->forceFill(['role' => PracticeRole::Receptionist])->save();

        // Connection two tries to demote B meanwhile: it must wait for the lock, not read a stale count.
        DB::connection($second)->statement("SET lock_timeout = '500ms'");
        DB::setDefaultConnection($second);
        expect(fn () => app(ChangeRole::class)(PracticeMember::query()->findOrFail($ownerB->id), PracticeRole::Receptionist))
            ->toThrow(QueryException::class);
        DB::setDefaultConnection($default);

        DB::commit();

        // Once connection one has committed, connection two sees only one owner and is refused.
        DB::setDefaultConnection($second);
        expect(fn () => app(ChangeRole::class)(PracticeMember::query()->findOrFail($ownerB->id), PracticeRole::Receptionist))
            ->toThrow(ActionRefused::class);
        DB::setDefaultConnection($default);

        expect(PracticeMember::query()->where('practice_doctor_id', $practice->id)->where('role', PracticeRole::Owner->value)->count())->toBe(1);
    } finally {
        DB::setDefaultConnection($default);
        if (DB::transactionLevel() > 0) {
            DB::rollBack(0);
        }
        DB::connection($second)->disconnect();
        removeConcurrencyFixtures($practiceId, $users->pluck('id')->all());
    }
})->skip(fn () => DB::getDriverName() !== 'pgsql', 'Needs PostgreSQL row locks; runs in the PostgreSQL CI job.');
