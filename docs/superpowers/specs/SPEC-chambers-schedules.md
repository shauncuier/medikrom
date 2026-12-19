# Spec: chambers-schedules — V1

Status: **approved by default** 2026-12-20 (owner: "complete major part as soon as possible"; same rule as the earlier modules). Module id: `chambers-schedules` ([capability map](capability-map.md)). Depends on `workspaces`, `doctor-profile`, `audit-log`.
Sources: [`BUILD-SPEC.md`](../../BUILD-SPEC.md) §9.2–9.3 (`chambers`, `doctor_chambers`, `chamber_schedules`, `chamber_holidays`, `doctor_leaves`), §11, §12.2; [`USER-FLOWS.md`](../../USER-FLOWS.md) **F5**, F1 steps 6–7; [`ROADMAP.md`](../../ROADMAP.md) Phase 3A; [`PROJECT-ANALYSIS.md`](../../PROJECT-ANALYSIS.md) §5 (serial mode first, slot mode later).

## Assumptions

1. **Practice workspaces only.** Organization chambers (many doctors, branches) arrive with `organizations`; the tables already carry both tenant columns so nothing has to move.
2. **Serial mode only** in the UI. `chamber_schedules.mode` exists (default `serial`) so slot mode can be added without a migration; the server refuses `slot` for now.
3. **No sessions or bookings yet.** Holidays and leave are stored and exposed through one read API (`ChamberCalendar`) that `front-desk` and `online-booking` will call; "notify booked patients" is stored and acted on once bookings exist.
4. **Booking rules** (`online_booking_enabled`, cut-offs, `max_advance_days`, guest booking, auto-confirm) are added by `online-booking`, not here. V1 keeps only fee and follow-up fee on `doctor_chambers`.
5. **Plan limits** (Free = 1 chamber) are enforced by `billing`'s `Entitlements`; nothing is limited here.
6. **Onboarding steps 6–7** (first chamber and schedule inside the wizard) are deferred; the dashboard empty state links to Settings → Chambers instead.

## Objective

Let a doctor (or a co-owner) record where and when the doctor sits — chambers with fees, weekly serial sessions with capacity, chamber holidays and the doctor's leave — so the front desk can open the right session each evening and patients can later book against it.

## Behaviour

### Who

- Read: `chamber:read` (owners and receptionists). Manage chambers and holidays: `chamber:manage`. Manage schedules and leave: `schedule:manage`. Others get 403; organization workspaces get 404.
- The doctor is always the practice's doctor (`practice_doctor_id`).

### Chambers (Settings → Chambers)

- List: name, type, district, serial phone, fee, weekly hours summary ("Sat, Mon, Wed · 5:00–9:00 PM"), archived ones collapsed at the end.
- Add / edit: name (≤ 120, SafeName), type (private chamber, clinic, hospital, diagnostic centre), address (≤ 255), district (64-district list, EN/BN), area/city (≤ 80, optional), serial phone (Bangladesh mobile or landline, optional), fee and follow-up fee (whole taka, 0–100 000; follow-up optional).
- Archive / restore instead of delete (bookings will reference chambers). Archiving keeps schedules but marks them inactive for booking; restoring re-checks schedule overlaps and refuses with the clash named.
- Audited: `chamber.created`, `chamber.updated` (changed field names only), `chamber.archived`, `chamber.restored`.

### Weekly schedules (on the chamber page)

- Add: days as chips **Sat → Fri**, start and end time (local Asia/Dhaka, 15-minute steps, end after start, same day, ≥ 30 min), serial capacity (1–300), reserved online serials (0..capacity, optional; stored for `online-booking`). One schedule row per selected day; all or nothing.
- Preview line before saving: "Saturday 5:00 PM – 9:00 PM, up to 40 serials".
- **Overlap guard:** a doctor cannot have two active schedules on the same weekday whose times overlap (touching ends are allowed), across all of the doctor's chambers. Checked in a transaction holding a row lock on the doctor profile, so two parallel saves cannot both pass. The error names the clash: "Clashes with Popular Diagnostic, Saturday 4:00–6:00 PM".
- Edit a schedule (all fields) and delete it. Until sessions exist nothing else depends on a schedule; `front-desk` will change delete to "end from date" and add the "existing serials keep their numbers" warning.
- Audited: `schedule.created` (count), `schedule.updated`, `schedule.deleted`; metadata ids and weekday only.

### Chamber holidays (on the chamber page)

- Add a date (today or later, within 1 year) with an optional short reason (≤ 120, not audited). One per chamber per date. Remove an upcoming holiday. Past holidays are listed read-only (last 30 days).
- Audited: `chamber.holiday_added`, `chamber.holiday_removed`.

### Doctor leave (Settings → Leave)

- Add a date range (start today or later, end ≥ start, ≤ 90 days long) with an optional reason (≤ 120, not audited) and a "notify booked patients" toggle (default on; stored). Ranges may not overlap another leave. Remove upcoming or current leave (current leave is shortened to end yesterday instead of deleted).
- Audited: `doctor.leave_added`, `doctor.leave_removed`.

### Calendar API (for later modules)

- `ChamberCalendar::closure(DoctorChamber, CarbonImmutable $date): ?ClosureReason` → `Holiday`, `Leave`, `Archived` or null; `ChamberCalendar::schedulesOn(DoctorChamber, $date)` → active schedules for that weekday when not closed.

### Data (all tenant-owned: `BelongsToTenant`, both tenant columns)

