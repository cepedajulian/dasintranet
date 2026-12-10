# Local PHP server
**[Español](LOCAL.md) · English**

Requires PHP 8.4+ and Composer. Check `php -v` and `php -m`. Run `composer install`, then `php -S 127.0.0.1:8000 -t public public/router.php`. Development only. In another terminal run `php -S 127.0.0.1:8090 -t fixtures` for HTTP client demos.

For SQL, install MariaDB and PDO MySQL. With an administrative account on a test database:

```sql
CREATE DATABASE dasintranet_demo CHARACTER SET utf8mb4;
CREATE USER 'demo'@'localhost' IDENTIFIED BY 'demo-local-only';
GRANT SELECT, INSERT, UPDATE, DELETE ON dasintranet_demo.* TO 'demo'@'localhost';
```

Import as administrator: `mariadb -u root -p dasintranet_demo < database/demo.sql`. Adjust the account host for your MariaDB configuration. Export DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD before starting PHP if they differ from defaults. Set `DEMO_ENABLED=0` to disable the lab. Diagnostics attempts DB access on demand; DB demos return 503 without a connection.
