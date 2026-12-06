<?php

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Audit\InvalidAuditMetadata;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Organizations\Models\Organization;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Http\Middleware\AssignRequestId;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

function bindRequest(string $ip = '203.0.113.7', ?string $requestId = 'req-12345678'): void
{
    $request = Request::create('/x', 'GET', server: ['REMOTE_ADDR' => $ip]);
    if ($requestId !== null) {
        $request->headers->set(AssignRequestId::HEADER, $requestId);
    }
    app()->instance('request', $request);
}

it('records actor, workspace, entity, ip hash and request id', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    enterWorkspace(new Workspace(WorkspaceType::Organization, $organization->id));
    $this->actingAs($user);
    bindRequest();

    $log = Audit::record(AuditAction::WorkspaceSwitch, $organization, ['to' => 'org:x'])->fresh();

    expect($log->actor_user_id)->toBe($user->id)
        ->and($log->organization_id)->toBe($organization->id)
        ->and($log->practice_doctor_id)->toBeNull()
        ->and($log->entity_type)->toBe('Organization')
        ->and($log->entity_id)->toBe($organization->id)
        ->and($log->metadata)->toBe(['to' => 'org:x'])
        ->and($log->request_id)->toBe('req-12345678')
        ->and($log->ip_hash)->toBe(hash_hmac('sha256', '203.0.113.7', config('app.key')));
});

it('fills the practice column for a practice workspace', function () {
    $practice = DoctorProfile::factory()->create();
    enterWorkspace(new Workspace(WorkspaceType::Practice, $practice->id));

    $log = Audit::record(AuditAction::WorkspaceSwitch)->fresh();

    expect($log->practice_doctor_id)->toBe($practice->id)->and($log->organization_id)->toBeNull();
});

it('hashes the same ip the same way and never stores or logs the raw ip', function () {
    Log::spy();
    bindRequest('198.51.100.23');
    $first = Audit::record(AuditAction::WorkspaceSwitch);
    $second = Audit::record(AuditAction::WorkspaceSwitch);

    expect($first->ip_hash)->toBe($second->ip_hash)->and($first->ip_hash)->toHaveLength(64);
    expect(json_encode(DB::table('audit_logs')->get()))->not->toContain('198.51.100.23');
    Log::shouldNotHaveReceived('info');
    Log::shouldNotHaveReceived('warning');
});

it('records null actor, tenant columns, ip hash and request id for a guest with no request', function () {
    $request = Request::create('/');
    $request->server->remove('REMOTE_ADDR');
    app()->instance('request', $request);
    $log = Audit::record(AuditAction::TenancySystem)->fresh();

    expect($log->actor_user_id)->toBeNull()
        ->and($log->organization_id)->toBeNull()
        ->and($log->practice_doctor_id)->toBeNull()
        ->and($log->entity_type)->toBeNull()
        ->and($log->ip_hash)->toBeNull()
        ->and($log->request_id)->toBeNull();
});

it('leaves no row when the surrounding transaction rolls back', function () {
    try {
        DB::transaction(function () {
            Audit::record(AuditAction::WorkspaceSwitch);
            throw new RuntimeException('boom');
        });
    } catch (RuntimeException) {
    }

    expect(AuditLog::count())->toBe(0);

    DB::transaction(fn () => Audit::record(AuditAction::WorkspaceSwitch));
    expect(AuditLog::count())->toBe(1);
});

it('throws on bad metadata in the testing environment', function () {
    expect(fn () => Audit::record(AuditAction::WorkspaceSwitch, null, ['note' => 'Dr Rahman']))
        ->toThrow(InvalidAuditMetadata::class);
    expect(AuditLog::count())->toBe(0);
});

it('drops bad metadata keys in production, logs key names only, and still writes the row', function () {
    app()->detectEnvironment(fn () => 'production');
    Log::spy();

    $log = Audit::record(AuditAction::WorkspaceSwitch, null, ['to' => 'org:x', 'note' => 'Dr Rahman']);

    expect($log->fresh()->metadata)->toBe(['to' => 'org:x']);
    Log::shouldHaveReceived('warning')->once()->with('audit.metadata_rejected', [
        'action' => 'workspace.switch',
        'count' => 1,
        'keys' => ['note'],
    ]);
});

