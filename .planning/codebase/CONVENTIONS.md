# Coding Conventions

**Analysis Date:** 2026-05-31

## PHP Conventions

### Naming Patterns

**Classes:** PascalCase — `ProfileController`, `CreateNewUser`, `PasswordValidationRules`

**Methods:** camelCase, descriptive — `skipUnlessFortifyHas()`, `configureDefaults()`, `currentPasswordRules()`

**Variables:** camelCase — `$userId`, `$passwordInput`

**Database columns:** snake_case — `email_verified_at`, `two_factor_confirmed_at`, `credential_id`

**Table names:** plural snake_case — `users`, `passkeys`, `password_reset_tokens`, `permission_tables`

**Foreign keys:** `{singular_model}_id` pattern — `user_id` in `passkeys` table

### File & Directory Naming

**Controllers:** `{Resource}Controller.php` in `app/Http/Controllers/{Namespace}/`

**Form Requests:** `{Action}{Resource}Request.php` — `ProfileUpdateRequest`, `ProfileDeleteRequest`, `PasswordUpdateRequest`

**Traits/Concerns:** Descriptive noun + "Rules" suffix for validation traits — `PasswordValidationRules`, `ProfileValidationRules` in `app/Concerns/`

**Actions:** Action verb + noun — `CreateNewUser`, `ResetUserPassword` in `app/Actions/Fortify/`

**Migrations:** `{YYYY_MM_DD_HHMMSS}_{verb}_{description}.php`

### Type Hints & Return Types

All methods have explicit return types and typed parameters:

```php
public function edit(Request $request): Response
public function update(ProfileUpdateRequest $request): RedirectResponse
public function destroy(ProfileDeleteRequest $request): RedirectResponse
protected function profileRules(?int $userId = null): array
protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
```

### PHPDoc Blocks

Used for method documentation and array shape types. Do not use inline comments for routine logic — only for exceptional complexity:

```php
/**
 * Get the validation rules that apply to the request.
 *
 * @return array<string, ValidationRule|array<mixed>|string>
 */
public function rules(): array

/**
 * @use HasFactory<UserFactory>
 */
use HasFactory, Notifiable, ...;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
```

### Constructor Property Promotion

Use PHP 8 constructor property promotion. Do not leave empty zero-parameter constructors.

### Control Structures

Always use curly braces, even for single-line bodies (enforced by Pint + ESLint `curly: ['error', 'all']`).

### Model Conventions

Use PHP 8 attributes for `$fillable` and `$hidden` instead of array properties:

```php
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
```

Casts defined via `protected function casts(): array` method (not `$casts` property).

### Validation

Extract reusable validation rule sets into traits in `app/Concerns/`. FormRequests delegate to these traits:

```php
// app/Concerns/ProfileValidationRules.php
trait ProfileValidationRules {
    protected function profileRules(?int $userId = null): array { ... }
    protected function nameRules(): array { ... }
    protected function emailRules(?int $userId = null): array { ... }
}

// FormRequest uses the trait
class ProfileUpdateRequest extends FormRequest {
    use ProfileValidationRules;
    public function rules(): array {
        return $this->profileRules($this->user()->id);
    }
}
```

### Flash Messages / Toasts

Use `Inertia::flash()` to send toast notifications from controllers:

```php
Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);
return to_route('profile.edit');
```

### Redirects

Prefer `to_route()` helper over `redirect()->route()`:

```php
return to_route('profile.edit');
return back();
return redirect('/');
```

### Fortify Feature Guards

Use the custom `skipUnlessFortifyHas()` helper (defined in `tests/TestCase.php`) in test `setUp()` or at test start:

```php
protected function setUp(): void {
    parent::setUp();
    $this->skipUnlessFortifyHas(Features::registration());
}
```

---

## TypeScript / React Conventions

### File Naming

**Pages:** lowercase with hyphens — `login.tsx`, `two-factor-challenge.tsx`, `reset-password.tsx`

**Components:** lowercase with hyphens — `delete-user.tsx`, `manage-two-factor.tsx`, `input-error.tsx`, `app-sidebar.tsx`

**Hooks:** `use-{name}.ts` or `use-{name}.tsx` — `use-appearance.tsx`, `use-flash-toast.ts`, `use-mobile.tsx`

**UI primitives:** `resources/js/components/ui/` — `button.tsx`, `dialog.tsx`, `label.tsx`

**Layouts:** lowercase in `resources/js/layouts/` — `app-layout.tsx`, `auth-layout.tsx`

**Types:** grouped in `resources/js/types/` — `auth.ts`, `navigation.ts`, `ui.ts`, re-exported via `index.ts`

### Component Naming

Components are exported as PascalCase default exports from kebab-case files:

```typescript
// File: resources/js/components/delete-user.tsx
export default function DeleteUser() { ... }

// File: resources/js/components/heading.tsx
export default function Heading({ title, description, variant = 'default' }: { ... }) { ... }
```

UI primitives (in `components/ui/`) use named exports:

```typescript
// File: resources/js/components/ui/button.tsx
function Button({ className, variant, size, asChild = false, ...props }) { ... }
export { Button, buttonVariants }
```

### Props Pattern

Inline type definitions for simple components, named types for shared/reusable shapes:

