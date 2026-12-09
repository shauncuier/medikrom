<?php

use App\Domain\Audit\AuditLog;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Files\FileAsset;
use App\Domain\Notifications\Logs\EmailLog;
use App\Domain\Notifications\Logs\SmsLog;
use App\Domain\Organizations\Models\OrganizationMember;
use App\Domain\Tenancy\BelongsToTenant;
use App\Domain\Tenancy\TenantBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;
use Tests\Fixtures\TenantProbe;

final class TenancyExhaustivenessTest
{
    /** Models that carry a tenant column but are not tenant-owned rows. */
    public const NOT_TENANT_SCOPED = [
        OrganizationMember::class => 'Membership row: resolves which organizations a user may enter, read before any tenant context exists.',
        PracticeMember::class => 'Membership row: resolves which practices a user may enter, read before any tenant context exists.',
        AuditLog::class => 'Platform-wide log; rows may have no workspace; read only via Tenancy::system().',
        SmsLog::class => 'Platform-wide delivery log (like audit_logs); rows may have no workspace; read only via Tenancy::system().',
        EmailLog::class => 'Platform-wide delivery log (like audit_logs); rows may have no workspace; read only via Tenancy::system().',
        FileAsset::class => 'Platform-level upload; rows may have no workspace; read only through FileAssetPolicy and signed URLs.',
    ];

    public const TENANT_COLUMNS = ['organization_id', 'practice_doctor_id', 'patient_id'];

    /** @return list<class-string<Model>> */
    public static function appModels(): array
    {
        $models = [];

        foreach (Finder::create()->files()->in(app_path())->name('*.php') as $file) {
            $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

            if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
                $models[] = $class;
            }
        }

        return $models;
    }

    /** @param  class-string<Model>  $class */
    public static function violates(string $class): bool
    {
        $model = new $class;

        if (array_key_exists($class, self::NOT_TENANT_SCOPED)
            || array_intersect(self::TENANT_COLUMNS, Schema::getColumnListing($model->getTable())) === []) {
            return false;
        }

        // A custom builder that does not extend TenantBuilder would reopen the write paths it guards.
        return ! in_array(BelongsToTenant::class, class_uses_recursive($class), true)
            || ! $model->newModelQuery() instanceof TenantBuilder;
    }
}

it('scopes every app model that carries a tenant column', function () {
    $models = TenancyExhaustivenessTest::appModels();

    expect($models)->toContain(OrganizationMember::class, PracticeMember::class);

    $violations = array_values(array_filter($models, TenancyExhaustivenessTest::violates(...)));

    expect($violations)->toBe([], 'Use BelongsToTenant or allow-list with a reason: '.implode(', ', $violations));
});

it('gives every allow-listed model a reason', function () {
    foreach (TenancyExhaustivenessTest::NOT_TENANT_SCOPED as $class => $reason) {
        expect(class_exists($class))->toBeTrue()
            ->and(Str::length($reason))->toBeGreaterThan(10);
    }
});

it('passes the fixture tenant probe through the same check', function () {
    TenantProbe::migrate();

    expect(Schema::getColumnListing('tenant_probes'))->toContain('organization_id', 'practice_doctor_id')
        ->and(TenancyExhaustivenessTest::violates(TenantProbe::class))->toBeFalse();
});
