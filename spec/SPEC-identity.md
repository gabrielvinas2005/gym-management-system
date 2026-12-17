# Spec: Identity Module — V1

> **Module ID:** `identity` (see [capability-map.md](./capability-map.md))  
> **Depends on:** None  
> **Depended on by:** `members`, `classes`, `member-portal`

## Objective

Provide authentication, user accounts, and role-based access control (RBAC) for all Gym Management System users (`admin`, `staff`, `trainer`, and `member`).

### User Stories
- As a user (admin, staff, trainer, or member), I can log in with email and password and log out securely via session-based authentication.
- As an authenticated user, I am routed to the appropriate home view after login (`/dashboard` for `admin`/`staff`/`trainer`, `/portal` for `member`).
- As an `admin`, I can create, view, edit, and deactivate `staff` and `trainer` accounts so employees have scoped access.
- As an `admin` or `staff`, I can trigger account provisioning for a new member (via the boundary service used by the `members` module).
- As any user, I can update my own profile name/password and reset a forgotten password.

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 11.x/12.x, Inertia.js (`inertiajs/inertia-laravel`)
- **Frontend:** Vue 3 (Composition API, `<script setup lang="ts">`), TypeScript 5.x, Tailwind CSS, `@inertiajs/vue3`
- **Database:** SQLite (local dev & tests); compatible with PostgreSQL/MySQL
- **Testing & Linting:** Pest PHP (feature/unit tests), Vitest + `@vue/test-utils` (frontend), Laravel Pint (PHP formatting), ESLint/TypeScript (`vue-tsc`)

## Commands

```bash
# Development
php artisan serve
npm run dev

# Build
npm run build
npx vue-tsc --noEmit

# Tests
php artisan test --filter=Identity
npm run test -- --run

# Lint / Format
./vendor/bin/pint --test
npm run lint
```

## Project Structure

```text
app/
├── Enums/UserRole.php                  # Enum: admin, staff, trainer, member
├── Http/
│   ├── Controllers/Auth/               # Login, Logout, PasswordReset, Profile
│   ├── Controllers/Admin/UserController.php
│   ├── Middleware/EnsureUserHasRole.php
│   └── Requests/                       # FormRequest validation classes
├── Models/User.php
└── Services/IdentityService.php        # Boundary contract for downstream modules
database/
├── factories/UserFactory.php
└── migrations/                         # users table + role, is_active columns
resources/js/
├── Layouts/                            # AuthenticatedLayout.vue, GuestLayout.vue
├── Pages/Auth/                         # Login.vue, ForgotPassword.vue, ResetPassword.vue
├── Pages/Admin/Users/                  # Index.vue, Create.vue, Edit.vue
└── types/auth.ts                       # Shared TypeScript interfaces
tests/
├── Feature/Identity/                   # Pest feature tests (auth, RBAC, user CRUD)
└── Unit/Identity/                      # Pest unit tests (UserRole, IdentityService)
resources/js/__tests__/                 # Vitest component tests
spec/                                   # Capability map and module specs
```

## Code Style

- **Backend:** Strict types, FormRequest validation, `UserRole` backed string enum, thin controllers delegating to services when logic spans models.
- **Frontend:** Vue 3 `<script setup lang="ts">`, typed props/emits, Inertia `useForm` for mutations.

```php
<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Trainer = 'trainer';
    case Member = 'member';

    public function isStaffSide(): bool
    {
        return in_array($this, [self::Admin, self::Staff, self::Trainer], true);
    }
}
```

## Testing Strategy

- **Backend (Pest):** Feature tests under `tests/Feature/Identity/` covering login, logout, inactive-user rejection, role-based redirects, `EnsureUserHasRole` middleware (403 on unauthorized role), and admin user CRUD.
- **Frontend (Vitest):** Component tests for `Login.vue` form validation/submission states and role-aware navigation rendering.
- **Coverage expectation:** Every auth route, middleware rule, and `IdentityService` public method must have passing tests before marking a task done.

## Boundaries

- **Always:**
  - Validate all inputs via Laravel `FormRequest` classes.
  - Hash passwords with Laravel's `Hash` / `'hashed'` cast; never store or log plaintext passwords.
  - Regenerate session ID on login (`$request->session()->regenerate()`) and invalidate on logout.
  - Run `php artisan test` and `npx vue-tsc --noEmit` before completing any task.
- **Ask first:**
  - Adding new Composer or npm packages beyond standard Laravel/Inertia/Vue/Tailwind/Pest/Vitest.
  - Modifying the `users` table schema after initial migration is approved.
- **Never:**
  - Commit `.env` secrets or API keys.
  - Expose `password` or `remember_token` in Inertia shared props or JSON responses.
  - Delete or skip failing tests to make CI green.

## Boundary Contract (for Downstream Modules)

- **`UserRole` enum** (`admin | staff | trainer | member`) and `User::hasRole(...)` helper.
- **`role` route middleware** (e.g., `middleware('role:admin,staff')`) returning HTTP `403` when unauthorized.
- **`IdentityService::provisionMemberUser(string $name, string $email, ?string $password = null): User`** for the `members` module to create a `member`-role user account.
- **Inertia shared `auth.user`** prop: `{ id, name, email, role, is_active } | null`.

## Success Criteria

1. Unauthenticated requests to `/dashboard`, `/portal`, or `/admin/*` redirect to `/login`.
2. Valid login with `admin`/`staff`/`trainer` redirects to `/dashboard`; `member` redirects to `/portal`.
3. Deactivated users (`is_active = false`) cannot log in and receive a clear validation error.
4. A `member` or `staff` user hitting `/admin/users` receives HTTP `403`.
5. An `admin` can create, edit, and deactivate `staff` and `trainer` accounts through the UI.
6. `IdentityService::provisionMemberUser()` creates a `member` account and is covered by unit/feature tests.
7. All Pest tests, Vitest tests, and `vue-tsc --noEmit` pass with zero errors.

## Out of Scope (Deferred to V2)

- OAuth / social login (Google, Apple) — V1 uses email/password only.
- Two-factor authentication (2FA / TOTP) — deferred to V2.
- Public self-registration for members — V1 members are onboarded by staff or via `members` module.
- Granular per-permission matrix beyond the 4 fixed roles — V1 uses fixed `UserRole` enum.

## Open Questions

1. Should `trainer` accounts have access to `/dashboard` (read-only/own classes) or only their class schedule view? (Spec currently routes `trainer` to `/dashboard`.)
2. When staff/admin provisions a new member account, should V1 generate a temporary password or require setting an initial password?
