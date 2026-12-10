# Actualización del proyecto anterior

**Español · [English](UPGRADE.en.md)**

Trabaja sobre una copia o rama limpia y guarda tus modificaciones antes de actualizar. Este ZIP es una distribución completa con archivos en la raíz, no un parche que borra automáticamente los archivos obsoletos. No sobrescribas sin revisar una aplicación personalizada.

1. Conserva `.git` y realiza copia de seguridad. Descomprime en una carpeta temporal; compara con tu repositorio `dasintranet`, no con `framework`.
2. Copia los archivos nuevos y modificados a la raíz del proyecto. Elimina expresamente las rutas obsoletas de la versión original (solo después de verificar que no contienen código propio): `framework/`, `app/controllers/functions.php`, `app/views/index.php`, `app/views/error404.php`, `app/views/layouts/appHead.php`, `app/views/layouts/appFooter.php`. Elimina un `vendor/` anterior si es una instalación generada y no tiene código propio.
3. Ejecuta `composer update dasintranet/framework --with-all-dependencies` si conservas un lock anterior; para una instalación limpia, `composer install`. El nuevo `composer.json` ya no contiene repositorios `path`. Conserva el `composer.lock` generado en Git; no subas `vendor/`.
4. Prueba `docker compose up -d --build` o el servidor PHP local. Comprueba `/`, `/helloRender`, `/helloExtend`, login, CRUD y API. Ejecuta las pruebas del README.
5. Revisa `git status` y `git diff`, registra los cambios y publícalos en el repo `dasintranet`. No es necesario alterar la release del framework.

## Cambios de API

Antes: `$db = new Db(); $db->query($sql);` y `(new View())->render(...)`. Ahora: `Db::select($sql)`, `Db::query($sql)`, `View::render(...)`, `View::extend(...)`. Usa `Db::connection()` en lugar de `db()`, `Db::lastInsertId()` devuelve `string|false`, y el callback de `Db::transaction()` usa la clase estática. `Api` y `ApiFree` conservan instancias; `Api` exige HTTPS al enviar tokens y `ApiFree` no reenvía respuestas por defecto. El manual del paquete explica las incompatibilidades completas.

Los datos demo se inicializan en un volumen nuevo. No ejecutes `down -v` sobre una base que contenga datos reales. Las cuentas `demo` y `viewer` son ejemplos locales, no credenciales de producción.
