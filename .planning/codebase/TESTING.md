# Testing Patterns

**Analysis Date:** 2026-06-09

## Framework

**Runner:** PHPUnit v12 via Laravel's test runner.
**Config:** `phpunit.xml` at project root. Bootstrap: `vendor/autoload.php`.

**Run Commands (all via Sail):**
```bash
./vendor/bin/sail artisan test --compact                                              # All tests
./vendor/bin/sail artisan test --compact tests/Feature/SuperAdmin/ChurchFeatureTest.php  # Single file
./vendor/bin/sail artisan test --compact --filter=test_super_admin_can_enable        # Single test
```

**Test Environment (from `phpunit.xml`):**

| Variable | Value |
|---|---|
| `APP_ENV` | `testing` |
| `DB_DATABASE` | `testing` |
| `DB_URL` | `""` |
| `CACHE_STORE` | `array` |
| `MAIL_MAILER` | `array` |
| `QUEUE_CONNECTION` | `sync` |
| `SESSION_DRIVER` | `array` |
| `BCRYPT_ROUNDS` | `4` |
| `PULSE_ENABLED` | `false` |
| `TELESCOPE_ENABLED` | `false` |
| `NIGHTWATCH_ENABLED` | `false` |

## Test Structure

**Suites:** Two suites — `Unit` (`tests/Unit/`) and `Feature` (`tests/Feature/`). Almost all tests are Feature tests; the Unit suite contains only a placeholder.

**Directory Layout:**
```
tests/
├── TestCase.php
├── Unit/
│   └── ExampleTest.php           # Placeholder only
└── Feature/
    ├── Auth/
    │   ├── AuthenticationTest.php
    │   ├── EmailVerificationTest.php
    │   ├── PasswordConfirmationTest.php
    │   ├── PasswordResetTest.php
    │   ├── RegistrationTest.php
    │   ├── TwoFactorChallengeTest.php
    │   └── VerificationNotificationTest.php
    ├── Settings/
    │   ├── ProfileUpdateTest.php
    │   └── SecurityTest.php
    ├── SuperAdmin/
    │   ├── ChurchFeatureTest.php
    │   └── SuperAdminTest.php
    ├── Tenancy/
    │   ├── ResolveTenantTest.php
    │   └── TenantScopeTest.php
    ├── DashboardTest.php
    ├── ExampleTest.php
    └── MemberTenantIsolationTest.php
```

## Base Test Class

`tests/TestCase.php` extends `Illuminate\Foundation\Testing\TestCase` and adds one helper:

```php
protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
{
    if (! Features::enabled($feature)) {
        $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
    }
}
```

Used in auth tests conditional on Fortify feature flags (e.g., two-factor authentication). Call it at the start of the relevant test method or in `setUp()`.

## Test Patterns

**Database Refresh:** Every test class uses `use RefreshDatabase;`. (`LazilyRefreshDatabase` is not currently used — the `laravel-best-practices` skill recommends it as a performance improvement worth adopting.)

**Tenant Context Reset:** All tenant-related test classes clear the context in `setUp()`. This is a critical pattern — forgetting it causes tests to bleed tenant state:
```php
protected function setUp(): void
{
    parent::setUp();
    app(TenantContext::class)->clear();
}
```

**Test Method Naming:** `test_` prefix + snake_case description, with explicit `: void` return type:
```php
public function test_super_admin_can_enable_a_feature_for_a_church(): void
```

**Arrange / Act / Assert:** Explicit AAA structure. No shared model state in `setUp()` — each test creates its own fixtures via factories.

**HTTP Testing:**
```php
$this->actingAs($admin)
    ->put("/admin/churches/{$church->getKey()}/features", [
        'feature' => Feature::OnlineGiving->value,
        'is_enabled' => true,
    ])
    ->assertRedirect();

$this->actingAs($user)
    ->put(...)
    ->assertForbidden();

$this->get('/admin/churches')
    ->assertRedirect('/login');
```

**Inertia Assertions:**
```php
$response->assertInertia(fn ($page) => $page
    ->component('admin/churches/index')
    ->has('churches', 3)
    ->has('available_features')
);
```

Component path matches the file path relative to `resources/js/pages/` (e.g., `'admin/churches/index'` → `resources/js/pages/admin/churches/index.tsx`).

**Database Assertions:** Use `assertDatabaseHas()` to verify specific column values after mutations. Use `assertDatabaseCount()` for idempotency checks. (Note: the skill recommends `assertModelExists()` over `assertDatabaseHas()` for existence checks — this pattern is not yet adopted.)
```php
$this->assertDatabaseHas('church_features', [
    'ig001_church_id' => $church->getKey(),
    'feature' => Feature::OnlineGiving->value,
    'is_enabled' => true,
]);
$this->assertDatabaseCount('church_features', 1);
```

**Policy Assertions:** Checked directly on the model using `$user->can()`:
```php
$this->assertTrue($admin->can('view', $church));
$this->assertFalse($user->can('viewAny', Church::class));
```

**Middleware Testing (Direct Invocation):** Some middleware tests construct `Request` objects and invoke middleware directly instead of going through HTTP:
```php
private function makeRequest(string $host): Request
{
    return Request::create("http://{$host}/", 'GET');
}
private function runMiddleware(Request $request): void
{
    app(ResolveTenant::class)->handle($request, fn () => new Response('ok'));
}
```

**Exception Testing:** `$this->expectException(ExceptionClass::class)` before calling middleware that throws:
```php
$this->expectException(NotFoundHttpException::class);
$this->runMiddleware($this->makeRequest('unknown-church.altaris.test'));
```