```typescript
// Inline for local-only props
export default function Heading({
    title,
    description,
    variant = 'default',
}: {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
}) { ... }

// Named type when shared or complex
type Props = {
    status?: string;
    canResetPassword: boolean;
};
export default function Login({ status, canResetPassword }: Props) { ... }
```

### Type Imports

Use `import type` for type-only imports (enforced by ESLint `@typescript-eslint/consistent-type-imports`):

```typescript
import type { Auth } from '@/types';
import type { BreadcrumbItem } from '@/types/navigation';
import type { PropsWithChildren } from 'react';
```

### Import Order

ESLint enforces: builtin → external → internal → parent → sibling → index, alphabetized within groups.

```typescript
// External
import { Form, Head, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
// Internal (via @/ alias)
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
// Types last using top-level import type
import type { Auth } from '@/types';
```

### Path Aliases

`@/` maps to `resources/js/`. Always use `@/` for internal imports; never use relative paths crossing directories.

### Form Handling

Use Inertia v3 `<Form>` component with Wayfinder action bindings. The render prop pattern exposes `{ processing, errors, resetAndClearErrors }`:

```typescript
<Form
    {...ProfileController.update.form()}
    options={{ preserveScroll: true }}
    className="space-y-6"
>
    {({ processing, errors }) => (
        <>
            <Input name="name" />
            <InputError message={errors.name} />
            <Button disabled={processing}>Save</Button>
        </>
    )}
</Form>
```

For named routes without a controller action object, use the route helper directly:

```typescript
<Form {...store.form()} resetOnSuccess={['password']}>
```

### Wayfinder Integration

Import controller actions from `@/actions/` (auto-generated), named routes from `@/routes/`:

```typescript
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { store } from '@/routes/login';
import { edit } from '@/routes/profile';
import { register } from '@/routes';
```

Do NOT hardcode URLs. Always use Wayfinder-generated functions.

### Layout Assignment

Layouts are assigned via static property on the page component (Inertia v3 layout props):

```typescript
// Auth layout with metadata
Login.layout = {
    title: 'Log in to your account',
    description: 'Enter your email and password below to log in',
};

// App layout with breadcrumbs
Profile.layout = {
    breadcrumbs: [{ title: 'Profile settings', href: edit() }],
};
```

Global layout routing is handled in `resources/js/app.tsx` via the `layout` callback based on page name prefix.

### Hook Naming

All hooks prefixed `use` in camelCase: `useFlashToast`, `useAppearance`, `useCurrentUrl`.

### Flash Toasts

Flash messages from the server are consumed via the `useFlashToast` hook (registered in the root layout):

```typescript
// resources/js/hooks/use-flash-toast.ts
export function useFlashToast(): void {
    useEffect(() => {
        return router.on('flash', (event) => {
            const data = (event as CustomEvent).detail?.flash?.toast as FlashToast;
            if (data) { toast[data.type](data.message); }
        });
    }, []);
}
```

### Tailwind CSS Conventions

- Use `cn()` from `@/lib/utils` (wraps `clsx` + `tailwind-merge`) for conditional class composition:
  ```typescript
  className={cn('w-full justify-start', { 'bg-muted': isCurrentOrParentUrl(item.href) })}
  ```
- Use Tailwind v4 utility classes; design tokens accessed as CSS variables (`text-muted-foreground`, `bg-primary`, `border-input`)
- Dark mode via `.dark` class on `<html>` — toggle managed by `use-appearance.tsx`
- `prettier-plugin-tailwindcss` enforces class ordering automatically

### `data-test` Attributes

Interactive elements that are test targets use `data-test` attributes:

```typescript
<Button data-test="login-button">Log in</Button>
<Button data-test="delete-user-button">Delete account</Button>
<button data-test="confirm-delete-user-button">Delete account</button>
```

---

## Code Formatting

**PHP:** Laravel Pint with `"preset": "laravel"` (`pint.json`). Run `vendor/bin/pint --dirty --format agent` after any PHP change.

**TypeScript/React:** Prettier v3 with `prettier-plugin-tailwindcss`. Run `npm run format` to apply.

**Linting:** ESLint v9 flat config (`eslint.config.js`). Run `npm run lint` to auto-fix.

Key ESLint rules:
- `curly: ['error', 'all']` — always use braces
- `@stylistic/brace-style: '1tbs'` — opening brace on same line
- `@stylistic/padding-line-between-statements` — blank lines around control flow
- `import/order` — alphabetized group ordering
- `@typescript-eslint/consistent-type-imports` — separate `import type` statements

Note: `resources/js/actions/**`, `resources/js/components/ui/*`, `resources/js/routes/**`, and `resources/js/wayfinder/**` are excluded from ESLint (auto-generated files).

---

## Database Naming

**Tables:** plural snake_case — `users`, `passkeys`, `sessions`, `password_reset_tokens`

**Columns:** snake_case — `email_verified_at`, `two_factor_secret`, `credential_id`, `last_used_at`

**Primary keys:** `id` (bigint auto-increment via `$table->id()`)

**Foreign keys:** `{singular_table_name}_id` — `user_id` in `passkeys`

**Timestamps:** `created_at`, `updated_at` via `$table->timestamps()`; custom timestamps follow `{event}_at` pattern — `email_verified_at`, `last_used_at`, `two_factor_confirmed_at`

**Migrations:** anonymous class syntax (`return new class extends Migration`), always implement `down()`.

---

*Convention analysis: 2026-05-31*
