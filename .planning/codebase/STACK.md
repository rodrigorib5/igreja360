# Stack
_Last updated: 2026-06-09_

## Runtime

- **PHP 8.5** — server-side application logic, routing, models, controllers
  - Enforces strict typing, constructor property promotion, named arguments
  - Autoloaded via PSR-4: `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/`
- **Node.js 22** — frontend tooling; Vite 8 and TypeScript 5.7 are the practical floor
- **Package Managers**: Composer (PHP), npm with `package-lock.json`

## Framework

- **Laravel 13** (`laravel/framework ^13.7`) — core PHP framework; config in `config/`, entry via `artisan` and `public/index.php`
- **Inertia.js v3** (`inertiajs/inertia-laravel ^3.0`, `@inertiajs/react ^3.0`) — bridges Laravel routing to React SPA; pages in `resources/js/pages/`
- **Laravel Fortify v1** (`laravel/fortify ^1.37.2`) — authentication scaffolding; config `config/fortify.php`
- **Laravel Wayfinder v0** (`laravel/wayfinder ^0.1.14`) — generates typed TypeScript route/action functions; imported from `@/actions/` and `@/routes/`
- **Laravel Chisel v0** (`laravel/chisel ^0.1.0`) — Artisan code-generation tooling
- **Spatie Laravel Permission v8** (`spatie/laravel-permission ^8.0`) — roles and permissions; config `config/permission.php`

## Frontend

- **React 19** (`react ^19.2`) — UI library; React Compiler enabled via `babel-plugin-react-compiler`
- **TypeScript 5.7** (`typescript ^5.7.2`) — strict mode; path alias `@/*` → `resources/js/*`; JSX: `react-jsx`
- **Tailwind CSS v4** (`tailwindcss ^4.0`) — integrated via `@tailwindcss/vite` Vite plugin (no separate config file); animation: `tw-animate-css ^1.4`
- **Vite 8** (`vite ^8.0`) — bundler; config `vite.config.ts`; plugins: `laravel-vite-plugin ^3.0`, `@inertiajs/vite`, `@vitejs/plugin-react ^5.2`, `@tailwindcss/vite`, `@laravel/vite-plugin-wayfinder`
- **Radix UI** — headless primitives: avatar, checkbox, collapsible, dialog, dropdown-menu, label, navigation-menu, select, separator, slot, toggle, toggle-group, tooltip
- **Headless UI** `^2.2.0` — additional accessible components
- **lucide-react** `^0.475` — icon set
- **class-variance-authority** `^0.7` — variant-based class composition
- **clsx** `^2.1` + **tailwind-merge** `^3.0` — conditional class merging
- **sonner** `^2.0` — toast notifications
- **input-otp** `^1.4` — OTP input component
- **@laravel/passkeys** `^0.2.0` — WebAuthn/passkey UI helpers

## Database

- **Default (dev/test)**: SQLite (`database/database.sqlite`)
- **Production (Sail)**: PostgreSQL 18 (`DB_HOST=pgsql`, port 5432)
- **ORM**: Eloquent (Laravel built-in)
- **Migrations**: `database/migrations/`
- **Row-Level Security**: Enabled on tenant tables via PostgreSQL RLS in migrations
- **Multi-tenancy**: Custom `TenantScope` global scope (`app/Models/Scopes/TenantScope.php`) + `Tenantable` concern (`app/Models/Concerns/Tenantable.php`)

## Infrastructure

- **Docker / Laravel Sail** `^1.61` — all services containerised; compose config: `compose.yaml`
  - App (`laravel.test`): PHP 8.5, port 80
  - PostgreSQL 18: port 5432 (forwarded via `FORWARD_DB_PORT`)
  - Redis: accessible as `redis` inside Docker network, port 6379
  - Vite: port 5173 (hot reload inside container)
- **Sessions**: `database` driver
- **Cache**: `database` store (default)
- **Queue**: `database` driver; dev runner: `php artisan queue:listen --tries=1 --timeout=0`
- **Broadcasting**: `log` connection (default, no real-time bus)
- **Redis** (`phpredis` client): configured but not default; optional upgrade path for cache/queue

## Key Dependencies

### Composer (production)
| Package | Version | Purpose |
|---|---|---|
| `inertiajs/inertia-laravel` | `^3.0` | SSR/SPA bridge |
| `laravel/fortify` | `^1.37.2` | Auth scaffold |
| `laravel/framework` | `^13.7` | Core framework |
| `laravel/wayfinder` | `^0.1.14` | Typed route helpers |
| `laravel/chisel` | `^0.1.0` | Artisan generators |
| `laravel/tinker` | `^3.0` | REPL |
| `spatie/laravel-permission` | `^8.0` | Roles & permissions |

### Composer (dev)
| Package | Version | Purpose |
|---|---|---|
| `laravel/boost` | `^2.2` | MCP dev tooling |
| `laravel/pail` | `^1.2.5` | Log tail |
| `laravel/pao` | `^1.0.6` | Developer tooling |
| `laravel/pint` | `^1.27` | PHP code formatter |
| `laravel/sail` | `^1.61` | Docker dev environment |
| `phpunit/phpunit` | `^12.5.23` | Test runner |
| `fakerphp/faker` | `^1.24` | Test data generation |
| `mockery/mockery` | `^1.6` | Mocking |
| `nunomaduro/collision` | `^8.9.3` | Error reporting |

### npm (key)
| Package | Version | Purpose |
|---|---|---|
| `react` | `^19.2.0` | UI library |
| `tailwindcss` | `^4.0.0` | Styles |
| `vite` | `^8.0.0` | Bundler |
| `typescript` | `^5.7.2` | Type checking |
| `eslint` | `^9.17.0` | Linting |
| `prettier` | `^3.4.2` | Formatting |
| `@laravel/vite-plugin-wayfinder` | `^0.1.3` | Wayfinder Vite integration |
| `@inertiajs/react` | `^3.0.0` | Inertia React adapter |
| `@inertiajs/vite` | `^3.0.0` | Inertia SSR/Vite plugin |
| `@laravel/passkeys` | `^0.2.0` | WebAuthn UI helpers |

---

*Stack analysis: 2026-06-09*
