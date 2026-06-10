# Integrations
_Last updated: 2026-06-09_

## Authentication

**Laravel Fortify (`laravel/fortify ^1.37.2`):**
- Config: `config/fortify.php`
- Guard: `web`; username field: `email`
- Actions: `app/Actions/Fortify/CreateNewUser.php`, `app/Actions/Fortify/ResetUserPassword.php`
- Provider: `app/Providers/FortifyServiceProvider.php`

**Enabled Fortify Features:**
- User registration
- Password reset
- Email verification
- Two-factor authentication (TOTP, confirmation required)
- Passkeys (WebAuthn) — `@laravel/passkeys ^0.2.0` frontend package

**Passkeys (WebAuthn):**
- Backend: `laravel/passkeys` (vendored at `vendor/laravel/passkeys/`)
- Frontend: `@laravel/passkeys ^0.2.0`
- Relying party ID: derived from `APP_URL`
- Secret env var: `PASSKEYS_USER_HANDLE_SECRET` (falls back to `APP_KEY`)
- No third-party service required; authenticator flow is browser-native

**Role-based Access Control:**
- Package: `spatie/laravel-permission ^8.0`
- Config: `config/permission.php`
- All data stored in local database; no external service dependency

## External APIs

**AWS (configured, not active by default):**
- S3 — file storage disk (`config/filesystems.php`, `s3` disk)
- SES — transactional email (`config/mail.php`, `ses` mailer)
- SQS — queue backend (`config/queue.php`, `sqs` connection)
- DynamoDB — cache store (`config/cache.php`, `dynamodb` store)
- Env vars: `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT`

**Postmark (configured, not active by default):**
- Transactional email; mailer `postmark` in `config/mail.php`
- Env var: `POSTMARK_API_KEY` (consumed via `config/services.php`)

**Resend (configured, not active by default):**
- Transactional email; mailer `resend` in `config/mail.php`
- Env var: `RESEND_API_KEY` (consumed via `config/services.php`)

**Slack (configured, not active by default):**
- Notifications channel; config in `config/services.php`
- Env vars: `SLACK_BOT_USER_OAUTH_TOKEN`, `SLACK_BOT_USER_DEFAULT_CHANNEL`

## Storage

**Default disk:** `local` (env `FILESYSTEM_DISK=local`)

**Disks (`config/filesystems.php`):**
- `local` — `storage/app/private`; served via Laravel; not publicly accessible
- `public` — `storage/app/public`; URL `{APP_URL}/storage`; symlinked via `php artisan storage:link`
- `s3` — AWS S3; requires `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_DEFAULT_REGION`

## Email

**Default mailer:** `log` (env `MAIL_MAILER=log`; logs to Laravel log channel in development)

**Available mailers (`config/mail.php`):**
- `log` — writes to log (default in dev)
- `smtp` — `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`
- `ses` — AWS SES (requires AWS credentials)
- `postmark` — requires `POSTMARK_API_KEY`
- `resend` — requires `RESEND_API_KEY`
- `sendmail` — local sendmail binary
- `array` — in-memory (tests)
- `failover` — `smtp` → `log`
- `roundrobin` — alternates `ses` and `postmark`

**From address:** `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME`

## Queue / Jobs

**Default driver:** `database` (env `QUEUE_CONNECTION=database`)

**Available connections (`config/queue.php`):**
- `database` — `jobs` table, retry after 90s, uses `DB_QUEUE_CONNECTION`
- `sync` — synchronous in-process execution
- `redis` — uses `REDIS_QUEUE_CONNECTION`
- `sqs` — AWS SQS; requires `AWS_ACCESS_KEY_ID`/`AWS_SECRET_ACCESS_KEY`
- `beanstalkd` — `BEANSTALKD_QUEUE_HOST`
- `deferred` / `background` — Laravel built-in drivers
- `failover` — falls back from `database` to `deferred`

**Failed jobs:** stored in `failed_jobs` table (driver `database-uuids`)

**Job batching:** stored in `job_batches` table

**Dev runner:** `php artisan queue:listen --tries=1 --timeout=0` (started via `composer run dev`)

## Other Services

**Redis:**
- Client: `phpredis` (env `REDIS_CLIENT`)
- Inside Sail: host `redis`, port 6379 (`REDIS_HOST=redis`)
- Outside Sail: host `127.0.0.1`, port 6379
- Optional upgrade path for cache and queue drivers

**Cache (`config/cache.php`):**
- Default: `database` (`cache` table)
- Also available: `file`, `redis`, `memcached`, `dynamodb`, `storage`, `array`, `failover`

**Broadcasting:**
- Default: `log` (env `BROADCAST_CONNECTION=log`)
- No real-time bus configured by default

**Laravel Boost (MCP server, dev only):**
- Package: `laravel/boost ^2.2`
- Provides Claude Code MCP tools: `database-query`, `database-schema`, `get-absolute-url`, `browser-logs`, `search-docs`
- Local communication only; no external network dependency

**Wayfinder (`laravel/wayfinder ^0.1.14` + `@laravel/vite-plugin-wayfinder ^0.1.3`):**
- Generates TypeScript route/action bindings at build time
- Generated output: `resources/js/actions/` (controllers), `resources/js/routes/` (named routes)
- No external network dependency at runtime

## Environment Variables Reference

| Variable | Purpose |
|----------|---------|
| `APP_URL` | Base URL; used by Passkeys relying party and S3 public URL |
| `DB_CONNECTION` | Database driver (`sqlite` default; `pgsql` in Sail) |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database connection |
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
| `AWS_USE_PATH_STYLE_ENDPOINT` | S3 path-style URLs (MinIO compatibility) |
| `REDIS_CLIENT` | Redis PHP client (`phpredis` default) |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` | Redis connection |
| `POSTMARK_API_KEY` | Postmark email API key |
| `RESEND_API_KEY` | Resend email API key |
| `SLACK_BOT_USER_OAUTH_TOKEN` | Slack bot token for notifications |
| `SLACK_BOT_USER_DEFAULT_CHANNEL` | Default Slack notification channel |
| `PASSKEYS_USER_HANDLE_SECRET` | WebAuthn user handle secret |
| `MEMCACHED_HOST` | Memcached server host |

---

*Integration audit: 2026-06-09*
