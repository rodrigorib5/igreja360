# Coding Conventions

**Analysis Date:** 2026-06-09

## PHP Style

**Formatter:** Laravel Pint with `"preset": "laravel"` (`pint.json`). Run via Sail:
```bash
./vendor/bin/sail exec laravel.test vendor/bin/pint --dirty --format agent
```

**Type Hints:** All method parameters and return types are explicitly declared:
```php
public function handle(Request $request, Closure $next): Response
public function forChurch(Church $church): static
public function isSuperAdmin(): bool
public function apply(Builder $builder, Model $model): void
```

**Return Types:** Every public method carries an explicit return type — `void`, `bool`, `array`, `static`, relation types (`BelongsTo`, `HasMany`, `BelongsToMany`), and Inertia `Response` / `RedirectResponse`.

**Constructor Promotion:** PHP 8 constructor property promotion is used where applicable. Empty zero-parameter constructors are omitted.

**PHPDoc:** Used selectively — primarily for generic type parameters on factories and relationships. Inline comments only for non-obvious logic. Array shape types in docblocks where relevant.
```php
/** @use HasFactory<UserFactory> */
/** @return BelongsTo<Church, $this> */
/** @extends Factory<Member> */
/** @return array<string, ValidationRule|array<mixed>|string> */
```

**Enums:** TitleCase case names (`OnlineGiving`, `EventManagement`). String-backed enums. `label()` method for human display. Located in `app/Enums/`.
```php
enum Feature: string {
    case OnlineGiving = 'online_giving';
    public function label(): string { ... }
}
```

**Casts:** Defined via the `casts(): array` method (not the `$casts` property). Boolean columns cast as `'boolean'`; date columns as `'date'` or `'datetime'`; enum columns cast to their class.

**Fillable:** Declared using PHP 8 `#[Fillable([...])]` attribute, not `$fillable` property.
```php
#[Fillable(['ig001_name_s', 'ig001_slug_s', 'ig001_is_active_bol'])]
```

**Hidden:** Declared using PHP 8 `#[Hidden([...])]` attribute (on `User`).

**Curly Braces:** Always used for all control structures, even single-line.

## Naming

### Database Column Convention (Domain Tables)

All domain columns follow a structured prefix schema:
- Pattern: `ig{table_number}_{descriptive_name}_{type_suffix}`
- Type suffixes: `_s` = string/varchar, `_dt` = date, `_bol` = boolean, `_t` = text
- Examples: `ig100_nome_completo_s`, `ig100_data_nascimento_dt`, `ig100_batizado_bol`, `ig100_observacoes_t`

The prefix number matches the table number the column belongs to (e.g., all `ig100_*` columns are on `ig100_members`). The tenant FK `ig001_church_id` appears on every tenant-scoped table.

### Table Names

Prefixed with `ig{number}_` in plural form:
- `ig001_churches`, `ig100_members`, `ig200_ministerios`, `ig210_sociedades_internas`
- `ig300_work_areas`, `ig310_skills`

Non-domain tables follow standard Laravel naming: `users`, `sessions`, `passkeys`, `password_reset_tokens`.

### Primary Keys

Prefixed with table number: `ig001_id`, `ig100_id`, `ig200_id`, etc. Domain models always use UUIDs via `HasUuids`.

Standard tables use `id` (bigint autoincrement via `$table->id()`).

### PHP Classes

| Type | Convention | Example |
|------|-----------|---------|
| Controllers | PascalCase, grouped by domain | `ChurchController`, `ProfileController` |
| Models | PascalCase singular | `Church`, `Member`, `Ministerio` |
| Policies | `{Model}Policy` | `ChurchPolicy` |
| Middleware | Descriptive PascalCase | `EnsureSuperAdmin`, `ResolveTenant` |
| Enums | PascalCase class, TitleCase cases | `Feature`, `Feature::OnlineGiving` |
| Model Traits | PascalCase in `app/Models/Concerns/` | `Tenantable` |
| Global Scopes | PascalCase + `Scope` suffix | `TenantScope` |
| Form Requests | `{Action}{Resource}Request` | `ProfileUpdateRequest` |
| Validation Traits | Noun + `ValidationRules` | `ProfileValidationRules` |
| Actions | Verb + Noun | `CreateNewUser`, `ResetUserPassword` |
| Factories | `{Model}Factory` | `MemberFactory` |

### Test Methods

`test_{snake_case_description}` with explicit `void` return type:
```php
public function test_super_admin_can_enable_a_feature_for_a_church(): void
```

### Frontend Files

- Pages: kebab-case filenames matching the Inertia render path — `resources/js/pages/admin/churches/index.tsx` → `Inertia::render('admin/churches/index', ...)`
- Components: kebab-case filenames in `resources/js/components/` — `nav-main.tsx`
- Hooks: `use-{name}.ts` / `use-{name}.tsx`

## Model Conventions

**Fillable:** `#[Fillable([...])]` attribute. All tenant-scoped models include `ig001_church_id`.

**Table:** Explicit `protected $table = 'ig{number}_{plural_name}'` on all domain models.

**Primary Key:** Explicit `protected $primaryKey = 'ig{number}_id'` on domain models.

**Traits:** Tenant-scoped models use `Tenantable` + `HasUuids`. Models with deletion tracking also use `SoftDeletes` (e.g., `Member`).

