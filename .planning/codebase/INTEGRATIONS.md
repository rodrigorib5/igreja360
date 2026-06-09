# Integrations

**Analysis Date:** 2026-05-31

## External Services

**AWS (configured, not active by default):**
- S3 — file storage disk (`config/filesystems.php`, `s3` disk)
- SES — transactional email (`config/mail.php`, `ses` mailer)
- SQS — queue backend (`config/queue.php`, `sqs` connection)
- DynamoDB — cache store (`config/cache.php`, `dynamodb` store)
- Credentials: `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`

**Postmark (configured, not active by default):**
- Transactional email provider (`config/mail.php`, `postmark` mailer)
- Credential: `POSTMARK_API_KEY` via `config/services.php`

**Resend (configured, not active by default):**
- Transactional email provider (`config/mail.php`, `resend` mailer)
- Credential: `RESEND_API_KEY` via `config/services.php`

**Slack (configured, not active by default):**
- Notifications channel (`config/services.php`)
- Credentials: `SLACK_BOT_USER_OAUTH_TOKEN`, `SLACK_BOT_USER_DEFAULT_CHANNEL`

**Redis (configured, not active by default):**
- Client: `phpredis` (env `REDIS_CLIENT`)
- Used for: cache store, queue connection (optional)
- Connection: `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`

**Laravel Boost (MCP server, dev only):**
- Package: `laravel/boost` ^2.2 (dev dependency)
- Provides MCP tools: `database-query`, `database-schema`, `get-absolute-url`, `browser-logs`, `search-docs`
- Config: `vendor/laravel/boost/config/boost.php`

**Laravel MCP:**
- Package: `laravel/mcp` (vendored at `vendor/laravel/mcp/`)
- Config: `vendor/laravel/mcp/config/mcp.php`

## Authentication

**Laravel Fortify (`laravel/fortify` ^1.37.2):**
- Config: `config/fortify.php`
- Guard: `web`
- Username field: `email`
- Actions: `app/Actions/Fortify/CreateNewUser.php`, `app/Actions/Fortify/ResetUserPassword.php`
- Provider: `app/Providers/FortifyServiceProvider.php`

**Enabled Fortify Features:**
- User registration
- Password reset
- Email verification
- Two-factor authentication (TOTP, with confirmation)
- Passkeys (WebAuthn) — `@laravel/passkeys` ^0.2.0 frontend package

**Passkeys (WebAuthn):**
- Backend: `laravel/passkeys` (vendored at `vendor/laravel/passkeys/`)
- Frontend: `@laravel/passkeys` ^0.2.0 (`package.json`)
- Relying party ID: derived from `APP_URL`
- Secret env var: `PASSKEYS_USER_HANDLE_SECRET` (falls back to `APP_KEY`)

**Role-based Access Control:**
- Package: `spatie/laravel-permission` ^8.0
- Config: `config/permission.php`
- No external service dependency — data stored in local database

## Queue & Jobs

**Default driver:** `database` (env `QUEUE_CONNECTION=database`)

**Available connections (`config/queue.php`):**
- `database` — jobs table `jobs`, retry after 90s, uses `DB_QUEUE_CONNECTION`
- `sync` — synchronous in-process execution
- `redis` — uses `REDIS_QUEUE_CONNECTION`
- `sqs` — AWS SQS, requires `AWS_ACCESS_KEY_ID`/`AWS_SECRET_ACCESS_KEY`
- `beanstalkd` — `BEANSTALKD_QUEUE_HOST`
- `deferred` / `background` — Laravel built-in drivers
- `failover` — falls back from `database` to `deferred`

**Failed jobs:** stored in `failed_jobs` table (driver `database-uuids`)

**Job batching:** stored in `job_batches` table

**Dev runner:** `php artisan queue:listen --tries=1 --timeout=0` (via `composer run dev`)

## Cache

**Default store:** `database` (env `CACHE_STORE=database`)

**Available stores (`config/cache.php`):**
- `database` — `cache` table, uses `DB_CACHE_CONNECTION`
- `file` — `storage/framework/cache/data`
- `redis` — `REDIS_CACHE_CONNECTION`, database index 1
- `memcached` — `MEMCACHED_HOST`, `MEMCACHED_PORT`
- `dynamodb` — AWS DynamoDB, `DYNAMODB_CACHE_TABLE`
- `storage` — filesystem disk, `CACHE_STORAGE_DISK`
- `array` — in-memory, test use
- `failover` — falls back `database` → `array`

