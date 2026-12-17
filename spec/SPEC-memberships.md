# Spec: Memberships Module — V1

> **Module ID:** `memberships` (see [capability-map.md](./capability-map.md))  
> **Depends on:** `members` ([SPEC-members.md](./SPEC-members.md))  
> **Depended on by:** `attendance`, `dashboard`, `member-portal`

## Objective
Manage membership plans, member subscriptions, renewals, and manual payment/invoice tracking.

## Domain & Schema
- `MembershipPlan`: `id`, `name`, `description`, `duration_days`, `price_cents`, `is_active`
- `SubscriptionStatus` enum: `active`, `expired`, `cancelled`
- `Subscription`: `id`, `member_id` (FK), `membership_plan_id` (FK), `starts_at` (date), `ends_at` (date), `status` (`SubscriptionStatus`), `notes`
- `PaymentMethod` enum: `cash`, `card`, `bank_transfer`, `other`
- `Payment`: `id`, `subscription_id` (FK), `member_id` (FK), `amount_cents`, `payment_method`, `paid_at` (datetime), `reference_number`, `recorded_by` (FK `users.id`)

## Boundary Contract
- `MembershipService::subscribe(Member $member, MembershipPlan $plan, ?Carbon $startsAt = null, ?array $paymentData = null, ?User $recordedBy = null): Subscription`
- `MembershipService::renew(Subscription $subscription, ?MembershipPlan $plan = null, ?array $paymentData = null, ?User $recordedBy = null): Subscription`
- `Member::activeSubscription()` / `Subscription::isCurrentlyActive(): bool` (status is `active` and `ends_at >= today`)

## Routes & RBAC
- `/membership-plans*` (`admin`, `staff` CRUD; `admin` can deactivate plans)
- `/subscriptions*` (`admin`, `staff` list/create/renew/cancel/record payment)

## Success Criteria
1. `admin`/`staff` can create, edit, and deactivate membership plans.
2. `admin`/`staff` can assign or renew a subscription for a member, computing `ends_at = starts_at + duration_days`, setting `member.status = active`, and optionally recording a manual payment.
3. `member` and `trainer` receive `403` on `/membership-plans*` and `/subscriptions*`.
