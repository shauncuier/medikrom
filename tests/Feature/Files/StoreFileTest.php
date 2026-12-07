<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Files\FileAsset;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\Files;
use App\Domain\Files\FileScanner;
use App\Domain\Files\Scanners\ClamAvScanner;
use App\Domain\Files\Scanners\FakeScanner;
use App\Domain\Files\Scanners\NoneScanner;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures\Uploads;

beforeEach(function () {
    Storage::fake('private');
});

/** @return list<string> */
function storedPaths(): array
{
    return Storage::disk('private')->allFiles();
}

function rejectionFor(Closure $store): string
{
    try {
        $store();
    } catch (ValidationException $e) {
        return $e->errors()[Files::FIELD][0];
    }

    throw new RuntimeException('Expected the upload to be rejected.');
}

function auditOf(AuditAction $action): ?AuditLog
{
    return AuditLog::query()->forAction($action)->first();
}

it('stores an allowed JPEG for doctor verification with a row and an audit', function () {
    $doctor = DoctorProfile::factory()->create();
    $this->actingAs($doctor->user);

    $asset = Files::store(Uploads::jpeg(), FilePurpose::DoctorVerification, $doctor);

    $stored = Storage::disk('private')->get($asset->path);

    expect($asset->fresh())
        ->purpose->toBe(FilePurpose::DoctorVerification)
        ->owner_type->toBe($doctor->getMorphClass())
        ->owner_id->toBe($doctor->id)
        ->organization_id->toBeNull()
        ->practice_doctor_id->toBeNull()
        ->disk->toBe('private')
        ->mime->toBe('image/jpeg')
        ->size->toBe(strlen((string) $stored))
        ->sha256->toBe(hash('sha256', (string) $stored))
        ->scanner->toBe('fake')
        ->scanned_at->not->toBeNull()
        ->created_by->toBe($doctor->user_id)
        ->and($asset->path)->toMatch('/^doctor_verification\/[0-9a-f-]{36}$/')
        ->and(storedPaths())->toBe([$asset->path]);

    $audit = auditOf(AuditAction::FileStored);

    expect($audit)
        ->entity_id->toBe($asset->id)
        ->actor_user_id->toBe($doctor->user_id)
        ->metadata->toBe(['purpose' => 'doctor_verification']);
});

it('stores a PDF byte for byte', function () {
    $upload = Uploads::pdf();

    $asset = Files::store($upload, FilePurpose::DoctorVerification);

    expect(Storage::disk('private')->get($asset->path))->toBe(file_get_contents($upload->getRealPath()))
        ->and($asset->sha256)->toBe(hash_file('sha256', $upload->getRealPath()))
        ->and($asset->mime)->toBe('application/pdf');
});

it('records the workspace the file belongs to', function () {
    $practice = DoctorProfile::factory()->create();

    $asset = Files::store(Uploads::png(), FilePurpose::DoctorSignature, $practice, new Workspace(WorkspaceType::Practice, $practice->id));

    expect($asset->practice_doctor_id)->toBe($practice->id)
        ->and(auditOf(AuditAction::FileStored)->practice_doctor_id)->toBe($practice->id);
});

it('sniffs the bytes instead of trusting a .jpg name', function () {
    $message = rejectionFor(fn () => Files::store(Uploads::renamedExe(), FilePurpose::DoctorPhoto));

    expect($message)->toBe(__('files.type_not_allowed', ['types' => 'JPG, PNG, WEBP']))
        ->and(storedPaths())->toBe([])
        ->and(FileAsset::query()->count())->toBe(0);
});

it('rejects a type the purpose does not allow', function () {
    expect(rejectionFor(fn () => Files::store(Uploads::pdf(), FilePurpose::DoctorSignature)))
        ->toBe(__('files.type_not_allowed', ['types' => 'PNG, JPG']));
});

it('rejects a file over the purpose size limit with a translated message', function () {
    app()->setLocale('bn');

    $message = rejectionFor(fn () => Files::store(Uploads::pdf(padTo: 5 * 1024 * 1024 + 1), FilePurpose::DoctorVerification));

    expect($message)->toBe(trans('files.too_large', ['max' => 5120], 'bn'))
        ->and($message)->not->toBe(trans('files.too_large', ['max' => 5120], 'en'))
        ->and(storedPaths())->toBe([]);
});

