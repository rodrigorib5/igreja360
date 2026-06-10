# Concerns

**Analysis Date:** 2026-06-09

## In-Progress Work

### Member Registration Feature Is Uncommitted (status: pending)

The member registration phase is fully written but not yet committed. All files are untracked (`??` in git status). The plan is at `.planning/quick/20260609-member-registration/PLAN.md` (status: `pending`).

Untracked files that are part of this feature:
- `app/Models/Member.php`
- `app/Models/Ministerio.php`
- `app/Models/Skill.php`
- `app/Models/SociedadeInterna.php`
- `app/Models/WorkArea.php`
- `database/factories/MemberFactory.php`
- `database/factories/MinisterioFactory.php`
- `database/factories/SkillFactory.php`
- `database/factories/SociedadeInternaFactory.php`
- `database/factories/WorkAreaFactory.php`
- `database/migrations/2026_06_09_214725_create_ig100_members_table.php`
- `database/migrations/2026_06_09_214804_create_ig200_ministerios_table.php`
- `database/migrations/2026_06_09_214822_create_ig210_sociedades_internas_table.php`
- `database/migrations/2026_06_09_214838_create_ig300_work_areas_table.php`
- `database/migrations/2026_06_09_214854_create_ig310_skills_table.php`
- `database/migrations/2026_06_09_214910_enable_rls_on_ig_member_tables.php`
- `tests/Feature/MemberTenantIsolationTest.php`

Modified (not yet committed) core tenancy files:
- `app/Models/Church.php`, `app/Models/ChurchFeature.php`, `app/Models/Concerns/Tenantable.php`, `app/Models/Scopes/TenantScope.php`, `app/Models/User.php`, `app/Policies/ChurchPolicy.php`, `app/Http/Middleware/ResolveTenant.php`
- `database/factories/ChurchFactory.php`, `database/factories/ChurchFeatureFactory.php`, `database/factories/UserFactory.php`
- All five core migrations in `database/migrations/2026_06_01_*`
- `tests/Feature/SuperAdmin/ChurchFeatureTest.php`, `tests/Feature/SuperAdmin/SuperAdminTest.php`, `tests/Feature/Tenancy/ResolveTenantTest.php`, `tests/Feature/Tenancy/TenantScopeTest.php`

Explicitly out-of-scope for this phase (to be built later):
- Controllers, Form Requests, API Resources for member CRUD
- React/Inertia pages for member management
- CSV/Excel member import
- Reports and dashboards
- Event schedules (`escalas`), Sunday school (EBD), worship attendance

---

## Technical Debt

### `Member.filhos()` Relationship Uses `orWhere` Outside the Builder Closure

`app/Models/Member.php` line 104–106:

```php
return $this->hasMany(self::class, 'ig100_pai_id')
    ->orWhere('ig100_mae_id', $this->getKey());
```

`orWhere` called directly on a `HasMany` relationship breaks Eloquent's relationship constraint scope. The `ig100_pai_id = ?` constraint is added by `hasMany`, and the `orWhere` is applied without wrapping both conditions, meaning the global `TenantScope` `WHERE ig001_church_id = ?` can be bypassed — the query becomes `WHERE pai_id = X OR mae_id = Y` with no tenant filter on the OR branch. The fix is to use a grouped `where` closure:

```php
return $this->hasMany(self::class, 'ig100_pai_id')->orWhere(
    fn ($q) => $q->where('ig100_mae_id', $this->getKey())
);
```

But the correct approach for a two-parent lookup is a different pattern entirely (union or a custom scope) because `hasMany` always pins one FK. This relationship cannot be loaded via Eloquent eager loading in its current form.

- File: `app/Models/Member.php` line 102–106
- Impact: Potential cross-tenant data leak when loading `filhos`; relationship cannot be eager-loaded correctly.
- Fix approach: Replace with a custom query scope or two separate relationships (`filhosPeloPai`, `filhosPelaMae`) and combine results in the model.

### `Member` Uses `HasUuids` but Plan Specified `bigint PK`

The plan at `.planning/quick/20260609-member-registration/PLAN.md` (task 1) specifies `id bigint PK` for `members`. The implementation uses `HasUuids` and `uuid('ig100_id')->primary()` in the migration. This is inconsistent with the plan but consistent with `Church` (which also uses UUID PK). The UUID choice for `Member` is defensible but the plan document is now out of date.

- Files: `app/Models/Member.php`, `database/migrations/2026_06_09_214725_create_ig100_members_table.php`, `.planning/quick/20260609-member-registration/PLAN.md`

### Spatie `HasRoles` Installed and Applied but Never Used

`spatie/laravel-permission` is a production dependency. `HasRoles` is applied to `app/Models/User.php`. The permission tables are migrated. No routes, controllers, or policies use role or permission checks anywhere in the application. The package adds overhead (cache warming on every request, five extra database tables) with no current benefit.

