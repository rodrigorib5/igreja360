# Testing Patterns

**Analysis Date:** 2026-05-31

## Test Framework

**Runner:** PHPUnit 12
**Config:** `phpunit.xml` (project root)
**Bootstrap:** `vendor/autoload.php`

**Run Commands:**
```bash
php artisan test --compact                                  # Run all tests
php artisan test --compact tests/Feature/Auth/AuthenticationTest.php  # Single file
php artisan test --compact --filter=test_users_can_login   # Single test by name
php artisan test --compact tests/Feature/Settings/         # Directory
```

---

## Test Environment

Configured entirely via `phpunit.xml` `<php>` env block — no `.env.testing` needed:

| Variable | Value | Purpose |
|---|---|---|
| `APP_ENV` | `testing` | Enables test mode |
| `DB_DATABASE` | `testing` | SQLite in-memory (or separate DB) |
| `DB_URL` | `""` | Cleared to use default SQLite |
| `CACHE_STORE` | `array` | In-memory cache |
| `MAIL_MAILER` | `array` | Captures emails in memory |
| `QUEUE_CONNECTION` | `sync` | Jobs run immediately |
| `SESSION_DRIVER` | `array` | In-memory sessions |
| `BCRYPT_ROUNDS` | `4` | Fast hashing for tests |
| `BROADCAST_CONNECTION` | `null` | Disabled |
| `PULSE_ENABLED` | `false` | Disabled |
| `TELESCOPE_ENABLED` | `false` | Disabled |
| `NIGHTWATCH_ENABLED` | `false` | Disabled |

---

## Test Organization

### Suites

```
tests/
├── TestCase.php              # Base class for all tests
├── Feature/
│   ├── Auth/
│   │   ├── AuthenticationTest.php
│   │   ├── EmailVerificationTest.php
│   │   ├── PasswordConfirmationTest.php
│   │   ├── PasswordResetTest.php
│   │   ├── RegistrationTest.php
│   │   ├── TwoFactorChallengeTest.php
│   │   └── VerificationNotificationTest.php
│   ├── Settings/
│   │   ├── ProfileUpdateTest.php
│   │   └── SecurityTest.php
│   ├── DashboardTest.php
│   └── ExampleTest.php
└── Unit/
    └── ExampleTest.php
```

**Feature tests** (`tests/Feature/`): HTTP-level tests for routes, controllers, form submissions, redirects, and session state. The vast majority of tests live here.

**Unit tests** (`tests/Unit/`): Currently only contains a placeholder `ExampleTest`. No real business logic unit tests exist yet.

---

## Base Test Case

`tests/TestCase.php` extends `Illuminate\Foundation\Testing\TestCase` and adds one helper:

```php
abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
```

Use `$this->skipUnlessFortifyHas(Features::twoFactorAuthentication())` in `setUp()` for any test that depends on a Fortify feature flag.

---

## Test Structure Patterns

### Class Structure

```php
namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get(route('login'));
        $response->assertOk();
    }
}
```

### Naming Convention

Test method names use `test_` prefix with snake_case describing the scenario:
- `test_login_screen_can_be_rendered`
- `test_users_can_authenticate_using_the_login_screen`
- `test_correct_password_must_be_provided_to_delete_account`
- `test_users_are_rate_limited`

### Database Reset

Every feature test class uses `RefreshDatabase` trait — this wraps each test in a transaction or drops/recreates the schema between tests:

```php
class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;
    // ...
}
```

---

## Factories

**Location:** `database/factories/`

All model creation in tests goes through factories. The `User` factory provides:

```php
// Default state (verified email, hashed 'password')
User::factory()->create()

// Unverified email
User::factory()->unverified()->create()

// With two-factor authentication configured
User::factory()->withTwoFactor()->create()

// With overrides
User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com'])
```

Factory default password is always `'password'` (hashed with `Hash::make()`). Tests that authenticate use the literal string `'password'`.

`fake()` helper is used (not `$this->faker`) for generating data in factory `definition()` methods:
```php
'name' => fake()->name(),
'email' => fake()->unique()->safeEmail(),
```

---

## Mocking & Fakes

