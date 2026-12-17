# Spec: Members Module — V1

> **Module ID:** `members` (see [capability-map.md](./capability-map.md))  
> **Depends on:** `identity` ([SPEC-identity.md](./SPEC-identity.md))  
> **Depended on by:** `memberships`, `classes`, `attendance`

## Objective

Manage gym member profiles, emergency contacts, and membership lifecycle status (`active`, `frozen`, `expired`), linking each member profile to a `member`-role `User` account provisioned via `IdentityService::provisionMemberUser()`.

### User Stories
- As an `admin` or `staff`, I can view and search/filter the member directory by name, email, member code, or status.
- As an `admin` or `staff`, I can register a new member, creating their member profile and provisioning their `member` user account atomically.
- As an `admin` or `staff`, I can view a member's full profile (contact details, emergency contact, status, join date) and update their information or status (`active`, `frozen`, `expired`).
- As a `trainer`, I can view the member directory and member profiles (read-only) without creating or modifying member records.

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 13.x, Inertia.js (`inertiajs/inertia-laravel`)
- **Frontend:** Vue 3 (Composition API, `<script setup lang="ts">`), TypeScript 5.x, Tailwind CSS v4, `@inertiajs/vue3`
- **Database:** PostgreSQL / SQLite compatible
- **Testing & Linting:** Pest PHP, Vitest + `@vue/test-utils`, Laravel Pint, ESLint, `vue-tsc`

## Commands

```bash
# Build & Typecheck
npm run build
npx vue-tsc --noEmit

# Tests
php artisan test --filter=Members
npm run test -- --run

# Lint / Format
./vendor/bin/pint --test
npm run lint
```

## Project Structure

```text
app/
├── Enums/MemberStatus.php                 # Enum: active, frozen, expired
├── Http/
│   ├── Controllers/Members/MemberController.php
│   └── Requests/Members/
│       ├── StoreMemberRequest.php
│       └── UpdateMemberRequest.php
├── Models/Member.php
└── Services/MemberService.php             # Transactional member + IdentityService provisioning
database/
├── factories/MemberFactory.php
└── migrations/                            # members table
resources/js/
├── Pages/Members/                         # Index.vue, Create.vue, Show.vue, Edit.vue
└── types/member.ts                        # Shared TypeScript interfaces
tests/
├── Feature/Members/                       # Pest feature tests (CRUD, RBAC, search/filter)
└── Unit/Members/                          # Pest unit tests (MemberStatus, MemberService)
resources/js/__tests__/                    # Vitest component tests
```

## Code Style

- **Backend:** `declare(strict_types=1);`, FormRequest validation, `MemberStatus` backed string enum, `DB::transaction()` in `MemberService` when coordinating `IdentityService` and `Member` creation.
- **Frontend:** Vue 3 `<script setup lang="ts">`, `AuthenticatedLayout`, typed props, Inertia `useForm` for mutations.

```php
<?php

declare(strict_types=1);

namespace App\Enums;

enum MemberStatus: string
{
    case Active = 'active';
    case Frozen = 'frozen';
    case Expired = 'expired';
}
```

## Testing Strategy

- **Backend (Pest):**
  - Unit tests for `MemberStatus` and `MemberService` (verifying atomic `User` + `Member` creation, `member_code` generation, and rollback on failure).
  - Feature tests for RBAC (`member` gets `403`, `trainer` has read-only access, `admin`/`staff` have full CRUD), search/status filtering, validation errors, and status transitions.
- **Frontend (Vitest):** Component tests for `Members/Index.vue` (rendering list, status badges, search input) and `Members/Create.vue` (form fields & submission).

## Boundaries

- **Always:**
  - Provision member `User` accounts exclusively through `IdentityService::provisionMemberUser()`.
  - Wrap `User` + `Member` creation in a database transaction.
  - Validate all inputs via `FormRequest` classes.
  - Run `php artisan test`, `npm run test -- --run`, `npx vue-tsc --noEmit`, `npm run build`, `./vendor/bin/pint --test`, and `npm run lint` before completing any task.
- **Ask first:**
  - Modifying the `users` table schema or `IdentityService` signature.
  - Adding new Composer or npm packages.
- **Never:**
  - Allow `member`-role users to access `/members*` staff management routes.
  - Expose user `password` or `remember_token` in member Inertia props.

## Boundary Contract (for Downstream Modules)

- **`MemberStatus` enum** (`active | frozen | expired`).
- **`Member` model** (`id`, `user_id`, `member_code`, `phone`, `date_of_birth`, `address`, `emergency_contact_name`, `emergency_contact_phone`, `status`, `joined_at`, `notes`) with `user()` relationship and `isActive(): bool` helper.
- **`Member::scopeSearch(Builder $query, ?string $term)`** for downstream `attendance` check-in lookup by name, email, or `member_code`.

## Success Criteria

1. Unauthenticated requests to `/members*` redirect to `/login`; `member`-role users receive HTTP `403`.
2. `trainer` users can view `/members` and `/members/{member}` (HTTP `200`) and receive HTTP `403` on create/store/edit/update routes.
3. `admin` and `staff` can create a member, which atomically creates a `User` (`role = member`) via `IdentityService::provisionMemberUser()` and a linked `Member` record with a unique `member_code`.
4. `admin` and `staff` can search members by name, email, or `member_code` and filter by `status`.
5. `admin` and `staff` can view, edit, and update a member's profile, emergency contact, and `status` (`active`, `frozen`, `expired`).
6. All Pest tests, Vitest tests, `vue-tsc --noEmit`, `npm run build`, `./vendor/bin/pint --test`, and `npm run lint` pass with zero errors.

## Out of Scope (Deferred to V2)

- Member profile photo / ID document uploads — deferred to V2.
- Public self-registration for members — V1 members are onboarded by `admin`/`staff`.
- Automated status updates when a membership expires — handled by `memberships` module when implemented.

## Resolved Decisions

1. `trainer` accounts have read-only access to `/members` and `/members/{member}` (HTTP `403` on create/store/edit/update).
2. `member_code` is auto-generated on creation (e.g., `MEM-XXXXXX` unique uppercase alphanumeric code) for future QR/ID check-in in `attendance`.
