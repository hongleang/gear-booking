---
name: docker-development
description: "Run, test and debug Gear Booking in its Docker stack (nginx, PHP-FPM, MySQL, a separate MySQL test database, Mailpit, a queue worker and Vite). Use when asked to start the app in Docker, run the tests against MySQL, check mail, inspect logs, or change the Dockerfile, docker-compose.yml or docker/ config."
---

# Docker development

## When to use this skill

Use this when running the app in Docker, running the test suite against MySQL, checking emails in Mailpit, or editing `Dockerfile`, `docker-compose.yml`, `docker/nginx/default.conf` or `docker/php/php.ini`.

The native setup (`composer dev`, SQLite tests) still works and is what CI uses. Docker is for a production-like MySQL stack, and it is the only way to exercise `lockForUpdate` row locks, which SQLite ignores.

## Services and ports

| Service | What it is | Host port |
| --- | --- | --- |
| `nginx` | Serves `public/`, passes PHP to `app` | 8080 |
| `app` | PHP 8.5 FPM, source bind-mounted | none |
| `queue` | `php artisan queue:work` | none |
| `mysql` | App database `gear_booking` (user `gear`, password from `DB_PASSWORD` in `.env`), persisted in the `mysql-data` volume | 33060 |
| `mysql-test` | Throwaway test database `gear_booking_test` on tmpfs | 33061 |
| `mailpit` | Catches all mail; web UI | 8025 UI, 1025 SMTP |
| `vite` | Vite dev server (profile `dev`) | 5173 |
| `test` | One-shot `php artisan test` against `mysql-test` (profile `test`) | none |

Every value in `docker-compose.yml` is written out literally, except the MySQL password, which comes from `DB_PASSWORD` in `.env`. Compose reads `.env` for that one value, and Laravel reads the same key from `.env` inside the containers, so the two always match. Ports sit away from a native setup (`php artisan serve` on 8000, MySQL on 3306), so both can run at once. To change a port or credential, edit `docker-compose.yml` directly.

## Commands

```bash
docker compose build --pull app                  # build, picking up the newest PHP 8.5 patch
docker compose up -d                             # start nginx, app, queue, mysql, mysql-test, mailpit
docker compose exec app php artisan migrate --seed --force   # first run only
docker compose --profile dev up -d vite          # hot reload (stop native `npm run dev` first)
docker compose run --rm test                     # full suite against MySQL
docker compose run --rm test php artisan test --compact --filter=CheckOutBookingTest
docker compose exec app php artisan tinker
docker compose logs -f app queue nginx
docker compose down                              # stop; add -v to also delete the MySQL volume
```

Open the app at http://localhost:8080 (seeded logins: `owner@example.com` and `staff@example.com`, password `password`) and Mailpit at http://localhost:8025.

## Rules

- **Never point the `app` service at `mysql-test`, or set `APP_ENV=testing` on it.** Process environment variables override `phpunit.xml`, so tests run in `app` would use the dev database and `RefreshDatabase` would wipe it. Run tests only through the `test` service.
- **Do not run `migrate:fresh` against the `mysql` service** without the user's approval: it holds their Docker dev data.
- Compose sets `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `MAIL_*` and `APP_URL` as environment variables, which win over `.env` inside the containers. `DB_PASSWORD` is deliberately not set, so it comes from `.env`. Do not edit the user's `.env` to make Docker work, and never print or commit its values.
- `DB_PASSWORD` must be set in `.env`, or `docker compose` refuses to start. MySQL only applies `MYSQL_PASSWORD` when the `mysql-data` volume is first created: after changing `DB_PASSWORD`, run `ALTER USER 'gear'@'%' IDENTIFIED BY '…'` as root in the `mysql` container, or recreate the volume with `docker compose down -v`, which deletes the Docker dev data and needs the user's approval.
- `phpunit.xml` stays on SQLite in memory. Do not change it to MySQL; CI and native runs depend on it.
- Keep upload limits in step across three places: the Form Request rules (5 MB per photo, 6 per item), `docker/php/php.ini` (`upload_max_filesize`, `post_max_size`, `max_file_uploads`) and nginx `client_max_body_size`. If PHP's limit is lower than the rule, Laravel reports "The … failed to upload." instead of the size message.
- The PHP image uses a floating `8.5` tag. Rebuild with `--pull` to take security patches; do not pin an older minor.

## Gotchas

- **No healthchecks, so nothing waits for MySQL.** Right after `mysql` or `mysql-test` starts or is recreated it is still initialising for a few seconds, and migrations or tests fail with connection errors. Wait until `docker compose logs mysql-test` shows "ready for connections", then run again. `mysql-test` starts empty every time, because it is on tmpfs.
- **File ownership:** the image's user is built with uid 501 and gid 20 (the owner's Mac, from `id -u` and `id -g`). On a machine with different ids, change `UID` and `GID` under `x-app.build.args` in `docker-compose.yml` and rebuild, or the containers cannot write to `storage/`.

- **502 Bad Gateway:** `app` is not running or still starting. Check `docker compose ps` and `docker compose logs app`. nginx re-resolves `app` through Docker DNS, so recreating `app` does not need an nginx restart.
- **Vite assets missing:** either run the `vite` service, or `npm run build` on the host (the bind mount shares `public/build`). `node_modules` lives in a named volume, separate from the host's.
- **`php artisan test` output in containers is the normal PHPUnit format**, not the JSON summary seen on the host.
- Tinker, Composer and npm need a writable home; the image sets `HOME=/home/www-data`.
