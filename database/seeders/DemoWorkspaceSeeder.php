<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\UserRole;
use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Notifications\Notifications\InvitationSent;
use App\Domain\Organizations\Models\Organization;
use App\Domain\Organizations\Models\OrganizationMember;
use App\Domain\Organizations\OrganizationRole;
use App\Domain\Organizations\OrganizationType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        $clinic = Organization::firstOrCreate(
            ['name' => 'Demo Clinic', 'is_demo' => true],
            ['type' => OrganizationType::Clinic, 'is_active' => true],
        );

        $owner = $this->user('Demo Owner', 'owner@example.com');
        $admin = $this->user('Demo Admin', 'admin@example.com');
        $reception = $this->user('Demo Receptionist', 'reception@example.com');
        $accounts = $this->user('Demo Accountant', 'accounts@example.com');
        $doctor = $this->user('Dr. Demo', 'doctor@example.com');
        $patient = $this->user('Demo Patient', 'patient@example.com');
        // Platform staff: reviews doctor verifications at /admin/verifications.
        $superAdmin = $this->user('Demo Super Admin', 'superadmin@example.com');

        $this->joinClinic($clinic, $owner, OrganizationRole::Owner);
        $this->joinClinic($clinic, $admin, OrganizationRole::Admin);
        $this->joinClinic($clinic, $reception, OrganizationRole::Receptionist);
        $this->joinClinic($clinic, $accounts, OrganizationRole::Accountant);
        $this->joinClinic($clinic, $doctor, OrganizationRole::Doctor);

        $practice = DoctorProfile::firstOrCreate(
            ['user_id' => $doctor->id],
            ['display_name' => "Dr. Demo's Practice", 'is_demo' => true],
        );

        $this->joinPractice($practice, $doctor, PracticeRole::Owner);
        $this->joinPractice($practice, $reception, PracticeRole::Receptionist);

        UserRole::firstOrCreate(['user_id' => $doctor->id, 'role' => PlatformRole::Doctor]);
        UserRole::firstOrCreate(['user_id' => $patient->id, 'role' => PlatformRole::Patient]);
        UserRole::firstOrCreate(['user_id' => $superAdmin->id, 'role' => PlatformRole::SuperAdmin]);

        // Written straight to the inbox: notify() would also queue an email.
        $admin->notifications()->firstOrCreate(
            ['type' => InvitationSent::EVENT],
            ['id' => (string) Str::uuid(), 'data' => [
                'event' => InvitationSent::EVENT,
                'variables' => ['workspace' => $practice->display_name, 'inviter' => $doctor->name, 'link' => url('/workspaces')],
            ]],
        );
    }

    private function user(string $name, string $email): User
    {
        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->forceFill([
                'name' => $name,
                'password' => 'password',
                'email_verified_at' => now(),
                'is_demo' => true,
            ])->save();
        }

        return $user;
    }

    private function joinClinic(Organization $clinic, User $user, OrganizationRole $role): void
    {
        OrganizationMember::firstOrCreate(
            ['organization_id' => $clinic->id, 'user_id' => $user->id],
            ['role' => $role],
        );
    }

    private function joinPractice(DoctorProfile $practice, User $user, PracticeRole $role): void
    {
        PracticeMember::firstOrCreate(
            ['practice_doctor_id' => $practice->id, 'user_id' => $user->id],
            ['role' => $role],
        );
    }
}
