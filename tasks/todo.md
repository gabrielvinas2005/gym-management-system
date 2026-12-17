# Tasks: Members Module — V1

Source plan: [plan.md](./plan.md)  
Source spec: [SPEC-members.md](../spec/SPEC-members.md)

---

## Task 1: Implement `MemberStatus` enum, `members` migration, `Member` model & factory

**Description:** Create `App\Enums\MemberStatus` (`active`, `frozen`, `expired`), the `members` table migration (`user_id` FK, unique `member_code`, `phone`, `date_of_birth`, `address`, `emergency_contact_name`, `emergency_contact_phone`, `status`, `joined_at`, `notes`), `App\Models\Member` (`user()` relationship, `isActive()`, `scopeSearch()`, `scopeStatus()`), and `MemberFactory`.

**Acceptance criteria:**
- [ ] `MemberStatus` defines `Active`, `Frozen`, `Expired`.
- [ ] `Member::isActive()` returns `true` only when `status === MemberStatus::Active`.
- [ ] `Member::scopeSearch()` matches by `member_code`, `user.name`, or `user.email`.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=MemberModelTest`
- [ ] Lint/format: `./vendor/bin/pint --test`

**Dependencies:** None (depends on shipped `identity` module)

**Files likely touched:**
- `app/Enums/MemberStatus.php`
- `database/migrations/*_create_members_table.php`
- `app/Models/Member.php`
- `database/factories/MemberFactory.php`
- `tests/Unit/Members/MemberModelTest.php`

**Estimated scope:** Medium (5 files)

---

## Task 2: Implement `MemberService` for transactional provisioning and `MEM-XXXXXX` code generation

**Description:** Create `App\Services\MemberService` with `createMember(array $data): Member` that wraps `IdentityService::provisionMemberUser()` and `Member::create()` in `DB::transaction()`, generating a unique `MEM-XXXXXX` `member_code` and defaulting `status` to `MemberStatus::Active` and `joined_at` to today if omitted.

**Acceptance criteria:**
- [ ] `MemberService::createMember()` creates both a `User` (`UserRole::Member`) and a linked `Member` with a `MEM-XXXXXX` code.
- [ ] If `Member` creation fails, the `User` creation is rolled back by the transaction.
- [ ] Unit tests cover explicit/null password and generated `member_code` format.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=MemberServiceTest`
- [ ] Lint/format: `./vendor/bin/pint --test`

**Dependencies:** Task 1

**Files likely touched:**
- `app/Services/MemberService.php`
- `tests/Unit/Members/MemberServiceTest.php`

**Estimated scope:** Small (2 files)

---

## Checkpoint: Foundation (After Tasks 1–2)
- [ ] `php artisan test --filter=Members` passes
- [ ] `./vendor/bin/pint --test` passes

---

## Task 3: Implement `Members` read path (`Index`, `Show`), nav link, and `trainer` read-only RBAC

**Description:** Add `MemberController::index()` (with `search` and `status` filters) and `show()`, wire `/members` and `/members/{member}` under `auth,role:admin,staff,trainer`, add `Members` link to `AuthenticatedLayout.vue` for staff-side roles, define `resources/js/types/member.ts`, and build `Members/Index.vue` and `Members/Show.vue`.

**Acceptance criteria:**
- [ ] `member`-role users receive HTTP `403` on `/members` and `/members/{member}`.
- [ ] `admin`, `staff`, and `trainer` can view `/members` (with search/status filtering) and `/members/{member}`.
- [ ] `Members/Index.vue` hides `New Member` / `Edit` actions when the authenticated user is a `trainer`.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=MemberReadTest` and `npm run test -- --run`
- [ ] Typecheck & build: `npx vue-tsc --noEmit` and `npm run build`

**Dependencies:** Task 2

**Files likely touched:**
- `app/Http/Controllers/Members/MemberController.php`
- `routes/web.php`
- `resources/js/types/member.ts`
- `resources/js/Layouts/AuthenticatedLayout.vue`
- `resources/js/Pages/Members/Index.vue`
- `resources/js/Pages/Members/Show.vue`
- `tests/Feature/Members/MemberReadTest.php`
- `resources/js/__tests__/MembersIndex.test.ts`

**Estimated scope:** Medium

---

## Task 4: Implement member registration flow (`Create`, `Store`, `StoreMemberRequest`)

**Description:** Add `StoreMemberRequest`, `MemberController::create()` and `store()` (delegating to `MemberService`), routes under `auth,role:admin,staff`, and `Members/Create.vue` using `useForm`.

**Acceptance criteria:**
- [ ] `trainer` and `member` receive HTTP `403` on `/members/create` and `POST /members`.
- [ ] `admin` and `staff` can register a new member, provisioning their `User` and `Member` record and redirecting to `/members/{member}`.
- [ ] Validation errors (duplicate email, missing required fields) are returned via `StoreMemberRequest`.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=MemberCreateTest`
- [ ] Typecheck & build: `npx vue-tsc --noEmit` and `npm run build`

**Dependencies:** Task 3

**Files likely touched:**
- `app/Http/Requests/Members/StoreMemberRequest.php`
- `app/Http/Controllers/Members/MemberController.php`
- `routes/web.php`
- `resources/js/Pages/Members/Create.vue`
- `tests/Feature/Members/MemberCreateTest.php`

**Estimated scope:** Medium (5 files)

---

## Task 5: Implement member edit & status transition flow (`Edit`, `Update`, `UpdateMemberRequest`)

**Description:** Add `UpdateMemberRequest`, `MemberController::edit()` and `update()` (updating member profile, emergency contact, status, and linked user name/email), routes under `auth,role:admin,staff`, and `Members/Edit.vue`.

**Acceptance criteria:**
- [ ] `trainer` and `member` receive HTTP `403` on `/members/{member}/edit` and `PUT /members/{member}`.
- [ ] `admin` and `staff` can update member profile fields, emergency contacts, and status (`active`, `frozen`, `expired`).
- [ ] Unique email validation ignores the member's own `user_id`.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=MemberUpdateTest`
- [ ] Typecheck & build: `npx vue-tsc --noEmit` and `npm run build`

**Dependencies:** Task 4

**Files likely touched:**
- `app/Http/Requests/Members/UpdateMemberRequest.php`
- `app/Http/Controllers/Members/MemberController.php`
- `routes/web.php`
- `resources/js/Pages/Members/Edit.vue`
- `tests/Feature/Members/MemberUpdateTest.php`

**Estimated scope:** Medium (5 files)

---

## Checkpoint: Complete (After Tasks 3–5)
- [ ] `php artisan test` passes with zero failures
- [ ] `npm run test -- --run` passes with zero failures
- [ ] `npx vue-tsc --noEmit` and `npm run build` pass with zero errors
- [ ] `./vendor/bin/pint --test` and `npm run lint` pass
- [ ] All 6 Success Criteria in `SPEC-members.md` verified