it('does not log rejected keys that are not identifier-shaped', function () {
    app()->detectEnvironment(fn () => 'production');
    Log::spy();

    Audit::record(AuditAction::WorkspaceSwitch, null, ['Dr Rahman' => 1, 'ok_key' => 'x y z', 'to' => 'org:x']);

    Log::shouldHaveReceived('warning')->once()->with('audit.metadata_rejected', [
        'action' => 'workspace.switch',
        'count' => 2,
        'keys' => ['ok_key'],
    ]);
});

it('keeps only the first allowed keys when the metadata has too many in production', function () {
    app()->detectEnvironment(fn () => 'production');
    Log::spy();
    $metadata = array_combine(array_map(fn ($i) => 'key_'.str_repeat('a', $i + 1), range(0, 20)), range(0, 20));

    $log = Audit::record(AuditAction::WorkspaceSwitch, null, $metadata);

    expect($log->fresh()->metadata)->toHaveCount(20);
    Log::shouldHaveReceived('warning')->once()->with('audit.metadata_rejected', [
        'action' => 'workspace.switch',
        'count' => 1,
        'keys' => ['key_'.str_repeat('a', 21)],
    ]);
});

it('accepts an all-digit uuid-shaped value', function () {
    $log = Audit::record(AuditAction::WorkspaceSwitch, null, ['id' => '01234567-8901-7234-8567-890123456789']);

    expect($log->fresh()->metadata)->toBe(['id' => '01234567-8901-7234-8567-890123456789']);
});

function referencesAuditLogOutsideAuditDomain(iterable $files): array
{
    return collect($files)
        ->reject(fn ($file) => str_ends_with($file->getRealPath(), '_create_audit_logs_table.php'))
        ->reject(fn ($file) => str_starts_with($file->getRealPath(), app_path('Domain/Audit').DIRECTORY_SEPARATOR))
        ->filter(fn ($file) => preg_match('/\bAuditLog\b|audit_logs/', $file->getContents()) === 1)
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()
        ->all();
}

it('is the only writer of audit rows in app, database and routes code', function () {
    $files = collect([app_path(), database_path(), base_path('routes')])
        ->flatMap(fn ($dir) => File::allFiles($dir))
        ->reject(fn ($file) => str_ends_with($file->getFilename(), '.sqlite'));

    expect(referencesAuditLogOutsideAuditDomain($files))->toBe([]);
});

it('catches sample violations in the single-writer rule', function (string $code) {
    $dir = sys_get_temp_dir().'/audit-rule-'.uniqid();
    mkdir($dir);
    file_put_contents("{$dir}/Sample.php", "<?php\n{$code}\n");

    try {
        expect(referencesAuditLogOutsideAuditDomain(File::allFiles($dir)))->toBe(['Sample.php']);
    } finally {
        File::deleteDirectory($dir);
    }
})->with([
    'query create' => 'AuditLog::query()->create([]);',
    'unguarded' => 'AuditLog::unguarded(fn () => 1);',
    'new model' => '$x = new \\App\\Domain\\Audit\\AuditLog();',
    'query builder' => 'DB::table("audit_logs")->insert([]);',
]);

it('uses an explicit actor without a login', function () {
    $user = User::factory()->create();

    $log = Audit::record(AuditAction::WorkspaceSwitch, actor: $user);

    expect($log->fresh()->actor_user_id)->toBe($user->id);
});

it('uses an explicit workspace with no tenant context', function () {
    $organization = Organization::factory()->create();

    $log = Audit::record(AuditAction::WorkspaceSwitch, workspace: new Workspace(WorkspaceType::Organization, $organization->id));

    expect($log->fresh()->organization_id)->toBe($organization->id)
        ->and($log->practice_doctor_id)->toBeNull();
});

it('prefers the explicit actor and workspace over the implicit ones', function () {
    $signedIn = User::factory()->create();
    $explicit = User::factory()->create();
    $contextOrg = Organization::factory()->create();
    $explicitOrg = Organization::factory()->create();
    enterWorkspace(new Workspace(WorkspaceType::Organization, $contextOrg->id));
    $this->actingAs($signedIn);

    $log = Audit::record(AuditAction::WorkspaceSwitch, actor: $explicit, workspace: new Workspace(WorkspaceType::Organization, $explicitOrg->id));

    expect($log->fresh()->actor_user_id)->toBe($explicit->id)
        ->and($log->organization_id)->toBe($explicitOrg->id);
});
