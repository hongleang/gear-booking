---
paths:
  - 'docker/**'
  - 'Dockerfile'
  - 'docker-compose.yml'
  - '.dockerignore'
---

# Docker

## Docker stack conventions
The Docker stack (`Dockerfile`, `docker-compose.yml`, `docker/`) is for local MySQL development; native `composer dev` and SQLite tests stay the default and CI path. Run tests in Docker only with `docker compose run --rm test`, never inside `app`, because env vars beat phpunit.xml and `RefreshDatabase` would wipe the dev DB. Keep photo upload limits in step across the Form Request, `docker/php/php.ini` and nginx `client_max_body_size`. Use the `docker-development` skill for commands.