**Relationships:** Always carry `/** @return RelationType<Related, $this> */` PHPDoc. Method names are camelCase, using Portuguese or English matching domain terminology:
```php
/** @return BelongsTo<SociedadeInterna, $this> */
public function sociedadeInterna(): BelongsTo
/** @return BelongsToMany<Ministerio, $this> */
public function ministerios(): BelongsToMany
```

**Pivot Tables:** `withPivot([...])` lists all pivot columns; `withTimestamps()` always added:
```php
$this->belongsToMany(Ministerio::class, 'ig201_member_ministerio', 'ig100_member_id', 'ig200_ministerio_id')
    ->withPivot('ig201_eh_lideranca_bol')
    ->withTimestamps();
```

**Local Scopes:** Signature `scopeX(Builder $query): void` (void, not Builder return). Named in Portuguese or English matching domain concepts:
```php
public function scopeAtivos(Builder $query): void
public function scopeMembros(Builder $query): void
public function scopeConvocaveis(Builder $query): void
```

**Global Scopes:** Only `TenantScope` is used globally, registered via `bootTenantable()` in the `Tenantable` trait. Super admins bypass the scope via an Auth check.

**Casts:** Always method form `casts(): array`, not `$casts` property.

## Controller Conventions

**Thin Controllers:** Methods kept short (typically under 20 lines). Data mapping to arrays happens inline in the controller, not in separate Resource classes for non-API routes.

**Validation:** Inline `$request->validate([...])` for simple mutation actions. `FormRequest` classes for complex or reused validation.

**Response Types:** Inertia pages → `Inertia\Response`. Redirect actions → `Illuminate\Http\RedirectResponse`. No `JsonResponse` for web routes.

**Redirects:**
```php
return back();                     // after simple mutations
return to_route('profile.edit');   // named route redirect
return redirect('/');              // literal path redirect
```

**Flash Messages:**
```php
Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);
```

**Authorization:** Via policy checks (`$admin->can('view', $church)`). Super admin bypass handled in `ChurchPolicy::before()`.

**Grouping:** Controllers grouped in subdirectories: `Admin/`, `Settings/`.

**Base Controller:** `app/Http/Controllers/Controller.php` is an empty abstract class — no shared base methods.

## Validation Conventions

**Reusable Rules:** Extracted into traits in `app/Concerns/`. FormRequests use these traits:
```php
trait ProfileValidationRules {
    protected function profileRules(?int $userId = null): array { ... }
}
class ProfileUpdateRequest extends FormRequest {
    use ProfileValidationRules;
    public function rules(): array { return $this->profileRules($this->user()->id); }
}
```

**Array Notation:** Rule arrays use array notation `['required', 'string', 'max:255']`, not pipe-delimited strings.

**Enum Validation:** Via `Illuminate\Validation\Rules\Enum`:
```php
'feature' => ['required', new Enum(Feature::class)]
```

## Frontend Conventions

**Language:** TypeScript (`.tsx` for React components, `.ts` for utilities). All props and local interfaces explicitly typed.

**Component Exports:** Named exports for shared/UI components. Default exports for page components.

**Props Typing:** Inline `interface` at top of file for page component props:
```tsx
interface Props {
    churches: Church[];
    available_features: AvailableFeature[];
}
export default function AdminChurches({ churches, available_features }: Props) { ... }
```

**Layout:** Set via static property `Component.layout = { breadcrumbs: [...] }` on page components.

**Wayfinder:** Always use Wayfinder-generated typed routes. Import from `@/routes/` (named routes) or `@/actions/` (controllers). Never hardcode URLs.
```tsx
import admin from '@/routes/admin';
router.put(admin.churches.features.update({ church: church.id }).url, ...)
```

**Path Aliases:** `@/` maps to `resources/js/`. Always use for internal imports.

**Styling:** Tailwind CSS v4. `cn()` from `@/lib/utils` for conditional class composition. ShadCN-style UI primitives in `resources/js/components/ui/`.

**Type Imports:** `import type` for type-only imports.

## Comments

**PHPDoc:** Generic type annotations on factories and relationships. Array shape return types on validation rule methods.

**Trait Documentation:** PHPDoc block on traits explains usage contract — when to apply, what columns are required:
```php
/**
 * Automatically scopes Eloquent queries and new records to the current tenant.
 *
 * Add this trait to every business entity that must be isolated per church.
 * The model must have an `ig001_church_id` (uuid) column referencing `ig001_churches.ig001_id`.
 */
```

**Controller Method Comments:** Short one-line PHPDoc descriptions on public controller methods (e.g., `/** Show the user's profile settings page. */`).

**Policy Comments:** One-line explanation on `before()` hook describing the bypass rule.

**Inline Comments:** Avoided for obvious logic. Not used for routine getters/setters.

## Code Formatting

**PHP:** Laravel Pint `laravel` preset.

**TypeScript/React:** Prettier v3 with `prettier-plugin-tailwindcss`.

**Linting:** ESLint v9 flat config. Key rules:
- `curly: ['error', 'all']` — always use braces
- `@typescript-eslint/consistent-type-imports` — separate `import type` statements
- `import/order` — alphabetized group ordering

Auto-generated directories excluded from ESLint: `resources/js/actions/**`, `resources/js/routes/**`, `resources/js/wayfinder/**`, `resources/js/components/ui/*`.

---

*Convention analysis: 2026-06-09*
