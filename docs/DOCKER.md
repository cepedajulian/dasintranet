# Docker
**Español · [English](DOCKER.en.md)**

Instala Docker Desktop o Docker Engine con Compose. Ejecuta `docker compose up -d --build` en la raíz. Abre http://localhost:8080; Adminer en http://localhost:8081. Los puertos se publican en 127.0.0.1. MariaDB no publica puertos. El entrypoint de PHP instala dependencias en el volumen `vendor`; MariaDB inicializa las tablas desde `database/demo.sql`. `fixture` no publica puerto y recibe las llamadas internas de Api/ApiFree.

`docker compose ps` muestra salud. `docker compose logs -f php` muestra Composer y errores; usa `docker compose logs db` si MariaDB no inicia. `docker compose exec php php -m` verifica extensiones. `docker compose exec php composer show dasintranet/framework` muestra la versión instalada. Si 8080/8081 están ocupados cambia solo el puerto de host en compose.yaml. El bind mount permite editar código local; Composer puede crear el lock en el host, conserva el archivo. `docker compose down` conserva datos; `down -v` los borra irreversiblemente. No uses las credenciales demo en producción.
