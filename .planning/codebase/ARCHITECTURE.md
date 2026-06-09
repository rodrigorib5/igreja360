<!-- refreshed: 2026-05-31 -->
# Architecture

**Analysis Date:** 2026-05-31

## System Overview

```text
┌─────────────────────────────────────────────────────────────────────┐
│                     Browser (React 19 SPA)                          │
│   pages/welcome  │  pages/auth/*  │  pages/dashboard  │  pages/settings/* │
└────────┬─────────┴────────┬────────┴──────────┬────────┴────────┬────┘
         │  Inertia XHR / full-page visit        │                │
         ▼                                       ▼                ▼
┌─────────────────────────────────────────────────────────────────────┐
│                  Laravel 13 HTTP Layer                               │
│  HandleAppearance → HandleInertiaRequests → Controller              │
│  `bootstrap/app.php`  `app/Http/Middleware/`                        │
└────────┬───────────────────────────────────────────────────────────┘
         │
         ▼
┌──────────────────────┬──────────────────────────────────────────────┐
│  App Controllers     │  Fortify Controllers (vendor)                 │
│  `app/Http/          │  Login, Register, 2FA, Passkeys,             │
│   Controllers/`      │  Password Reset, Email Verify                 │
└────────┬─────────────┴──────────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────────┐
│  Actions / Concerns                                                  │
│  `app/Actions/Fortify/`   `app/Concerns/`                           │
└────────┬────────────────────────────────────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────────────────────────────────┐
│  Eloquent Models / Database                                          │
│  `app/Models/User.php`   MySQL (via `config/database.php`)          │
└─────────────────────────────────────────────────────────────────────┘
```

## Component Responsibilities

| Component | Responsibility | File |
|-----------|----------------|------|
| `HandleInertiaRequests` | Attach shared props (auth.user, name, sidebarOpen) to every Inertia response | `app/Http/Middleware/HandleInertiaRequests.php` |
| `HandleAppearance` | Read appearance cookie and share value with Blade view | `app/Http/Middleware/HandleAppearance.php` |
| `FortifyServiceProvider` | Register auth action overrides, wire Inertia views for all auth flows, configure rate limiters | `app/Providers/FortifyServiceProvider.php` |
| `AppServiceProvider` | Set CarbonImmutable dates, prohibit destructive DB commands in production, configure Password defaults | `app/Providers/AppServiceProvider.php` |
| `ProfileController` | Settings profile page render, profile update, account deletion | `app/Http/Controllers/Settings/ProfileController.php` |
| `SecurityController` | Settings security page (2FA status, passkeys list, password update) | `app/Http/Controllers/Settings/SecurityController.php` |
| `CreateNewUser` | User registration action (validation + model creation) | `app/Actions/Fortify/CreateNewUser.php` |
| `ResetUserPassword` | Password reset action | `app/Actions/Fortify/ResetUserPassword.php` |
| `User` | Core auth entity with 2FA, passkeys, roles/permissions | `app/Models/User.php` |
| `createInertiaApp` (frontend) | Bootstrap React SPA, assign layouts per page namespace | `resources/js/app.tsx` |

## Pattern Overview

**Overall:** Laravel MVC with Inertia.js as the view layer replacing Blade for all authenticated/SPA screens.

**Key Characteristics:**
- No JSON API — Inertia uses the same Laravel controllers as a traditional MVC app; controllers return `Inertia::render()` instead of views
- Auth flows are delegated entirely to Laravel Fortify; the app only overrides views and two action classes
- Form requests (`app/Http/Requests/`) handle all validation; reusable validation rules live in `app/Concerns/`
- Wayfinder generates TypeScript route helpers from Laravel routes, enabling type-safe `href` and `action` values on the frontend

## Layers

**Routing:**
- Purpose: Map HTTP requests to controllers; Fortify auto-registers auth routes
- Location: `routes/web.php`, `routes/settings.php`, `routes/console.php`
- Contains: Route definitions, middleware groups
- Depends on: Controllers, Middleware
- Used by: Laravel HTTP kernel

**Middleware:**
- Purpose: Pre/post-request concerns shared across all web requests
- Location: `app/Http/Middleware/`
- Contains: `HandleAppearance`, `HandleInertiaRequests`
- Depends on: Cookies, Inertia `Middleware` base class
- Used by: `bootstrap/app.php` web middleware stack

**Controllers:**
- Purpose: Receive requests, authorise, delegate to models/actions, return Inertia responses or redirects
- Location: `app/Http/Controllers/`, `app/Http/Controllers/Settings/`
- Contains: `ProfileController`, `SecurityController`; base `Controller`
- Depends on: Form Requests, Models, Inertia facade
- Used by: Router

