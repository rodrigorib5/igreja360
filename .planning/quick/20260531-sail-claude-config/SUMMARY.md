---
slug: sail-claude-config
date: 2026-05-31
status: complete
---

# Summary: Sail Claude Config

## What was done
Created `.claude/CLAUDE.md` with Laravel Sail usage rules.

## Files changed
- `.claude/CLAUDE.md` — new file (42 lines)

## Outcome
Every Claude Code session and every `gsd-*` command in this project now automatically loads Sail context. AI will always use `./vendor/bin/sail artisan` instead of `php artisan`, route composer/npm through Sail, and know the available services (PostgreSQL, Redis, Vite).
