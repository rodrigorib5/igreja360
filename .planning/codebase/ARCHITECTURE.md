<!-- refreshed: 2026-06-09 -->
# Architecture

_Last updated: 2026-06-09_

## Pattern

Laravel MVC with Inertia.js SPA rendering. No CQRS or event sourcing. The backend follows a thin-controller pattern: controllers query Eloquent models directly and pass shaped data arrays to Inertia. Fortify Actions handle auth business logic. Multi-tenancy is a first-class architectural concern implemented at the model layer.

## Multi-tenancy

**Strategy:** Subdomain-per-tenant. Each church gets its own subdomain (`{slug}.domain.com`).

**Resolution flow:**

1. `ResolveTenant` middleware (`app/Http/Middleware/ResolveTenant.php`) extracts the subdomain from `Request::getHost()` and compares against the base `APP_URL` host.
2. Looks up `Church` by `ig001_slug_s` and `ig001_is_active_bol = true`. Returns 404 if not found or inactive.
3. Sets the resolved `Church` on the singleton `TenantContext` (`app/Tenancy/TenantContext.php`).
4. Sets a PostgreSQL session variable: `SELECT set_config('app.current_church_id', ?, false)` — this drives database-level RLS.

**Isolation layers (dual enforcement):**

| Layer | Mechanism | File |
|-------|-----------|------|
| Eloquent | `TenantScope` global scope + `Tenantable` trait | `app/Models/Scopes/TenantScope.php`, `app/Models/Concerns/Tenantable.php` |
| PostgreSQL | Row Level Security policy keyed on `app.current_church_id` session var | `database/migrations/2026_06_01_022011_enable_row_level_security_on_tenant_tables.php`, `database/migrations/2026_06_09_214910_enable_rls_on_ig_member_tables.php` |

**Tenantable models:** Any model using the `Tenantable` trait gets:
- A `TenantScope` global scope filtering all queries by `ig001_church_id`
- An Eloquent `creating` hook that auto-fills `ig001_church_id` from `TenantContext`
- A `church()` BelongsTo relationship to `Church`

**Tenant-scoped tables (RLS enabled):**
- `users` (migration `2026_06_01_022011_*`)
- `ig100_members`, `ig200_ministerios`, `ig210_sociedades_internas`, `ig300_work_areas`, `ig310_skills` (migration `2026_06_09_214910_*`)

**Super admin bypass:** `TenantScope::apply()` returns early if `Auth::user()->isSuperAdmin()` is true. Super admins see all records across all tenants.

**No tenant (main domain):** When no subdomain is present, `ResolveTenant` passes through without resolving a tenant. `TenantContext` remains unresolved and `TenantScope` applies no WHERE clause.

## Domain Model

```
ig001_churches (Church)
  ├── has many: users (User) via ig001_church_id
  ├── has many: church_features (ChurchFeature) via ig001_church_id
  └── has many: (all Tenantable models below)

ig100_members (Member) [Tenantable, HasUuids, SoftDeletes]
  ├── belongs to: Church via ig001_church_id
  ├── belongs to: User (optional linked app user) via user_id
  ├── self-referential: conjuge (ig100_conjuge_id), pai (ig100_pai_id), mae (ig100_mae_id)
  ├── belongs to: SociedadeInterna via ig210_sociedade_interna_id
  ├── many-to-many: Ministerio via ig201_member_ministerio (pivot: ig201_eh_lideranca_bol)
  ├── many-to-many: WorkArea via ig301_member_work_area
  └── many-to-many: Skill via ig311_member_skill (pivot: ig311_nivel_s)

ig200_ministerios (Ministerio) [Tenantable, bigint PK]
  └── many-to-many: Member

ig210_sociedades_internas (SociedadeInterna) [Tenantable, bigint PK]
  └── has many: Member

ig300_work_areas (WorkArea) [Tenantable, bigint PK]
  └── many-to-many: Member

ig310_skills (Skill) [Tenantable, bigint PK]
  └── many-to-many: Member

church_features (ChurchFeature) [no tenant scope — super-admin managed]
  └── belongs to: Church
      casts 'feature' column to Feature enum (App\Enums\Feature)
```

**Primary key convention:**
- `Church`, `Member`: UUID (`HasUuids`) — `ig001_id`, `ig100_id`
- `Ministerio`, `SociedadeInterna`, `WorkArea`, `Skill`: bigint autoincrement — see memory file for rationale

**Column naming convention:** `{table_prefix}_{field_name}_{type_suffix}` where suffix is:
- `_s` = string/varchar
- `_t` = text
- `_bol` = boolean
- `_dt` = date or datetime
- `_id` = foreign key

Examples: `ig100_nome_completo_s`, `ig100_batizado_bol`, `ig100_data_nascimento_dt`.

## Data Flow

### Standard authenticated tenant request