- `chambers`: id, tenant columns, name, type, address, district, area, serial_phone, archived_at, timestamps.
- `doctor_chambers`: id, tenant columns, doctor_profile_id, chamber_id (unique pair), fee, follow_up_fee, timestamps.
- `chamber_schedules`: id, tenant columns, doctor_chamber_id, weekday (0 = Sunday … 6 = Saturday, Carbon numbering), start_time, end_time (`HH:MM`), mode (`serial`), slot_minutes (null), capacity, online_serials (null), timestamps. Index (doctor_chamber_id, weekday).
- `chamber_holidays`: id, tenant columns, chamber_id, date, reason, timestamps; unique (chamber_id, date).
- `doctor_leaves`: id, tenant columns, doctor_profile_id, starts_on, ends_on, reason, notify_patients, timestamps.

## Project Structure

```
app/Domain/Chambers/   Models/{Chamber,DoctorChamber,ChamberSchedule,ChamberHoliday}.php, ChamberType.php, District.php,
                       Actions/{SaveChamber,ArchiveChamber,RestoreChamber,AddSchedules,UpdateSchedule,DeleteSchedule,AddHoliday,RemoveHoliday}.php,
                       ScheduleOverlap.php, ChamberCalendar.php, ClosureReason.php
app/Domain/Doctors/    Models/DoctorLeave.php, Actions/{AddLeave,RemoveLeave}.php
app/Http/Controllers/Chambers/  ChamberController, ScheduleController, HolidayController, LeaveController
resources/js/pages/settings/chambers/{index,show}.tsx, settings/leave.tsx
resources/js/components/weekday-chips.tsx, schedule-form.tsx
tests/Feature/Chambers/*, e2e/chambers.spec.ts
```

## Testing Strategy

Feature: permissions per route (owner, receptionist read-only, other practice 404, organization 404, guest redirect); chamber validation (district list, phone formats, fees); archive/restore incl. restore refused on overlap; schedule validation (times, capacity, online serials ≤ capacity, slot mode refused); overlap guard across chambers, same chamber, touching ends allowed, edit excluding itself, all-or-nothing multi-day; holiday and leave rules (past dates, duplicates, overlap, current leave shortened); `ChamberCalendar` closures; audit rows without names, reasons or phone numbers; tenant isolation of every model. E2E: a doctor on a 360 px phone in Bangla adds a chamber and a Sat/Mon/Wed schedule, sees the clash error for an overlapping one in a second chamber, adds a holiday and a leave; axe on every screen.

## Boundaries

- **Always:** tenant scoping on every new table; audit every change; EN/BN copy; times shown in Asia/Dhaka; status never colour-only; 44 px targets.
- **Ask first:** deleting chambers outright; changing the weekday numbering; slot mode; any patient-facing exposure of chambers (that is `public-directory`).
- **Never:** reuse or renumber serials (no serials exist yet; the rule binds `front-desk`).

## Success Criteria

1. A doctor adds a chamber and a weekly schedule from a phone in Bangla in under 2 minutes.
2. Overlapping schedules across chambers are refused with the clash named, also under two parallel requests.
3. Holidays and leave are visible through `ChamberCalendar` for a given date.
4. Receptionists can view but not change chambers; other workspaces cannot see them.
5. Gate green; STATUS and capability map updated.

## Out of Scope

Sessions, serials, bookings and notifications to booked patients (`front-desk`, `online-booking`); slot mode; booking rules; organization chambers and branches (`organizations`); plan limits (`billing`); public listing (`public-directory`); onboarding wizard steps 6–7.

## Implementation notes

Built 2026-12-20 on branch `chambers-schedules`. Code: `app/Domain/Chambers/` (`Models/`, `Actions/{SaveChamber,ArchiveChamber,ManageSchedules,ManageHolidays}`, `ScheduleOverlap`, `ChamberCalendar`, `ClosureReason`, `ChamberType`, `District`, `SerialPhone`, `ScheduleMode`, `Weekday`), `app/Domain/Doctors/{Models/DoctorLeave,Actions/ManageLeave}.php`, `app/Http/Controllers/Chambers/`, `app/Http/Requests/Chambers/`, pages `settings/chambers/{index,show}`, `settings/leave`, components `chamber-form`, `schedule-form`, `weekday-chips`, `native-select`, `lib/schedule.ts`; tests `tests/Feature/Chambers/*`, `e2e/chambers.spec.ts`.

- **Actions:** grouped by subject (`ManageSchedules::add/update/delete`, `ManageHolidays::add/remove`, `ManageLeave::add/remove`, `ArchiveChamber::archive/restore`) instead of one class per verb as the project structure above lists.
- **Weekdays** use Carbon numbering (0 = Sunday … 6 = Saturday) in the database; screens and summaries order them Saturday first.
- **Times** are stored as `HH:MM` strings in Asia/Dhaka wall time, quarter hours only, same day. Sittings that only touch (one ends 17:00, the next starts 17:00) are allowed.
- **Locking:** every schedule add or edit and every restore locks the doctor's `doctor_profiles` row first, so two parallel saves that would clash are serialised and the second is refused.
- **Archived chambers** are left out of the overlap check and refuse schedule changes (`app.chambers.archived_locked`); restoring re-runs the check against the chamber's own sittings.
- **Holidays** on the chamber page show the last 30 days (marked Past, not removable) and everything ahead.
- **Serial phone:** a mobile number is stored as `+8801…` (Bangla digits and spaces accepted), a landline in national form (`029123456`, `0721776655`).
- **Throttles:** `chambers` (chamber and holiday writes) and `schedules` (schedule and leave writes), 30 a minute each.
- **E2E** signs the doctor in in English (the clash message is checked word for word) and checks the receptionist's read-only view in Bangla, rather than doing the whole flow in Bangla.