**Form Requests:**
- Purpose: Authorisation + validation per HTTP action
- Location: `app/Http/Requests/`, `app/Http/Requests/Settings/`
- Contains: `ProfileUpdateRequest`, `ProfileDeleteRequest`, `PasswordUpdateRequest`, `TwoFactorAuthenticationRequest`
- Depends on: `app/Concerns/` validation rule traits
- Used by: Controllers

**Concerns (Validation Rule Traits):**
- Purpose: Reusable validation rule sets shared across form requests and Fortify actions
- Location: `app/Concerns/`
- Contains: `PasswordValidationRules`, `ProfileValidationRules`
- Depends on: Laravel Validation
- Used by: Form Requests, `CreateNewUser`, `ResetUserPassword`

**Actions:**
- Purpose: Business logic operations extracted from controllers, conforming to Fortify contracts
- Location: `app/Actions/Fortify/`
- Contains: `CreateNewUser`, `ResetUserPassword`
- Depends on: Models, Concerns
- Used by: Fortify internals via service provider binding

**Models:**
- Purpose: Eloquent ORM entities representing database tables
- Location: `app/Models/`
- Contains: `User`
- Depends on: Database
- Used by: Controllers, Actions

**Frontend Pages:**
- Purpose: React components rendered by Inertia as full page components
- Location: `resources/js/pages/`
- Contains: `welcome.tsx`, `dashboard.tsx`, `auth/*.tsx`, `settings/*.tsx`
- Depends on: Layouts, Components, Hooks, Wayfinder routes
- Used by: Inertia router on the client

## Data Flow

### Standard Authenticated Page Request

1. Browser navigates to `/dashboard` — Inertia sends XHR with `X-Inertia: true` header (`resources/js/app.tsx`)
2. Laravel kernel resolves route (`routes/web.php`) → applies `auth`, `verified` middleware
3. `HandleInertiaRequests::share()` injects `auth.user`, `name`, `sidebarOpen` into every response (`app/Http/Middleware/HandleInertiaRequests.php`)
4. `Route::inertia('dashboard', 'dashboard')` returns `Inertia::render('dashboard')` without a controller
5. Inertia middleware serialises component name + props as JSON
6. React receives JSON, `createInertiaApp` resolves `AppLayout` and renders `pages/dashboard.tsx` inside it (`resources/js/app.tsx`)

### Settings Profile Update

1. React form POSTs to `PATCH /settings/profile` via Inertia `router.patch()` using `@/actions/App/Http/Controllers/Settings/ProfileController` (Wayfinder)
2. `ProfileUpdateRequest::rules()` validates input via `ProfileValidationRules` trait (`app/Http/Requests/Settings/ProfileUpdateRequest.php`)
3. `ProfileController::update()` fills and saves the User model, flashes an Inertia toast, redirects to `profile.edit` (`app/Http/Controllers/Settings/ProfileController.php`)
4. Inertia handles the redirect transparently; toast appears via `use-flash-toast` hook

### Auth (Login)

1. User submits login form — Fortify's `AuthenticatedSessionController` handles `POST /login`
2. Rate limiter `login` applied (5/min per email+IP) — configured in `FortifyServiceProvider`
3. On success, Fortify redirects to `config/fortify.php` `home` → `/dashboard`
4. If 2FA enabled, Fortify redirects to `auth/two-factor-challenge` (rendered as `pages/auth/two-factor-challenge.tsx`)

**State Management:**
- Server-side session (Laravel session) for auth state
- Inertia shared props (`auth.user`) propagate authenticated user to all pages
- Appearance preference stored in `appearance` cookie (not in session), read by `HandleAppearance` middleware
- Sidebar state stored in `sidebar_state` cookie, surfaced via `sidebarOpen` shared prop

## Key Abstractions

**Inertia Shared Props:**
- Purpose: Server data available on every page without explicit passing
- Defined in: `app/Http/Middleware/HandleInertiaRequests.php`
- Props: `auth.user`, `name`, `sidebarOpen`
- Consumed via: `usePage().props` in React components

**Layout Resolution (Frontend):**
- Purpose: Automatically assign the correct shell layout per page namespace
- Defined in: `resources/js/app.tsx` `layout` callback
- Rules:
  - `welcome` → no layout
  - `auth/*` → `AuthLayout` (`resources/js/layouts/auth-layout.tsx`)
  - `settings/*` → `[AppLayout, SettingsLayout]` (nested)
  - default → `AppLayout` (`resources/js/layouts/app-layout.tsx`)

**Wayfinder Actions / Routes:**
- Purpose: Type-safe TypeScript functions for every Laravel controller action and named route
- Generated location: `resources/js/actions/` (controller actions), `resources/js/routes/` (named routes)
- Import pattern: `import { update } from '@/actions/App/Http/Controllers/Settings/ProfileController'`
- Usage: Pass directly to Inertia `router` calls or `href` props — never hard-code URLs

