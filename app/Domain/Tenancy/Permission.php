<?php

namespace App\Domain\Tenancy;

enum Permission: string
{
    case TenantRead = 'tenant:read';
    case TenantUpdate = 'tenant:update';
    case BillingManage = 'billing:manage';
    case BranchManage = 'branch:manage';
    case DepartmentManage = 'department:manage';
    case MemberRead = 'member:read';
    case MemberManage = 'member:manage';
    case ChamberRead = 'chamber:read';
    case ChamberManage = 'chamber:manage';
    case ScheduleManage = 'schedule:manage';
    case PatientCreate = 'patient:create';
    case PatientRead = 'patient:read';
    case PatientUpdate = 'patient:update';
    case ClinicalRead = 'clinical:read';
    case ClinicalWrite = 'clinical:write';
    case AppointmentRead = 'appointment:read';
    case AppointmentCreate = 'appointment:create';
    case AppointmentManage = 'appointment:manage';
    case AppointmentConsult = 'appointment:consult';
    case ReportRead = 'report:read';
    case PrescriptionRead = 'prescription:read';
    case PrescriptionWrite = 'prescription:write';
    case InvoiceRead = 'invoice:read';
    case PaymentRecord = 'payment:record';
    case SyncUse = 'sync:use';
    case SyncManage = 'sync:manage';
}
