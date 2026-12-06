<?php

use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\OrganizationRole;
use App\Domain\Tenancy\Permission;
use App\Domain\Tenancy\Permissions;

$frontDesk = 'tenant:read chamber:read member:read patient:create patient:read patient:update appointment:read appointment:create appointment:manage sync:use';
$adminExtras = 'tenant:update branch:manage department:manage member:manage chamber:manage schedule:manage report:read sync:manage';

dataset('role matrix', [
    'ORG_OWNER' => [OrganizationRole::Owner, "$frontDesk $adminExtras billing:manage invoice:read"],
    'ORG_ADMIN' => [OrganizationRole::Admin, "$frontDesk $adminExtras"],
    'org RECEPTIONIST' => [OrganizationRole::Receptionist, $frontDesk],
    'ACCOUNTANT' => [OrganizationRole::Accountant, 'tenant:read invoice:read payment:record report:read'],
    'org DOCTOR' => [OrganizationRole::Doctor, 'tenant:read chamber:read patient:read appointment:read appointment:consult clinical:read clinical:write report:read prescription:read prescription:write sync:use'],
    'PRACTICE_OWNER' => [PracticeRole::Owner, "$frontDesk tenant:update member:manage chamber:manage schedule:manage report:read appointment:consult clinical:read clinical:write billing:manage invoice:read prescription:read prescription:write sync:manage"],
    'practice RECEPTIONIST' => [PracticeRole::Receptionist, $frontDesk],
]);

it('grants each role exactly its spec permissions', function (OrganizationRole|PracticeRole $role, string $expected) {
    $actual = array_map(fn (Permission $p) => $p->value, Permissions::for($role));

    expect($actual)->toEqualCanonicalizing(explode(' ', $expected))
        ->and($actual)->toHaveCount(count(array_unique($actual)));
})->with('role matrix');

it('defines exactly the 26 spec permissions', function () {
    $spec = [
        'tenant:read', 'tenant:update', 'billing:manage', 'branch:manage', 'department:manage',
        'member:read', 'member:manage', 'chamber:read', 'chamber:manage', 'schedule:manage',
        'patient:create', 'patient:read', 'patient:update', 'clinical:read', 'clinical:write',
        'appointment:read', 'appointment:create', 'appointment:manage', 'appointment:consult',
        'report:read', 'prescription:read', 'prescription:write', 'invoice:read', 'payment:record',
        'sync:use', 'sync:manage',
    ];

    expect(array_map(fn (Permission $p) => $p->value, Permission::cases()))
        ->toHaveCount(26)
        ->toEqualCanonicalizing($spec);
});

it('gives clinical and prescription rights to no org role except doctor', function () {
    foreach (OrganizationRole::cases() as $role) {
        $clinical = collect(Permissions::for($role))
            ->filter(fn ($p) => str_starts_with($p->value, 'clinical:') || str_starts_with($p->value, 'prescription:'));
        expect($clinical->isNotEmpty())->toBe($role === OrganizationRole::Doctor);
    }
});
