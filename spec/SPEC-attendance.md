# Spec: Attendance Module — V1

> **Module ID:** `attendance` (see [capability-map.md](./capability-map.md))  
> **Depends on:** `members`, `memberships`  
> **Depended on by:** `dashboard`, `member-portal`

## Objective
Provide fast member check-in/check-out (by member search or `member_code` / QR ID) and visit history tracking.

## Domain & Schema
- `AttendanceLog`: `id`, `member_id` (FK), `checked_in_at` (datetime), `checked_out_at` (datetime nullable), `checked_in_by` (FK `users.id` nullable), `method` (`manual`, `qr`)

## Boundary Contract
- `AttendanceService::checkIn(Member $member, ?User $staff = null, string $method = 'manual'): AttendanceLog` (rejects non-active members or members without an active subscription unless overridden; prevents duplicate open check-in)
- `AttendanceService::checkOut(AttendanceLog $log): AttendanceLog`

## Routes & RBAC
- `/attendance`: `admin`, `staff` can view today's check-ins/history, search or scan `member_code`, check in, and check out.
- `trainer` and `member` receive `403` on `/attendance*`.

## Success Criteria
1. `admin`/`staff` can check in an active member with an active subscription by `member_code` or member selection.
2. Checking in an expired/frozen member or a member without an active subscription returns a clear validation error.
3. `admin`/`staff` can check out an open attendance log, recording `checked_out_at`.