```
Browser → {slug}.domain.com/dashboard
  → ResolveTenant middleware
      extracts slug from host → looks up Church → sets TenantContext + PostgreSQL session var
  → HandleAppearance middleware (reads appearance cookie)
  → HandleInertiaRequests middleware (shares auth.user, name, sidebarOpen)
  → Route group (auth + verified guards)
  → Controller method
      → Eloquent query (TenantScope auto-applied via global scope → WHERE ig001_church_id = ?)
      → Inertia::render('page/path', $shapedArray)
  → Inertia response (full HTML on first visit, JSON on SPA navigation)
  → React component renders on client
```

### Super admin request (main domain)

```
Browser → domain.com/admin/churches
  → ResolveTenant (no subdomain → no-op, TenantContext stays null)
  → EnsureSuperAdmin middleware (checks User::isSuperAdmin() → 403 if false)
  → ChurchController::index()
      → Church::withCount('users')->with('features')->get() (no TenantScope — super admin)
      → Inertia::render('admin/churches/index', $churches)
```

### Feature toggle flow

```
React: router.put(admin.churches.features.update({ church }).url, { feature, is_enabled })
  → PUT /admin/churches/{church}/features
  → ChurchFeatureController::update()
      → ChurchFeature::updateOrCreate([...], [...])
  → redirect back
```

**Shared Inertia props** (`app/Http/Middleware/HandleInertiaRequests.php`):
- `name` — app name
- `auth.user` — authenticated user or null
- `sidebarOpen` — boolean from `sidebar_state` cookie

## Key Design Decisions

**Dual tenancy enforcement (Eloquent + PostgreSQL RLS):** Eloquent `TenantScope` is the primary application guard. PostgreSQL RLS is a defense-in-depth layer that catches raw queries or future query builders that bypass Eloquent. The policy reads `app.current_church_id` set by `ResolveTenant` on every request.

**Table prefix numbering system:** Tables use a numeric domain prefix — `ig001_` = church infrastructure, `ig1xx` = members, `ig2xx` = ministry/groups, `ig3xx` = skills/work. Provides ordered namespacing within a single PostgreSQL schema.

**Column prefix mirrors table prefix:** All columns on `ig100_members` start with `ig100_`. This eliminates JOIN ambiguity and makes column provenance visible without aliasing.

**Feature flags per church:** `ChurchFeature` stores one row per `(church, feature)` pair using `updateOrCreate`. The `Feature` enum (`app/Enums/Feature.php`) defines all allowed feature values. Only super admins can toggle.

**Fortify for auth:** Registration, login, password reset, 2FA, and passkeys handled by Laravel Fortify. Custom logic in `app/Actions/Fortify/`. Auth pages are Inertia components in `resources/js/pages/auth/`.

**Wayfinder for type-safe routes:** TypeScript route helpers auto-generated into `resources/js/actions/` (controller-based) and `resources/js/routes/` (named routes). Always import from these — never hardcode URLs.

**CarbonImmutable globally:** `AppServiceProvider::configureDefaults()` calls `Date::use(CarbonImmutable::class)`.

**TenantContext is a singleton:** Registered as `$this->app->singleton(TenantContext::class)` in `AppServiceProvider`. One instance per request, resolved via the IoC container everywhere.

## Auth & Authorization

**Authentication:** Laravel Fortify with passkey support. `User` (`app/Models/User.php`) implements `PasskeyUser` and uses `PasskeyAuthenticatable`, `TwoFactorAuthenticatable`, `HasRoles` (Spatie), and `Tenantable` traits.

**Super admin flag:** `users.is_super_admin` boolean column. Checked via `User::isSuperAdmin()`. Enforced at the route level by `EnsureSuperAdmin` middleware (`app/Http/Middleware/EnsureSuperAdmin.php`).

**Policies:** `ChurchPolicy` (`app/Policies/ChurchPolicy.php`) uses a `before()` hook that grants super admins all permissions automatically. Regular users cannot perform any CRUD or feature management on churches.

**RBAC:** `spatie/laravel-permission` installed. `User` uses `HasRoles`. No custom roles defined yet beyond the super admin boolean.

**Route middleware groups:**

| Middleware | Purpose |
|-----------|---------|
| `auth` | Must be logged in |
| `verified` | Email must be verified |
| `EnsureSuperAdmin::class` | Must have `is_super_admin = true` |
| `RequirePassword::class` | Password recently confirmed (security page) |
| `throttle:6,1` | Rate limit password update to 6/minute |

## Anti-Patterns

### Bypassing TenantContext in tests

**What happens:** Tests that forget to call `app(TenantContext::class)->clear()` in `setUp()` may inherit tenant state from a previous test.
**Why it's wrong:** Can produce false positives where isolation looks correct but data leaks between tests.
**Do this instead:** Always call `app(TenantContext::class)->clear()` in `setUp()` for any test touching tenant models — as done in `tests/Feature/Tenancy/TenantScopeTest.php` and `tests/Feature/SuperAdmin/ChurchFeatureTest.php`.

### Direct model creation without factory states

**What happens:** Tests that manually set `ig001_church_id` instead of using `User::factory()->forChurch($church)->create()`.
**Why it's wrong:** Bypasses factory states that set up correct tenant relationships and may not match factory defaults.
**Do this instead:** Use the `forChurch($church)` factory state available on `UserFactory`.