### Notification Fake

```php
use Illuminate\Support\Facades\Notification;

Notification::fake();
// ... trigger action
Notification::assertSentTo($user, ResetPassword::class);

// With callback to access notification data
Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
    $response = $this->get(route('password.reset', $notification->token));
    $response->assertOk();
    return true;
});
```

### Rate Limiter Manipulation

```php
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);
```

### Feature Flag Overrides

Fortify feature flags can be overridden at runtime within tests:

```php
Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]);
Features::passkeys(['confirmPassword' => true]);

// Or disable all features
config(['fortify.features' => []]);
```

---

## HTTP Testing Patterns

### Basic Route Assertions

```php
$response = $this->get(route('dashboard'));
$response->assertOk();
$response->assertRedirect(route('login'));
$response->assertTooManyRequests();
```

### Authenticated Requests

```php
$user = User::factory()->create();

// Method chaining
$response = $this->actingAs($user)->get(route('profile.edit'));

// With session state
$this->actingAs($user)
    ->withSession(['auth.password_confirmed_at' => time()])
    ->get(route('security.edit'));

// Chain from() to test redirect back
$response = $this->actingAs($user)
    ->from(route('security.edit'))
    ->put(route('user-password.update'), [...]);
```

### Form Submission Assertions

```php
// Success path
$response->assertSessionHasNoErrors()
         ->assertRedirect(route('profile.edit'));

// Validation failure path
$response->assertSessionHasErrors('password')
         ->assertRedirect(route('profile.edit'));

// Model state after action
$user->refresh();
$this->assertSame('Test User', $user->name);
$this->assertNull($user->fresh()); // deleted
```

### Inertia Page Assertions

Use `Inertia\Testing\AssertableInertia` for asserting Inertia response props:

```php
use Inertia\Testing\AssertableInertia as Assert;

$this->actingAs($user)
    ->get(route('security.edit'))
    ->assertInertia(fn (Assert $page) => $page
        ->component('settings/security')
        ->where('canManagePasskeys', true)
        ->where('passkeys', [])
        ->where('canManageTwoFactor', true)
        ->where('twoFactorEnabled', false)
        ->missing('requiresConfirmation'),
    );
```

Component paths in `assertInertia` match the page file path relative to `resources/js/pages/` (e.g., `'settings/security'` → `resources/js/pages/settings/security.tsx`).

### Auth State Assertions

```php
$this->assertAuthenticated();
$this->assertGuest();
```

---

## Test Coverage Areas

### Covered

**Auth flows** (`tests/Feature/Auth/`):
- Login (happy path, wrong password, rate limiting, two-factor redirect)
- Registration (screen render, user creation)
- Password reset (link request, notification sent, reset form, token validation)
- Email verification (prompt, notification sending)
- Password confirmation
- Two-factor challenge (redirect when unauthenticated, render page)

**Settings** (`tests/Feature/Settings/`):
- Profile display, update, email verification status
- Account deletion (happy path, wrong password guard)
- Security page (render with/without features, password confirmation redirect)
- Password update (happy path, wrong current password)

**Dashboard** (`tests/Feature/`):
- Guest redirect to login
- Authenticated access

---

## Gaps & Untested Areas

**Unit tests:** Virtually none. The `tests/Unit/ExampleTest.php` is a placeholder. Business logic in `app/Concerns/` traits, `app/Actions/Fortify/`, and model methods are only tested indirectly through feature tests.

**Passkey flows:** No tests for passkey registration, login, or deletion despite passkeys being a supported feature.

**Frontend:** No frontend test framework configured (no Vitest, Jest, Playwright, or Cypress). Zero React component tests or E2E tests.

**Authorization/permissions:** Spatie `HasRoles` is installed on `User`, but no tests exist for role or permission behavior.

**Appearance settings:** The appearance page has no feature test.

**API endpoints:** No API-specific tests (application is currently Inertia-only, no REST API).

---

## Frontend Testing

Not configured. No test runner (`vitest`, `jest`) in `package.json`. No test files under `resources/js/`. No E2E tooling (`playwright`, `cypress`) present.

---

*Testing analysis: 2026-05-31*
