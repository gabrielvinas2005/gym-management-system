# Spec: Member Portal Module — V1

> **Module ID:** `member-portal` (see [capability-map.md](./capability-map.md))  
> **Depends on:** `identity`, `memberships`, `classes`, `attendance`

## Objective
Provide the member self-service UI at `/portal` where logged-in `member` users can view their `member_code` (for QR/ID check-in), active plan & payment history, browse & book/cancel upcoming classes, and view their attendance history.

## Routes & RBAC
- `GET /portal` (`auth,role:member`): `MemberPortalController::index()`
- `POST /portal/classes/{gymClass}/book` (`auth,role:member`): `MemberPortalController::book()`
- `DELETE /portal/bookings/{booking}` (`auth,role:member`): `MemberPortalController::cancel()` (verifies booking belongs to the authenticated member)

## Success Criteria
1. Logged-in `member` sees their `member_code`, current subscription, payment history, upcoming classes, and recent attendance logs on `/portal`.
2. `member` can book an available upcoming class and cancel their own booking; cannot cancel another member's booking (`403`).
3. Staff-side roles (`admin`, `staff`, `trainer`) receive `403` on `/portal*`.
