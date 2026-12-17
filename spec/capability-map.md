# Capability Map: Gym Management System (V1)

| Module id | Responsibility | Depends on |
|---|---|---|
| `identity` | Staff, trainer, and member accounts, roles (`admin`, `staff`, `trainer`, `member`), authentication | — |
| `members` | Member profiles, emergency contacts, membership status (`active`, `frozen`, `expired`) | `identity` |
| `memberships` | Membership plans, subscriptions, renewals, manual payment/invoice tracking | `members` |
| `classes` | Group class schedules, trainer assignment, capacity, member bookings | `identity`, `members` |
| `attendance` | Member check-in/check-out (search or QR/ID), visit history | `members`, `memberships` |
| `dashboard` | Staff/admin KPIs (active members, revenue summary, daily check-ins, expiring plans) | `memberships`, `attendance`, `classes` |
| `member-portal` | Member self-service UI (view plan & payment history, browse & book/cancel classes, view attendance & check-in QR) | `identity`, `memberships`, `classes`, `attendance` |

**Build order:** `identity` → `members` → `memberships`, `classes` → `attendance` → `dashboard`, `member-portal`

## Architecture Decisions
- **Stack:** Laravel (PHP 8.2+) + Vue 3 (TypeScript)
- **Project Root:** `/home/rile/.gemini/antigravity/scratch/gym-management-system`

## Out of Scope (V2 Backlog)
- Automated online payment gateway (e.g., Stripe webhooks)
- Equipment inventory & maintenance tracking
- Personal training 1-on-1 session packages & billing
- Automated email/SMS notifications
- Native mobile app
