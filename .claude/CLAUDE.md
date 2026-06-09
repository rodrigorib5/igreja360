=== sail rules ===

# Laravel Sail

This project runs entirely inside Docker via **Laravel Sail**. All commands must go through Sail — never run `php`, `composer`, or `node`/`npm` directly on the host.

## Command Aliases

| Instead of...         | Use...                        |
|-----------------------|-------------------------------|
| `php artisan ...`     | `./vendor/bin/sail artisan ...` |
| `composer ...`        | `./vendor/bin/sail composer ...` |
| `npm ...`             | `./vendor/bin/sail npm ...`   |
| `node ...`            | `./vendor/bin/sail node ...`  |
| `php artisan tinker`  | `./vendor/bin/sail tinker`    |
| `vendor/bin/pint ...` | `./vendor/bin/sail exec laravel.test vendor/bin/pint ...` |

## Starting Sail

```bash
./vendor/bin/sail up -d        # start in background
./vendor/bin/sail down         # stop
./vendor/bin/sail shell        # open bash inside the container
```

## Services Available

- **App**: PHP 8.5 container (`laravel.test`) — port 80
- **PostgreSQL 18**: port 5432 (forwarded via `FORWARD_DB_PORT`)
- **Redis**: available as `redis` inside the Docker network
- **Vite**: port 5173 (hot reload inside container)

## Running Tests

```bash
./vendor/bin/sail artisan test --compact
./vendor/bin/sail artisan test --compact tests/Feature/ExampleTest.php
./vendor/bin/sail artisan test --compact --filter=testName
```

## Notes

- The `.env` file must have `DB_HOST=pgsql` and `REDIS_HOST=redis` (Docker service names, not `127.0.0.1`).
- `composer run dev` starts Sail + Vite together (see `composer.json` scripts).
- Never skip Sail for database queries — the DB port is only exposed inside Docker unless `FORWARD_DB_PORT` is set.
