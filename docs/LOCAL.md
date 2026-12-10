# Servidor local PHP
**Español · [English](LOCAL.en.md)**

Requiere PHP 8.4+ y Composer. Comprueba `php -v` y `php -m`. Ejecuta `composer install` y `php -S 127.0.0.1:8000 -t public public/router.php`. El servidor integrado es solo para desarrollo. Para el fixture, en otra terminal: `php -S 127.0.0.1:8090 -t fixtures`.

Para SQL, instala MariaDB local y PDO MySQL. Con una cuenta administrativa de una base de pruebas ejecuta:

```sql
CREATE DATABASE dasintranet_demo CHARACTER SET utf8mb4;
CREATE USER 'demo'@'localhost' IDENTIFIED BY 'demo-local-only';
GRANT SELECT, INSERT, UPDATE, DELETE ON dasintranet_demo.* TO 'demo'@'localhost';
```

Importa como administrador: `mariadb -u root -p dasintranet_demo < database/demo.sql`. Ajusta el host del usuario si tu MariaDB lo necesita. Antes de iniciar PHP exporta `DB_HOST=127.0.0.1`, `DB_DATABASE=dasintranet_demo`, `DB_USERNAME=demo`, `DB_PASSWORD=demo-local-only` si son distintos de los valores por defecto. Usa `DEMO_ENABLED=0` para deshabilitar laboratorio. El diagnóstico prueba la conexión bajo demanda. Sin DB, los ejemplos SQL devuelven 503.