- Files: `app/Models/User.php`, `database/migrations/2026_06_01_014541_create_permission_tables.php`, `composer.json`
- Impact: Unnecessary query overhead on every authenticated request. Increases cognitive surface area for future contributors who may assume RBAC is enforced.
- Fix: Either implement role/permission checks where needed, or remove the package and trait until the feature is actually built.

### Dashboard Is a Placeholder

`resources/js/pages/dashboard.tsx` contains only placeholder SVG pattern elements with no actual content. No tenant-aware dashboard has been built for church users.

---

## Security Concerns

### Email Verification Not Enforced on the User Model

`app/Models/User.php` has the `MustVerifyEmail` interface commented out:

```php
// use Illuminate\Contracts\Auth\MustVerifyEmail;
```

`Features::emailVerification()` is enabled in `config/fortify.php` and the `verified` middleware is applied to sensitive routes in `routes/settings.php`. Because the User model does not implement `MustVerifyEmail`, the `verified` middleware always passes through. Email verification is silently non-functional.

- Files: `app/Models/User.php`, `config/fortify.php`, `routes/settings.php`
- Fix: Uncomment `implements MustVerifyEmail` on the User model, or remove the feature flag and `verified` middleware if email verification is intentionally not required.

### Passkey `user_handle_secret` Falls Back to `app.key`

`config/fortify.php` configures the passkey user handle secret as:

```php
'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET', config('app.key')),
```

If `PASSKEYS_USER_HANDLE_SECRET` is not set in production, rotating `APP_KEY` silently invalidates all registered passkeys. The `.env.example` does not include `PASSKEYS_USER_HANDLE_SECRET`.

- Files: `config/fortify.php`, `.env.example`
- Fix: Add `PASSKEYS_USER_HANDLE_SECRET=` to `.env.example`; document it must be set independently from `APP_KEY` in production.

### `is_super_admin` Is Mass-Assignable

`app/Models/User.php` includes `is_super_admin` in the `#[Fillable]` attribute. Any code path that does a `User::create($request->all())` or `$user->fill($request->all())` without explicit filtering could allow privilege escalation.

- File: `app/Models/User.php` line 18
- Impact: Super-admin escalation if user input reaches `fill()` without sanitization.
- Fix: Remove `is_super_admin` from `#[Fillable]` and only set it via direct assignment (`$user->is_super_admin = true`).

### `DatabaseSeeder` Seeds a Hardcoded Test User

`database/seeders/DatabaseSeeder.php` creates a user with `email: test@example.com` and factory default password `password`. If `php artisan db:seed` is run in production, this creates a known-credential account.

- File: `database/seeders/DatabaseSeeder.php`
- Fix: Wrap the test user creation in an environment check (`app()->isLocal()`), or separate it into a dedicated dev/test seeder.

### RLS Policy Allows All Rows When `app.current_church_id` Is Empty

Both RLS migrations (`2026_06_01_022011` and `2026_06_09_214910`) create a policy with:

```sql
ig001_church_id IS NULL
OR current_setting('app.current_church_id', true) IS NULL
OR current_setting('app.current_church_id', true) = ''
```

When the session variable is absent (console commands, queue workers, migrations), all rows are visible to the DB user. This is documented as intentional. However, it means a misconfigured `ResolveTenant` middleware (e.g., failing to call `DB::statement("SELECT set_config(...)")`) silently disables RLS — no exception, full data exposure. There is no "deny-by-default" safety net at the database level.

- Files: `database/migrations/2026_06_01_022011_enable_row_level_security_on_tenant_tables.php`, `database/migrations/2026_06_09_214910_enable_rls_on_ig_member_tables.php`, `app/Http/Middleware/ResolveTenant.php`
- Impact: If middleware is bypassed or misconfigured, tenant data leaks without any error signal.

---

## Performance Risks

### `ChurchController::index` Loads All Churches with N+1 Risk on Features

`app/Http/Controllers/Admin/ChurchController.php` uses `withCount('users')->with('features')` which is correctly eager-loaded. However, it calls `->get()` which loads all churches into memory with no pagination. As the number of tenants grows this will degrade.

- File: `app/Http/Controllers/Admin/ChurchController.php` line 15–29
- Fix: Add pagination when the super-admin church list grows beyond a few dozen records.

### No Full-Text Index on `ig100_nome_completo_s`

`ig100_members` has composite indexes on `[church_id, status]`, `[church_id, situacao]`, and `[church_id, data_nascimento]`, but no index on name. Member search by name (the most common lookup in a church directory) will do a full sequential scan within the tenant's rows.

- File: `database/migrations/2026_06_09_214725_create_ig100_members_table.php`
- Fix: Add a GIN trigram index (`pg_trgm`) or at minimum a B-tree index on `[ig001_church_id, ig100_nome_completo_s]` when member search is implemented.

---

## Test Gaps

