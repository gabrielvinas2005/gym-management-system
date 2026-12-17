# Implementation Plan: Members Module — V1

Source spec: [SPEC-members.md](../spec/SPEC-members.md)  
Capability map: [capability-map.md](../spec/capability-map.md)

## Overview

Build the `members` module on top of the shipped `identity` module (`User`, `UserRole`, `EnsureUserHasRole`, `IdentityService`). The module introduces `MemberStatus` (`active`, `frozen`, `expired`), the `members` table and `Member` model (with auto-generated `MEM-XXXXXX` `member_code` and `scopeSearch`), `MemberService` for transactional `User` + `Member` creation via `IdentityService::provisionMemberUser()`, role-scoped `/members` Inertia routes (`admin`/`staff` full CRUD, `trainer` read-only, `member` forbidden), and Vue 3 TypeScript pages (`Index`, `Create`, `Show`, `Edit`) linked from `AuthenticatedLayout.vue`.

## Architecture Decisions

- **Transactional Provisioning via `MemberService`:** Creating a member wraps `IdentityService::provisionMemberUser()` and `Member::create()` inside `DB::transaction()` so a failure in either step leaves no orphaned `User` or `Member` record.
- **Auto-Generated `member_code`:** `MemberService` (or `Member::generateUniqueCode()`) generates a unique `MEM-XXXXXX` uppercase alphanumeric code on creation, avoiding sequential ID collisions and providing a ready-to-use identifier for the downstream `attendance` module.
- **Route-Level RBAC:** `/members/create`, `POST /members`, `/members/{member}/edit`, and `PUT /members/{member}` use `role:admin,staff`, while `/members` and `/members/{member}` use `role:admin,staff,trainer` (defined after `/members/create` so `create` is not captured as `{member}`).

## Dependency Graph

```text
Task 1: MemberStatus Enum, members Migration, Member Model & Factory
  ├── Task 2: MemberService (Transactional Provisioning & Code Generation)
  └── Task 3: MemberController, FormRequests, Routes & TS Types (Index & Show — Read Path)
        └── Task 4: Member Creation Flow (StoreMemberRequest, Create.vue, Nav Link)
              └── Task 5: Member Edit & Status Transition Flow (UpdateMemberRequest, Edit.vue)
```

## Task List

See [todo.md](./todo.md) for full acceptance criteria, verification commands, and file lists.

### Phase 1: Foundation & Boundary
- [ ] Task 1: Implement `MemberStatus` enum, `members` migration, `Member` model (`scopeSearch`, `isActive`) & factory
- [ ] Task 2: Implement `MemberService` for transactional `User` + `Member` provisioning and `MEM-XXXXXX` code generation

### Checkpoint: Foundation
- [ ] Unit tests for `MemberStatus` and `MemberService` pass, Pint passes

### Phase 2: Directory, Detail & CRUD UI
- [ ] Task 3: Implement `Members` read path (`Index`, `Show`), `AuthenticatedLayout` nav link, and `trainer` read-only RBAC
- [ ] Task 4: Implement member registration flow (`Create`, `Store`, `StoreMemberRequest`)
- [ ] Task 5: Implement member edit & status transition flow (`Edit`, `Update`, `UpdateMemberRequest`)

### Checkpoint: Complete
- [ ] All `SPEC-members.md` success criteria verified (`php artisan test`, `npm run test -- --run`, `npx vue-tsc --noEmit`, `npm run build`, `./vendor/bin/pint --test`, `npm run lint`)

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| `/members/{member}` route matching `/members/create` | High | Register `/members/create` before `/members/{member}` in `routes/web.php` and verify both `trainer` (403 on `/members/create`) and `staff` (200 on `/members/create`) in feature tests. |
| Orphaned `User` record if `Member` insert fails | Med | Wrap `IdentityService::provisionMemberUser()` + `Member::create()` in `DB::transaction()` inside `MemberService`. |
| Exposing `User` password/remember_token in member props | High | Explicitly map member + user fields (`id`, `name`, `email`) in controller responses and assert absence of `password` in feature tests. |