**Config Override:** Use `config([...])` within tests to set values needed for the test scenario:
```php
config(['app.url' => 'http://altaris.test']);
```

**Soft Delete Testing:**
```php
$member->delete();
$this->assertCount(0, Member::all());
$this->assertCount(1, Member::withTrashed()->get());
```

**Pivot Assertions:** Attach and verify pivot data on the relationship:
```php
$member->ministerios()->attach($ministerio->getKey(), ['ig201_eh_lideranca_bol' => true]);
$this->assertTrue((bool) $member->ministerios->first()->pivot->ig201_eh_lideranca_bol);
```

## Factories

All factories in `database/factories/`. Extend `Factory` with `/** @extends Factory<Model> */` docblock.

**Available Factories and States:**

| Factory | File | States |
|---------|------|--------|
| `ChurchFactory` | `database/factories/ChurchFactory.php` | `inactive()` |
| `ChurchFeatureFactory` | `database/factories/ChurchFeatureFactory.php` | `disabled()` |
| `UserFactory` | `database/factories/UserFactory.php` | `forChurch(Church)`, `superAdmin()`, `unverified()`, `withTwoFactor()` |
| `MemberFactory` | `database/factories/MemberFactory.php` | `forChurch(Church)`, `ativo()`, `inativo()`, `membro()`, `congregado()`, `visitante()`, `batizado()` |
| `MinisterioFactory` | `database/factories/MinisterioFactory.php` | `forChurch(Church)`, `inativo()` |
| `SkillFactory` | `database/factories/SkillFactory.php` | `forChurch(Church)`, `inativo()` |
| `SociedadeInternaFactory` | `database/factories/SociedadeInternaFactory.php` | `forChurch(Church)` |
| `WorkAreaFactory` | `database/factories/WorkAreaFactory.php` | `forChurch(Church)` |

**Tenant Factory Pattern:** Every tenant-scoped factory provides `forChurch(Church $church): static` state and defaults to `Church::factory()` as the FK so standalone creation always works:
```php
// Default: creates its own church
Member::factory()->create();

// Explicit church: use forChurch()
Member::factory()->forChurch($church)->create();
```

**Named States:** Use named states rather than inline overrides:
```php
// Correct
User::factory()->superAdmin()->create();
Member::factory()->membro()->count(3)->create();

// Avoid (except when overriding specific test values)
User::factory()->create(['is_super_admin' => true]);
```

**Locale:** `MemberFactory` uses `fake('pt_BR')` for Brazilian locale data (names, addresses, phone numbers).

**Faker Approach:** `fake()` helper (not `$this->faker`) in factory `definition()` methods. `fake()->optional(0.7)->...` for non-required fields.

**Static Data Arrays:** Factories with domain vocabulary (ministry names, skill names) use `private static array $nomes = [...]` to avoid generic Faker output.

## Coverage Areas

**Well-Covered:**
- Auth flows: login, logout, registration, two-factor, email verification, password reset (`tests/Feature/Auth/`)
- Tenant isolation: query scoping, auto-fill on create, per-tenant count correctness (`tests/Feature/Tenancy/`)
- Super admin bypass: all policy methods, middleware enforcement, cross-tenant query access (`tests/Feature/SuperAdmin/`)
- Church feature toggles: enable, disable, idempotency, validation rejection, unauthorized access
- Member tenant isolation: all 5 tenant-scoped domain models, soft delete, pivot tables, local scopes (`tests/Feature/MemberTenantIsolationTest.php`)
- Profile settings: view, update, email change, account deletion (`tests/Feature/Settings/`)
- Dashboard access: guest redirect, authenticated access

**Coverage Gaps:**
- No unit tests for `TenantContext`, `TenantScope`, `Feature` enum `label()` method, or `EnsureSuperAdmin` middleware logic in isolation
- No tests for `ChurchController::index()` Inertia prop structure (only super admin feature test touches it incidentally)
- No tests for passkey flows (registration, login, deletion) despite `PasskeyAuthenticatable` being on `User`
- No tests for `SociedadeInterna` or `WorkArea` models beyond tenant isolation
- No tests for role/permission behavior (`HasRoles` from Spatie is installed but untested)
- No frontend tests: no Vitest, no Playwright, no Cypress configured
- No API-specific tests (application is Inertia-only; no REST API)
- `LazilyRefreshDatabase` not used (recommended over `RefreshDatabase` for performance)
- `assertModelExists()` not used (recommended over `assertDatabaseHas()` for existence checks)

## Test Helpers

**`skipUnlessFortifyHas(string $feature)`** (`tests/TestCase.php`) — marks a test as skipped when a Fortify feature flag is disabled.

**`actingAs($user)`** — standard Laravel helper, used pervasively for all authenticated test cases.

**`assertInertia(fn($page) => ...)`** — Inertia assertion helper for verifying component and prop shape.

**TenantContext reset** — `app(TenantContext::class)->clear()` in `setUp()` is a required pattern for all tenant-related test classes. Not yet extracted into a reusable trait or base class.

**Notification fake** (`tests/Feature/Auth/`):
```php
Notification::fake();
Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
    $response = $this->get(route('password.reset', $notification->token));
    $response->assertOk();
    return true;
});
```

**Rate Limiter manipulation** (`tests/Feature/Auth/AuthenticationTest.php`):
```php
RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);
```

---

*Testing analysis: 2026-06-09*
