# Stack

**Analysis Date:** 2026-05-31

## Languages

**PHP 8.5** - Server-side application logic, routing, models, controllers
- Enforces strict typing, constructor property promotion, named arguments
- Autoloaded via PSR-4: `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/`

**TypeScript 5.7** - All frontend code in `resources/js/`
- Strict mode enabled (`"strict": true`, `"noImplicitAny": true`)
- Target: ESNext, module resolution: bundler
- Path alias: `@/*` → `resources/js/*`
- JSX: `react-jsx`

## Frameworks

**Laravel 13** (`laravel/framework ^13.7`) - Core PHP framework
- Config: `config/app.php`, `config/auth.php`, etc.
- Entry: `artisan`, `public/index.php`

**Inertia.js v3** (`inertiajs/inertia-laravel ^3.0`, `@inertiajs/react ^3.0`)
- Bridges Laravel routing to React SPA rendering
- Server renders via `Inertia::render()` in controllers
- Pages live in `resources/js/pages/`
- SSR entry: `vite build --ssr` via `@inertiajs/vite ^3.0`

**React 19** (`react ^19.2`, `react-dom ^19.2`)
- React Compiler enabled via `babel-plugin-react-compiler`
- Types: `@types/react ^19.2`, `@types/react-dom ^19.2`

**Laravel Fortify v1** (`laravel/fortify ^1.37.2`)
- Authentication scaffolding: registration, login, password reset, email verification
- Two-factor authentication (TOTP) enabled
- Passkeys (WebAuthn) enabled via `@laravel/passkeys ^0.2`
- Config: `config/fortify.php`

**TailwindCSS v4** (`tailwindcss ^4.0`)
- Integrated via `@tailwindcss/vite` Vite plugin (no separate config file)
- Animation utilities: `tw-animate-css ^1.4`

## Key Libraries

**UI Components:**
- `@radix-ui/*` — Headless primitives: avatar, checkbox, collapsible, dialog, dropdown-menu, label, navigation-menu, select, separator, slot, toggle, toggle-group, tooltip
- `@headlessui/react ^2.2` — Additional headless UI components
- `lucide-react ^0.475` — Icon set
- `class-variance-authority ^0.7` — Variant-based class composition
- `clsx ^2.1` + `tailwind-merge ^3.0` — Conditional class merging
- `sonner ^2.0` — Toast notifications
- `input-otp ^1.4` — OTP input component
- `components.json` — Component registry configuration (shadcn/ui pattern)

**Laravel Wayfinder v0** (`laravel/wayfinder ^0.1.14`, `@laravel/vite-plugin-wayfinder ^0.1.3`)
- Generates TypeScript route/action functions at build time
- Imported from `@/actions/` (controllers) and `@/routes/` (named routes)
- Vite plugin configured with `formVariants: true`

**spatie/laravel-permission v8** — Role and permission management
- Config: `config/permission.php`
- Models: `Spatie\Permission\Models\Role`, `Spatie\Permission\Models\Permission`

**laravel/chisel ^0.1** — Laravel developer tooling package (production)

## Build & Tooling

**Vite 8** (`vite ^8.0`) — Frontend bundler and dev server
- Config: `vite.config.ts`
- Plugins: `laravel-vite-plugin ^3.0`, `@inertiajs/vite`, `@vitejs/plugin-react ^5.2`, `@tailwindcss/vite`, `@laravel/vite-plugin-wayfinder`
- Font loading: Bunny Fonts (`Instrument Sans`, weights 400/500/600) via `laravel-vite-plugin/fonts`
- Entrypoints: `resources/css/app.css`, `resources/js/app.tsx`

**ESLint 9** (`eslint ^9.17`) — JavaScript/TypeScript linting
- Config: `eslint.config.js`
- Plugins: `@eslint/js`, `typescript-eslint`, `eslint-plugin-react`, `eslint-plugin-react-hooks`, `eslint-plugin-import`, `@stylistic/eslint-plugin`, `eslint-config-prettier`, `eslint-import-resolver-typescript`

**Prettier 3** (`prettier ^3.4`) — Code formatting
- Covers `resources/` directory
- Plugin: `prettier-plugin-tailwindcss` for class sorting

**Laravel Pint v1** (`laravel/pint ^1.27`) — PHP code formatter
- Config: `pint.json`
- Run: `vendor/bin/pint --dirty --format agent`

**PHPUnit 12** (`phpunit/phpunit ^12.5`) — PHP test runner
- Config: `phpunit.xml`

**Laravel Sail v1** (`laravel/sail ^1.61`) — Docker dev environment
- Config: `compose.yaml`

**Laravel Pail v1** (`laravel/pail ^1.2`) — Real-time log viewer (dev)

**Laravel Boost v2** (`laravel/boost ^2.2`) — MCP dev tooling (dev)

**Laravel Pao v1** (`laravel/pao ^1.0`) — Developer tooling (dev)

**Concurrently** (`concurrently ^9.0`) — Run multiple dev processes in parallel

## Infrastructure

**Database:** SQLite (default, `database/database.sqlite`); MySQL, MariaDB, PostgreSQL, SQL Server also configured in `config/database.php`

**Cache:** Database driver (default), with Redis, file, Memcached, DynamoDB options available — `config/cache.php`

**Queue:** Database driver (default) using `jobs` table; Redis, SQS, Beanstalkd options available — `config/queue.php`

**Sessions:** Database driver — `SESSION_DRIVER=database`

**File Storage:** Local filesystem (default); AWS S3 configured — `config/filesystems.php`

**Redis:** `phpredis` client configured (optional, not default) — host `127.0.0.1:6379`

**Package Manager:** npm with `package-lock.json`; pnpm workspace file (`pnpm-workspace.yaml`) also present

**Runtime Versions:**
- PHP: 8.5.0
- Node.js: 22.22.2

---

*Stack analysis: 2026-05-31*
