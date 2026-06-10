# Codebase Structure

_Last updated: 2026-06-09_

## Top-level Directories

```
igreja360/
├── app/                    # PHP application code
├── bootstrap/              # Laravel bootstrap (app.php, cache/)
├── config/                 # Configuration files
├── database/               # Migrations, factories, seeders
├── public/                 # Web root (index.php, compiled assets)
├── resources/              # Frontend source (JS/TS, CSS, Blade)
├── routes/                 # Route definitions
├── storage/                # Logs, framework cache, file uploads
├── tests/                  # PHPUnit test suite
├── .claude/                # Project-level AI instructions and skills
└── .planning/              # GSD planning documents
```

## app/ Layout

```
app/
├── Actions/
│   └── Fortify/            # Fortify action implementations
│       ├── CreateNewUser.php
│       └── ResetUserPassword.php
├── Concerns/               # App-level PHP traits (not model traits)
│   ├── PasswordValidationRules.php
│   └── ProfileValidationRules.php
├── Enums/
│   └── Feature.php         # Enum of toggleable church features
├── Http/
│   ├── Controllers/
│   │   ├── Controller.php  # Base controller
│   │   ├── Admin/          # Super-admin-only controllers
│   │   │   ├── ChurchController.php
│   │   │   └── ChurchFeatureController.php
│   │   └── Settings/       # Authenticated user settings
│   │       ├── ProfileController.php
│   │       └── SecurityController.php
│   ├── Middleware/
│   │   ├── EnsureSuperAdmin.php     # Gate for /admin/* routes
│   │   ├── HandleAppearance.php     # Appearance cookie handling
│   │   ├── HandleInertiaRequests.php # Inertia shared props
│   │   └── ResolveTenant.php        # Subdomain → TenantContext
│   └── Requests/
│       └── Settings/       # Form request validation classes
├── Models/
│   ├── Concerns/
│   │   └── Tenantable.php  # Trait: auto-scope + auto-fill church_id
│   ├── Scopes/
│   │   └── TenantScope.php # Eloquent global scope for tenant isolation
│   ├── Church.php          # Tenant root entity (UUID PK)
│   ├── ChurchFeature.php   # Feature flags per church
│   ├── Member.php          # Church member (UUID PK, SoftDeletes, Tenantable)
│   ├── Ministerio.php      # Ministry group (bigint PK, Tenantable)
│   ├── Skill.php           # Skill catalog (bigint PK, Tenantable)
│   ├── SociedadeInterna.php # Internal society/group (bigint PK, Tenantable)
│   ├── User.php            # App user, Tenantable, Fortify auth
│   └── WorkArea.php        # Work area catalog (bigint PK, Tenantable)
├── Policies/
│   └── ChurchPolicy.php    # Authorization policy for Church model
├── Providers/
│   ├── AppServiceProvider.php    # Registers TenantContext singleton, defaults
│   └── FortifyServiceProvider.php # Fortify configuration
└── Tenancy/
    └── TenantContext.php   # Singleton holding current resolved Church
```

## Frontend Layout

```
resources/js/
├── app.tsx                 # Inertia bootstrap entry point
├── actions/                # Wayfinder-generated controller action URLs
│   └── App/Http/Controllers/...
├── components/             # Shared React components
│   ├── ui/                 # Primitive UI components (shadcn/ui style)
│   │   ├── button.tsx, input.tsx, badge.tsx, card.tsx, ...
│   └── (app-specific components)
│       ├── app-sidebar.tsx, app-header.tsx, nav-main.tsx, ...
├── hooks/                  # Custom React hooks
│   ├── use-appearance.tsx
│   ├── use-flash-toast.ts
│   ├── use-two-factor-auth.ts
│   └── ...
├── layouts/                # Page layout wrappers
│   ├── app-layout.tsx      # Primary authenticated layout
│   ├── auth-layout.tsx     # Auth pages layout
│   ├── app/
│   │   ├── app-header-layout.tsx
│   │   └── app-sidebar-layout.tsx
│   ├── auth/
│   │   ├── auth-card-layout.tsx
│   │   ├── auth-simple-layout.tsx
│   │   └── auth-split-layout.tsx
│   └── settings/
│       └── layout.tsx
├── lib/
│   └── utils.ts            # Utility functions (cn() etc.)
├── pages/                  # Inertia page components (mirror route paths)
│   ├── admin/
│   │   └── churches/
│   │       └── index.tsx   # Super admin: church management
│   ├── auth/               # Login, register, 2FA, passkey pages
│   ├── settings/           # Profile, security, appearance
│   ├── dashboard.tsx
│   └── welcome.tsx
├── routes/                 # Wayfinder-generated named route helpers
│   ├── admin/
│   │   └── churches/
│   │       ├── index.ts    # admin.churches.index()
│   │       └── features/
│   │           └── index.ts # admin.churches.features.update()
│   └── ...
├── types/                  # TypeScript type definitions
│   ├── auth.ts
│   ├── navigation.ts
│   ├── ui.ts
│   ├── global.d.ts
│   └── index.ts            # Re-exports all types
└── wayfinder/
    └── index.ts            # Wayfinder utilities
```