it('accepts a file at exactly the size limit', function () {
    $asset = Files::store(Uploads::pdf(padTo: 5 * 1024 * 1024), FilePurpose::DoctorVerification);

    expect($asset->size)->toBe(5 * 1024 * 1024);
});

it('blocks an infected file, stores nothing and audits it', function () {
    $doctor = DoctorProfile::factory()->create();
    $upload = Uploads::file("%PDF-1.4\n".FakeScanner::EICAR."\n%%EOF\n", 'certificate.pdf', 'application/pdf');

    $message = rejectionFor(fn () => Files::store($upload, FilePurpose::DoctorVerification, $doctor, actor: $doctor->user));

    expect($message)->toBe(__('files.malware_blocked'))
        ->and(storedPaths())->toBe([])
        ->and(FileAsset::query()->count())->toBe(0)
        ->and(auditOf(AuditAction::FileStored))->toBeNull();

    expect(auditOf(AuditAction::SecurityMalwareBlocked))
        ->actor_user_id->toBe($doctor->user_id)
        ->entity_id->toBe($doctor->id)
        ->metadata->toBe([
            'purpose' => 'doctor_verification',
            'reason' => 'infected',
            'scanner' => 'fake',
            'signature' => FakeScanner::SIGNATURE,
        ]);
});

it('rejects the upload when the scanner fails', function () {
    app()->instance(FileScanner::class, new FakeScanner(failing: true));

    expect(rejectionFor(fn () => Files::store(Uploads::pdf(), FilePurpose::DoctorVerification)))
        ->toBe(__('files.scan_failed'))
        ->and(storedPaths())->toBe([])
        ->and(auditOf(AuditAction::SecurityMalwareBlocked)->metadata['reason'])->toBe('scan_error');
});

it('refuses every upload with the none scanner in production', function () {
    app()->instance(FileScanner::class, new NoneScanner);
    app()->detectEnvironment(fn () => 'production');

    expect(rejectionFor(fn () => Files::store(Uploads::pdf(), FilePurpose::DoctorVerification)))
        ->toBe(__('files.unavailable'))
        ->and(storedPaths())->toBe([]);
});

it('refuses every non-real scanner in production', function (FileScanner $scanner) {
    app()->instance(FileScanner::class, $scanner);
    app()->detectEnvironment(fn () => 'production');

    expect(rejectionFor(fn () => Files::store(Uploads::pdf(), FilePurpose::DoctorVerification)))
        ->toBe(__('files.unavailable'))
        ->and(storedPaths())->toBe([]);
})->with([
    'none' => fn () => new NoneScanner,
    'fake' => fn () => new FakeScanner,
]);

it('reports which scanners really scan', function () {
    expect((new NoneScanner)->isReal())->toBeFalse()
        ->and((new FakeScanner)->isReal())->toBeFalse()
        ->and((new ClamAvScanner('unix:///unused'))->isReal())->toBeTrue();
});

it('refuses to run inside a database transaction', function () {
    DB::beginTransaction();

    try {
        expect(fn () => Files::store(Uploads::pdf(), FilePurpose::DoctorVerification))->toThrow(LogicException::class)
            ->and(storedPaths())->toBe([]);
    } finally {
        DB::rollBack();
    }
});

it('allows the none scanner in local, testing and e2e', function (string $environment) {
    app()->instance(FileScanner::class, new NoneScanner);
    app()->detectEnvironment(fn () => $environment);

    expect(Files::store(Uploads::pdf(), FilePurpose::DoctorVerification)->scanner)->toBe('none');
})->with(['local', 'testing', 'e2e']);

it('leaves no file behind when the row cannot be written', function () {
    $user = User::factory()->create();
    FileAsset::creating(fn () => throw new RuntimeException('database down'));

    expect(fn () => Files::store(Uploads::pdf(), FilePurpose::DoctorVerification, actor: $user))
        ->toThrow(RuntimeException::class, 'database down')
        ->and(storedPaths())->toBe([]);
});