**Cache prefix:** slugified `APP_NAME` + `-cache-`

## Storage

**Default disk:** `local` (env `FILESYSTEM_DISK=local`)

**Disks (`config/filesystems.php`):**
- `local` — `storage/app/private`, served via Laravel, not publicly accessible
- `public` — `storage/app/public`, URL `{APP_URL}/storage`, publicly accessible
- `s3` — AWS S3, requires `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_DEFAULT_REGION`

**Symlink:** `public/storage` → `storage/app/public` (via `php artisan storage:link`)

## Email

**Default mailer:** `log` (env `MAIL_MAILER=log`, logs to Laravel log channel)

**Available mailers (`config/mail.php`):**
- `log` — writes to log (default in dev)
- `smtp` — `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`
- `ses` — AWS SES (requires AWS credentials in `config/services.php`)
- `postmark` — requires `POSTMARK_API_KEY`
- `resend` — requires `RESEND_API_KEY`
- `sendmail` — local sendmail binary
- `array` — in-memory (tests)
- `failover` — `smtp` → `log`
- `roundrobin` — alternates `ses` and `postmark`

**From address:** `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME`

## Environment Variables

External-facing variables from `.env.example`:

| Variable | Purpose |
|----------|---------|
| `APP_URL` | Base URL; used by Passkeys relying party and S3 public URL |
| `DB_CONNECTION` | Database driver (`sqlite` default) |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL/MariaDB/Postgres connection |
| `SESSION_DRIVER` | Session backend (`database` default) |
| `QUEUE_CONNECTION` | Queue driver (`database` default) |
| `CACHE_STORE` | Cache driver (`database` default) |
| `BROADCAST_CONNECTION` | Broadcasting driver (`log` default) |
| `FILESYSTEM_DISK` | Default storage disk (`local` default) |
| `MAIL_MAILER` | Email transport (`log` default) |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | SMTP credentials |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Sender identity |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` | AWS auth (S3, SES, SQS, DynamoDB) |
| `AWS_DEFAULT_REGION` | AWS region (default `us-east-1`) |
| `AWS_BUCKET` | S3 bucket name |
| `AWS_USE_PATH_STYLE_ENDPOINT` | S3 path-style URLs (MinIO compat) |
| `REDIS_CLIENT` | Redis PHP client (`phpredis` default) |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` | Redis connection |
| `POSTMARK_API_KEY` | Postmark email API key |
| `RESEND_API_KEY` | Resend email API key |
| `SLACK_BOT_USER_OAUTH_TOKEN` | Slack bot token for notifications |
| `SLACK_BOT_USER_DEFAULT_CHANNEL` | Default Slack notification channel |
| `PASSKEYS_USER_HANDLE_SECRET` | WebAuthn user handle secret |
| `MEMCACHED_HOST` | Memcached server host |

## Package Integrations

**`inertiajs/inertia-laravel` ^3.0 + `@inertiajs/react` ^3.0:**
- SPA routing bridge; no external network dependency at runtime
- Config: `config/inertia.php`

**`laravel/wayfinder` ^0.1.14 + `@laravel/vite-plugin-wayfinder` ^0.1.3:**
- Generates TypeScript route/action bindings at build time
- No external network dependency at runtime
- Generated output: `resources/js/actions/`, `resources/js/routes/`

**`laravel/fortify` ^1.37.2:**
- Authentication backend; no external network dependency (local DB only unless email features require mailer)

**`laravel/passkeys` (vendored):**
- WebAuthn/FIDO2 passkey support; communicates with browser WebAuthn API
- No third-party service required; authenticator-side flow is browser-native

**`spatie/laravel-permission` ^8.0:**
- RBAC stored entirely in local database; no external dependency

**`laravel/sail` ^1.61 (dev):**
- Docker environment wrapper; pulls Docker images at setup, no runtime external dependency

**`laravel/boost` ^2.2 (dev):**
- MCP server for Claude Code integration; communicates locally only

**`laravel/pail` ^1.2.5 (dev):**
- Real-time log tail in terminal; no external dependency

**`laravel/pint` ^1.27 (dev):**
- PHP code formatter; local only

**`@radix-ui/*` (various, frontend):**
- Headless UI primitives; bundled at build time, no runtime external calls

---

*Integration audit: 2026-05-31*