### Member Feature Has No Tests for CRUD Operations

`tests/Feature/MemberTenantIsolationTest.php` covers tenant isolation and relationship pivots, but there are zero tests for member creation validation, update, delete, or API endpoints — because those controllers/routes do not exist yet.

- Files: `tests/Feature/MemberTenantIsolationTest.php`
- Risk: When controllers are built, no regression baseline exists.

### No Tests for Passkey Registration, Login, or Management

Passkey functionality is fully wired (`PasskeyAuthenticatable` trait, passkeys migration, `SecurityController` exposing passkey data, Fortify passkeys feature enabled), but the test suite has zero tests for passkey registration (`POST /passkeys`), passkey login, or passkey deletion. `SecurityTest` only asserts `passkeys` prop equals `[]`.

- Files: `tests/Feature/Settings/SecurityTest.php`, `tests/Feature/Auth/`
- Risk: Any regression in passkey handling will go undetected.

### No Tests for Role/Permission Behaviour

`HasRoles` is applied to User but there are zero tests verifying role assignment or permission checks.

- Files: `tests/`

### Unit Test Suite Is a Placeholder

`tests/Unit/ExampleTest.php` contains only `$this->assertTrue(true)`. No unit tests exist for any business logic class.

- Files: `tests/Unit/ExampleTest.php`

---

## TODOs & FIXMEs

No `TODO`, `FIXME`, `HACK`, or `XXX` comments were found in `app/`.

---

## Architecture Concerns

### No Controllers, Routes, or UI for Any Member Module

The database layer for member registration is complete, but there are no controllers, Form Requests, API Resources, routes, or React pages for any member-facing functionality. The `Feature` enum defines `MemberDirectory`, `WorshipPlanning`, `EventManagement`, `SmallGroups`, `OnlineGiving`, and `ChildCheckin` as feature flags, but none of these modules have any implementation beyond the flag definition.

- Files: `app/Enums/Feature.php`, `routes/web.php`, `routes/admin.php`

### Dual Authorization Strategy: `is_super_admin` Flag vs. Spatie Roles

Super-admin access is controlled by a boolean `is_super_admin` column checked via `User::isSuperAdmin()`. At the same time, `HasRoles` from Spatie is installed but unused. Having two parallel authorization mechanisms creates confusion about which to use for future features (e.g., church admin roles, module-level permissions). A decision on whether `is_super_admin` is sufficient or whether Spatie roles will be used for tenant-level RBAC should be made before building the next layer.

- Files: `app/Models/User.php`, `app/Http/Middleware/EnsureSuperAdmin.php`, `app/Policies/ChurchPolicy.php`

### `ChurchPolicy` Denies All Actions for Non-Super-Admins

`app/Policies/ChurchPolicy.php` returns `false` for `viewAny`, `create`, `update`, `delete`, and `manageFeatures` for any non-super-admin user. This means church administrators (tenant admins) have no policy-based access to manage their own church record. Either this is intentional (super-admin-only management for now) or it is a gap that needs filling when a church-admin role is built.

- File: `app/Policies/ChurchPolicy.php`

### Tenantable Trait Self-Refs Family via `is_super_admin` on the Model

`app/Models/Concerns/Tenantable.php` line 23 checks `$model->is_super_admin ?? false` to skip auto-filling `church_id` during creation. This couples the `Tenantable` trait to a `User`-specific attribute. Any future non-User model that happens to have an `is_super_admin` column (or similar) would have unexpected behavior. The intent is probably to allow super-admin User creation without a church, but the check is fragile.

- File: `app/Models/Concerns/Tenantable.php` line 23

---

## Positive Observations

- Rate limiting is properly configured for login, 2FA, and passkey endpoints in `app/Providers/FortifyServiceProvider.php`.
- Production password rules (min 12 chars, mixed case, numbers, symbols, HaveIBeenPwned check via `uncompromised()`) are enforced via `AppServiceProvider::configureDefaults()`.
- `DB::prohibitDestructiveCommands()` is enabled in production — prevents accidental `truncate`/`drop` via Eloquent.
- `CarbonImmutable` is set as the default date class, preventing subtle mutation bugs.
- Validation rules are cleanly extracted into reusable traits (`PasswordValidationRules`, `ProfileValidationRules`).
- The test suite for auth flows (login, registration, 2FA, email verification, password reset, password confirmation) is thorough.
- Wayfinder is used throughout the frontend, keeping route references type-safe.
- GitHub Actions pinned to specific commit SHAs, reducing supply-chain risk.
- RLS is enabled on all tenant tables (`users`, `ig100_members`, `ig200_ministerios`, `ig210_sociedades_internas`, `ig300_work_areas`, `ig310_skills`) providing defence-in-depth at the database layer.
- Pivot tables for member relationships (`ig201_member_ministerio`, `ig301_member_work_area`, `ig311_member_skill`) all have unique constraints, preventing duplicate associations.
