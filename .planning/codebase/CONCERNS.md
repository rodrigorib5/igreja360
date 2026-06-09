# Concerns

**Analysis Date:** 2026-05-31

## Critical Concerns

### Email Verification Not Enforced on the User Model

`app/Models/User.php` has the `MustVerifyEmail` interface commented out:

```php
// use Illuminate\Contracts\Auth\MustVerifyEmail;
```

The `Features::emailVerification()` feature is enabled in `config/fortify.php` and the `verified` middleware is applied to sensitive routes (`profile.destroy`, `security.edit`, `appearance.edit`) in `routes/settings.php`. However, because the User model does not implement `MustVerifyEmail`, email verification is never actually enforced — the `verified` middleware will always pass through for all authenticated users regardless of their email verification status. This is a functional gap: verified middleware silently has no effect when the model does not implement the interface.

- Files: `app/Models/User.php`, `config/fortify.php`, `routes/settings.php`
- Fix: Uncomment `implements MustVerifyEmail` on the User model, or remove the `Features::emailVerification()` feature flag and `verified` middleware if email verification is intentionally not required.

---

## High Priority

### PHP Version Constraint Does Not Match CLAUDE.md Specification

`composer.json` declares `"php": "^8.3"`, but `CLAUDE.md` documents the required PHP version as 8.5. The CI matrix in `.github/workflows/tests.yml` tests against PHP 8.3, 8.4, and 8.5. This misalignment means the project can be installed with PHP 8.3 locally, which may not be the intended minimum.

- Files: `composer.json`, `.github/workflows/tests.yml`
- Fix: Update the `php` constraint to `^8.5` if 8.5 is the true minimum target.

### Roles/Permissions Installed but Completely Unused

`spatie/laravel-permission` is a production dependency and `HasRoles` is applied to `app/Models/User.php`. The permission tables are migrated. However, no routes, controllers, or policies use role or permission checks anywhere in the application. The package adds overhead (cache warming on every request, five extra database tables) with no current benefit.

- Files: `app/Models/User.php`, `database/migrations/2026_06_01_014541_create_permission_tables.php`, `composer.json`
- Impact: Unnecessary query overhead on every authenticated request from Spatie's permission cache hydration. Increases cognitive surface area for future contributors who may assume RBAC is enforced somewhere.
- Fix: Either implement role/permission checks where needed, or remove the package and trait until the feature is actually built.

### No Tests for Passkey Registration, Login, or Management

Passkey functionality is fully wired (`PasskeyAuthenticatable` trait, passkeys migration, `SecurityController` exposing passkey data, Fortify passkeys feature enabled), but the test suite contains zero tests covering passkey registration, passkey login, or passkey deletion flows. The `SecurityTest` only asserts that the `passkeys` prop equals `[]` — it does not test any passkey operations.

- Files: `tests/Feature/Settings/SecurityTest.php`, `tests/Feature/Auth/`
- Risk: Any regression in passkey handling will go undetected.
- Fix: Add feature tests for passkey registration (`POST /passkeys`), passkey login, and passkey deletion.

### No Tests for Role/Permission Behaviour

As noted above, `HasRoles` is applied to User, but there are zero tests verifying role assignment, permission checks, or that any gate/policy works correctly when roles are eventually used.

- Files: `tests/`

### CI Uses `npm i` Instead of `npm ci`

`.github/workflows/tests.yml` runs `npm i`, which does not enforce the lockfile and can silently resolve newer dependency versions. This undermines reproducible builds in CI.

- File: `.github/workflows/tests.yml` (line 43)
- Fix: Change to `npm ci`.

### Passkey `user_handle_secret` Falls Back to `app.key`

`config/fortify.php` configures the passkey user handle secret as:

```php
'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET', config('app.key')),
```

If `PASSKEYS_USER_HANDLE_SECRET` is not set in production, the app encryption key doubles as the passkey user handle secret. Rotating `APP_KEY` (e.g., after a breach) would silently invalidate all registered passkeys for all users. The `.env.example` does not include `PASSKEYS_USER_HANDLE_SECRET`.

- Files: `config/fortify.php`, `.env.example`
- Fix: Add `PASSKEYS_USER_HANDLE_SECRET=` to `.env.example` and document that it must be set independently from `APP_KEY` in production.

---

## Medium Priority

### No Coverage Reporting or Coverage Gate in CI

`.github/workflows/tests.yml` installs xdebug but never runs PHPUnit with `--coverage-*` flags. Coverage data is never collected or checked against a threshold. The `phpunit.xml` defines a `<source>` block for inclusion, which is the setup for coverage, but the step just runs `./vendor/bin/phpunit` with no flags.

- Files: `.github/workflows/tests.yml`, `phpunit.xml`
- Fix: Either add `--coverage-clover coverage.xml` and a coverage threshold, or remove xdebug from the CI matrix to avoid unnecessary overhead.

### Unit Test Suite Is a Placeholder

`tests/Unit/ExampleTest.php` contains only `$this->assertTrue(true)`. There are no real unit tests for any class — validation rules, action classes, or concerns.

