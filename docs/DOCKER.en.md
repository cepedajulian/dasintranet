# Docker
**[Español](DOCKER.md) · English**

Install Docker Desktop or Docker Engine with Compose. Run `docker compose up -d --build` in the root. Visit http://localhost:8080; Adminer http://localhost:8081. Published ports bind to 127.0.0.1. MariaDB exposes no host port. PHP installs dependencies into the vendor volume; MariaDB seeds from `database/demo.sql`. The internal fixture is not published.

Use `docker compose ps` for health, `docker compose logs -f php` for Composer/errors, `docker compose logs db` for database failures. `docker compose exec php php -m` checks extensions; `docker compose exec php composer show dasintranet/framework` shows the installed version. Change host ports only if 8080/8081 are busy. The source bind mount enables editing; keep the generated Composer lock. `docker compose down` preserves data; `down -v` irreversibly removes it. Never reuse demo credentials in production.
