<?php

namespace App\Domain\Tenancy;

use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\OrganizationRole;

final class Permissions
{
    /** @var list<Permission> */
    public const FRONT_DESK = [
        Permission::TenantRead,
        Permission::ChamberRead,
        Permission::MemberRead,
        Permission::PatientCreate,
        Permission::PatientRead,
        Permission::PatientUpdate,
        Permission::AppointmentRead,
        Permission::AppointmentCreate,
        Permission::AppointmentManage,
        Permission::SyncUse,
    ];

    /** @return list<Permission> sorted by value, without duplicates */
    public static function for(OrganizationRole|PracticeRole $role): array
    {
        $admin = [
            ...self::FRONT_DESK,
            Permission::TenantUpdate,
            Permission::BranchManage,
            Permission::DepartmentManage,
            Permission::MemberManage,
            Permission::ChamberManage,
            Permission::ScheduleManage,
            Permission::ReportRead,
            Permission::SyncManage,
        ];

        $permissions = match ($role) {
            OrganizationRole::Owner => [...$admin, Permission::BillingManage, Permission::InvoiceRead],
            OrganizationRole::Admin => $admin,
            OrganizationRole::Receptionist, PracticeRole::Receptionist => self::FRONT_DESK,
            OrganizationRole::Accountant => [
                Permission::TenantRead,
                Permission::InvoiceRead,
                Permission::PaymentRecord,
                Permission::ReportRead,
            ],
            OrganizationRole::Doctor => [
                Permission::TenantRead,
                Permission::ChamberRead,
                Permission::PatientRead,
                Permission::AppointmentRead,
                Permission::AppointmentConsult,
                Permission::ClinicalRead,
                Permission::ClinicalWrite,
                Permission::ReportRead,
                Permission::PrescriptionRead,
                Permission::PrescriptionWrite,
                Permission::SyncUse,
            ],
            PracticeRole::Owner => [
                ...self::FRONT_DESK,
                Permission::TenantUpdate,
                Permission::MemberManage,
                Permission::ChamberManage,
                Permission::ScheduleManage,
                Permission::ReportRead,
                Permission::AppointmentConsult,
                Permission::ClinicalRead,
                Permission::ClinicalWrite,
                Permission::BillingManage,
                Permission::InvoiceRead,
                Permission::PrescriptionRead,
                Permission::PrescriptionWrite,
                Permission::SyncManage,
            ],
        };

        $unique = array_unique($permissions, SORT_REGULAR);
        usort($unique, fn (Permission $a, Permission $b) => $a->value <=> $b->value);

        return $unique;
    }
}
