# Spec: Dashboard Module — V1

> **Module ID:** `dashboard` (see [capability-map.md](./capability-map.md))  
> **Depends on:** `memberships`, `attendance`, `classes`

## Objective
Replace the placeholder `/dashboard` with live staff/admin KPIs: active members count, monthly revenue summary, today's check-ins, expiring plans (within 7 days), and upcoming classes.

## Routes & RBAC
- `GET /dashboard` (`auth,role:admin,staff,trainer`): `DashboardController` aggregates metrics from `Member`, `Subscription`, `Payment`, `AttendanceLog`, and `GymClass`.

## Success Criteria
1. `/dashboard` renders real counts/totals from the database (active members, monthly revenue, today's check-ins, expiring subscriptions, upcoming classes).
2. `member` receives `403` on `/dashboard`.