- Files: `tests/Unit/ExampleTest.php`
- Risk: Pure application logic (e.g., `PasswordValidationRules`, `ProfileValidationRules`, `CreateNewUser`, `ResetUserPassword`) is tested indirectly through feature tests at best, or not at all.

### `laravel/chisel` Is a Production Dependency with No Visible Usage

`laravel/chisel` (`^0.1.0`) is listed under `require` (not `require-dev`) in `composer.json`, making it a production dependency. No `use` statements, no references to any Chisel class appear anywhere in `app/`. This is likely a scaffolding leftover.

- File: `composer.json`
- Impact: Adds unnecessary weight to the production vendor directory.
- Fix: Move to `require-dev` if it is only used for development tooling, or remove it if unused.

### `laravel/pao` Is an Unknown Dev Dependency

`laravel/pao` (`^1.0.6`) is listed in `require-dev`. There are no references to it in application code. It may be a new first-party Laravel tool, but its role in this project is unclear.

- File: `composer.json`

### `DB_URL` Set to Empty String in `phpunit.xml`

`phpunit.xml` includes `<env name="DB_URL" value=""/>`. An empty string overrides any valid `DB_URL` that might be set in the environment, potentially conflicting with database connection resolution if `DB_URL`-based connection strings are used in other environments. This is a minor footgun if the project is ever run with `DB_URL` configured.

- File: `phpunit.xml`

### Session Encryption Disabled by Default in `.env.example`

`SESSION_ENCRYPT=false` is the example default. For any application handling authenticated sessions with sensitive user data, session encryption is a worthwhile defence-in-depth measure. It is not required to set this to `true`, but it should be a conscious decision documented somewhere.

- File: `.env.example`

### Lint Workflow Has an Auto-Commit Step Commented Out

`.github/workflows/lint.yml` contains a commented-out `git-auto-commit-action` step. If uncommented, it would commit changes made by the linter directly to the branch, which is a problematic pattern (bypassing PR review for code changes).

- File: `.github/workflows/lint.yml`
- Fix: Remove the commented-out block to avoid future confusion or accidental enablement.

### Lint Workflow Runs Pint and Prettier as Auto-Fixers, Not Checkers

In the `linter` CI job, `composer lint` (`pint`) and `npm run format` (`prettier --write`) are run as fixers, not checkers. This means CI modifies files but — because the auto-commit step is disabled — it never fails or commits those changes. The actual checking is only done in the test workflow via `npm run lint:check` and `npm run format:check`. The lint workflow's purpose is therefore ambiguous.

- File: `.github/workflows/lint.yml`

---

## Low Priority / Nice to Have

### `pnpm-workspace.yaml` Present but CI Uses npm

A `pnpm-workspace.yaml` exists at the project root, implying pnpm was considered or used previously. The CI and `composer.json` scripts use `npm`. This file is harmless but is a confusing artefact.

- Files: `pnpm-workspace.yaml`, `.github/workflows/tests.yml`, `composer.json`

### `ProfileController::destroy` Redirects to `'/'` Instead of a Named Route

`app/Http/Controllers/Settings/ProfileController.php` line 56 uses `redirect('/')` rather than `to_route('home')`. This is the only place a hardcoded URL path appears in the controller layer. Minor inconsistency.

- File: `app/Http/Controllers/Settings/ProfileController.php`
- Fix: Change to `to_route('home')`.

### Dashboard Is a Placeholder with No Real Content

`resources/js/pages/dashboard.tsx` contains only placeholder SVG pattern elements with no actual dashboard content. This is expected for a starter kit, but signals that the application has not yet been built out beyond authentication scaffolding.

- File: `resources/js/pages/dashboard.tsx`

### `DatabaseSeeder` Seeds a Hardcoded Test User in Production

`database/seeders/DatabaseSeeder.php` creates a user with `email: test@example.com` and the factory default password `password`. If `php artisan db:seed` is run in production, this creates a known-credential account. The seeder is the only seeder class and is not guarded.

- File: `database/seeders/DatabaseSeeder.php`
- Fix: Wrap the test user creation in an environment check, or separate it into a dedicated development/testing seeder.

---

## Positive Observations

- Rate limiting is properly configured for login, 2FA, and passkey endpoints in `app/Providers/FortifyServiceProvider.php`.
- Production password rules (min 12 chars, mixed case, numbers, symbols, HaveIBeenPwned check via `uncompromised()`) are enforced via `AppServiceProvider::configureDefaults()`.
- `DB::prohibitDestructiveCommands()` is enabled in production — prevents accidental `truncate`/`drop` via Eloquent in the production environment.
- `CarbonImmutable` is set as the default date class, preventing subtle mutation bugs.
- Validation rules are cleanly extracted into reusable traits (`PasswordValidationRules`, `ProfileValidationRules`) and used consistently across Form Requests and Action classes.
- All sensitive settings routes require either password confirmation (`RequirePassword`) or the `verified` middleware.
- The test suite for auth flows (login, registration, 2FA, email verification, password reset, password confirmation) is thorough and well-structured.
- Wayfinder is used throughout the frontend, keeping route references type-safe and avoiding hardcoded URL strings in React components.
- GitHub Actions pinned to specific commit SHAs (not mutable version tags), reducing supply-chain risk.