**Fortify Action Overrides:**
- Purpose: Customise user creation and password reset without modifying vendor code
- Files: `app/Actions/Fortify/CreateNewUser.php`, `app/Actions/Fortify/ResetUserPassword.php`
- Bound in: `FortifyServiceProvider::configureActions()`

## Entry Points

**Web HTTP:**
- Location: `bootstrap/app.php`
- Triggers: All HTTP requests via `public/index.php`
- Responsibilities: Binds middleware, routes (`routes/web.php`), exception handler

**Frontend SPA Bootstrap:**
- Location: `resources/js/app.tsx`
- Triggers: Browser page load or Vite HMR
- Responsibilities: Initialise Inertia React adapter, set layout strategy, init theme

**Artisan Console:**
- Location: `routes/console.php`
- Triggers: `php artisan` commands

## Architectural Constraints

- **No API routes file:** `routes/api.php` does not exist — this is a web-only application using Inertia rather than a decoupled API
- **Fortify owns auth routes:** All `/login`, `/register`, `/forgot-password`, etc. routes are registered by Fortify. Do not define them manually
- **Wayfinder is generated:** Files under `resources/js/actions/` and `resources/js/routes/` are auto-generated from PHP routes. Edit the PHP side; regenerate with the Vite plugin
- **No service layer:** Business logic sits in Action classes (`app/Actions/`) rather than a dedicated service directory; keep new business logic there
- **CarbonImmutable globally:** Date instances from Eloquent are immutable — calling modifier methods returns a new instance, never mutates

## Anti-Patterns

### Hard-coding URLs on the Frontend

**What happens:** Writing `href="/settings/profile"` or `router.visit('/login')` in a React component
**Why it's wrong:** Routes can change; Wayfinder provides type-safe helpers tied to the actual PHP routes
**Do this instead:** `import { edit } from '@/actions/App/Http/Controllers/Settings/ProfileController'; href={edit()}` or `import { login } from '@/routes'`

### Putting Validation Rules Directly in Controllers

**What happens:** Calling `$request->validate([...])` inside a controller method
**Why it's wrong:** Validation logic is not reusable and violates the existing pattern of Form Requests + Concerns
**Do this instead:** Create a Form Request in `app/Http/Requests/` that uses a `PasswordValidationRules` or `ProfileValidationRules` concern trait

### Modifying Vendor Fortify Controllers

**What happens:** Editing files under `vendor/laravel/fortify/`
**Why it's wrong:** Changes are lost on `composer update`
**Do this instead:** Override via `FortifyServiceProvider` (views) or Action classes in `app/Actions/Fortify/`

## Authentication and Authorization

**Authentication Provider:** Laravel Fortify v1

**Enabled Features** (`config/fortify.php`):
- `Features::registration()` — self-service sign-up
- `Features::resetPasswords()` — email password reset
- `Features::emailVerification()` — require email confirmation
- `Features::twoFactorAuthentication(confirm: true, confirmPassword: true)` — TOTP 2FA with confirmation flow
- `Features::passkeys(confirmPassword: true)` — WebAuthn/passkey login

**User Model Traits** (`app/Models/User.php`):
- `TwoFactorAuthenticatable` — TOTP secret, recovery codes
- `PasskeyAuthenticatable` — WebAuthn credential storage
- `HasRoles` (Spatie Permission) — role and permission management

**Guard:** `web` (session-based, cookie)

**Rate Limiting** (configured in `FortifyServiceProvider`):
- `login`: 5/min per email+IP
- `two-factor`: 5/min per session login ID
- `passkeys`: 10/min per credential ID or session + IP

**Middleware Guards on Routes:**
- `auth` — require session authentication
- `verified` — require email verification (`Illuminate\Auth\Middleware\EnsureEmailIsVerified`)
- `RequirePassword` — require recent password confirmation (security settings page)
- `throttle:6,1` — 6 requests/minute (password update route)

## Error Handling

**Strategy:** Laravel default exception handler with one customisation

**Patterns:**
- API paths (`api/*`) receive JSON error responses — configured in `bootstrap/app.php` `shouldRenderJsonWhen`
- All other exceptions render via Inertia's error page handling
- Form validation errors are returned as Inertia validation error props (422 response), displayed via `input-error.tsx` components

## Cross-Cutting Concerns

**Flash Messages:** `Inertia::flash('toast', ['type' => ..., 'message' => ...])` on the server; consumed by `use-flash-toast.ts` hook on the client, displayed by Sonner `<Toaster />`

**Appearance/Theme:** Cookie `appearance` read by `HandleAppearance` middleware, shared to Blade root view; `initializeTheme()` in `app.tsx` applies it before React renders

**Logging:** Laravel default (`config/logging.php`) — not customised

**Validation:** Form Request classes + reusable Concern traits; password complexity rules set in `AppServiceProvider` (strict in production, relaxed in dev)

---

*Architecture analysis: 2026-05-31*
