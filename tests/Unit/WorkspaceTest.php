<?php

use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;

it('round-trips a workspace through parse and string formatting', function (string $value, WorkspaceType $type) {
    $workspace = Workspace::parse($value);

    expect($workspace)->toBeInstanceOf(Workspace::class)
        ->and($workspace->type)->toBe($type)
        ->and($workspace->id)->toBe(substr($value, strpos($value, ':') + 1))
        ->and((string) $workspace)->toBe($value);
})->with([
    'organization' => ['org:019af0a2-7c4e-7d61-a0a8-3c8f7e1b2d4a', WorkspaceType::Organization],
    'practice' => ['practice:019af0a2-7c4e-7d61-a0a8-3c8f7e1b2d4b', WorkspaceType::Practice],
]);

it('maps each workspace type to its tenant column', function () {
    expect(WorkspaceType::Organization->column())->toBe('organization_id')
        ->and(WorkspaceType::Practice->column())->toBe('practice_doctor_id');
});

it('rejects malformed workspace strings', function (?string $value) {
    expect(Workspace::parse($value))->toBeNull();
})->with([
    'invalid uuid' => ['org:not-a-uuid'],
    'empty id' => ['practice:'],
    'no separator' => ['foo'],
    'unknown type' => ['team:019af0a2-7c4e-7d61-a0a8-3c8f7e1b2d4a'],
    'null' => [null],
]);