## Database Layout

```
database/
├── factories/
│   ├── ChurchFactory.php
│   ├── ChurchFeatureFactory.php
│   ├── MemberFactory.php
│   ├── MinisterioFactory.php
│   ├── SkillFactory.php
│   ├── SociedadeInternaFactory.php
│   ├── UserFactory.php     # has: forChurch($church), superAdmin() states
│   └── WorkAreaFactory.php
├── migrations/             # Chronological, never modified after deploy
│   ├── 0001_01_01_*        # Laravel defaults (users, cache, jobs)
│   ├── 2024_*              # Passkeys table
│   ├── 2025_*              # 2FA columns
│   ├── 2026_06_01_*        # Church tenancy infrastructure + RLS
│   └── 2026_06_09_*        # Member domain tables + RLS
└── seeders/
    ├── DatabaseSeeder.php
    └── ChurchSeeder.php
```

**Migration naming convention for domain tables:** `{date}_create_{igNNN}_{entity}_table.php` where `igNNN` is the numeric prefix matching the table name. RLS-enabling migrations are separate files run after all tables in a domain group are created.

## Tests Layout

```
tests/
├── TestCase.php            # Base test case
├── Feature/
│   ├── Auth/               # Fortify auth flow tests
│   │   ├── AuthenticationTest.php
│   │   ├── EmailVerificationTest.php
│   │   ├── PasswordConfirmationTest.php
│   │   ├── PasswordResetTest.php
│   │   ├── RegistrationTest.php
│   │   ├── TwoFactorChallengeTest.php
│   │   └── VerificationNotificationTest.php
│   ├── Settings/           # Profile and security settings
│   │   ├── ProfileUpdateTest.php
│   │   └── SecurityTest.php
│   ├── SuperAdmin/         # Super admin functionality
│   │   ├── ChurchFeatureTest.php
│   │   └── SuperAdminTest.php
│   ├── Tenancy/            # Tenant isolation tests
│   │   ├── ResolveTenantTest.php  # Subdomain resolution middleware
│   │   └── TenantScopeTest.php    # Eloquent scope isolation
│   ├── MemberTenantIsolationTest.php  # Member model isolation
│   ├── DashboardTest.php
│   └── ExampleTest.php
└── Unit/
    └── ExampleTest.php
```

All tests use `RefreshDatabase`. Tenancy tests always call `app(TenantContext::class)->clear()` in `setUp()`.

## Naming Conventions

**PHP files:**
- Models: `TitleCase.php` in `app/Models/` — one model per file
- Controllers: `{Entity}Controller.php` in `app/Http/Controllers/{Group}/`
- Middleware: `{Descriptor}.php` in `app/Http/Middleware/`
- Migrations: `{timestamp}_{verb}_{table_or_description}.php`
- Tests: `{FeatureOrGroup}Test.php` — mirrors feature area in directory

**TypeScript/React files:**
- Pages: `kebab-case.tsx` in `resources/js/pages/{route-path}/`
- Components: `kebab-case.tsx` in `resources/js/components/`
- Hooks: `use-{name}.ts(x)` in `resources/js/hooks/`
- Types: `camelCase.ts` in `resources/js/types/`

## Where to Add New Code

**New tenant-scoped entity (e.g., `Evento`):**
1. Migration: `database/migrations/{timestamp}_create_igNNN_{entity}_table.php` — use next available prefix number
2. Model: `app/Models/{Entity}.php` — use `Tenantable` trait, set `$table` and `$primaryKey` explicitly
3. Factory: `database/factories/{Entity}Factory.php`
4. Controller: `app/Http/Controllers/{Group}/{Entity}Controller.php`
5. Routes: add to `routes/web.php` or a new `routes/{group}.php` included from `web.php`
6. Wayfinder actions/routes: run `./vendor/bin/sail artisan wayfinder:generate` after adding routes
7. Page component: `resources/js/pages/{group}/{entity}/index.tsx` (and other CRUD pages)
8. Test: `tests/Feature/{Group}/{Entity}Test.php`

**New middleware:**
- `app/Http/Middleware/{Name}.php`
- Register in `bootstrap/app.php` under `->withMiddleware()`

**New policy:**
- `app/Policies/{Model}Policy.php`
- Auto-discovered if following naming convention

**New Fortify action:**
- `app/Actions/Fortify/{ActionName}.php`
- Register in `app/Providers/FortifyServiceProvider.php`

**New UI component:**
- Primitive/generic: `resources/js/components/ui/{name}.tsx`
- App-specific: `resources/js/components/{name}.tsx`

**New shared PHP trait (model concern):**
- `app/Models/Concerns/{TraitName}.php`

**New RLS migration (when adding a new tenant table group):**
- Create a separate `{timestamp}_enable_rls_on_{group}_tables.php` migration after all tables in the group, following the pattern in `database/migrations/2026_06_09_214910_enable_rls_on_ig_member_tables.php`
