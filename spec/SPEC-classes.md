# Spec: Classes Module — V1

> **Module ID:** `classes` (see [capability-map.md](./capability-map.md))  
> **Depends on:** `identity`, `members`  
> **Depended on by:** `dashboard`, `member-portal`

## Objective
Manage group fitness class templates/schedules, trainer assignments, capacity limits, and member class bookings.

## Domain & Schema
- `GymClass`: `id`, `title`, `description`, `trainer_id` (FK `users.id`), `starts_at` (datetime), `duration_minutes`, `capacity`, `location`, `status` (`scheduled`, `cancelled`, `completed`)
- `BookingStatus` enum: `confirmed`, `cancelled`, `attended`
- `ClassBooking`: `id`, `gym_class_id` (FK), `member_id` (FK), `status` (`BookingStatus`), `booked_at` (datetime), unique `(gym_class_id, member_id)` for active bookings or single row updated on cancel/rebook

## Boundary Contract
- `ClassBookingService::book(GymClass $gymClass, Member $member): ClassBooking` (enforces capacity, prevents duplicate confirmed booking, rejects cancelled/past classes)
- `ClassBookingService::cancel(ClassBooking $booking): ClassBooking`

## Routes & RBAC
- `/classes`: `admin`, `staff`, `trainer` can view schedule & class roster; `admin`, `staff` can create/edit/cancel classes and book/cancel members.
- `member` receives `403` on `/classes*` (members use `/portal` in `member-portal`).

## Success Criteria
1. `admin`/`staff` can create, edit, and cancel group classes assigned to a `trainer` user.
2. `admin`/`staff` can book a member into a class and cancel a booking; booking beyond `capacity` throws validation error.
3. `trainer` can view `/classes` and `/classes/{gymClass}` (read-only) and gets `403` on create/edit/book.
