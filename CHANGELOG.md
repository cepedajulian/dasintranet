# Historial de cambios

**Español · [English](CHANGELOG.en.md)**

## Actualización para Framework 2.0.0

Comparación con el ZIP anterior `dasintranet-main`:

- Se elimina la dependencia de tipo `path` y la copia local `framework/`. Composer obtiene `dasintranet/framework:^2.0` de Packagist.
- Se preservan `/`, `/helloRender` y `/helloExtend` como casos de uso.
- `Db` y `View` pasan a API estática, sin `new`. `set.php` configura la conexión diferida.
- Se amplían rutas, layouts, vistas parciales, alias de vistas modulares, errores, Request/Response y Loader.
- Se incorpora navegación bilingüe, ejemplos ejecutables, CRUD paginado, validación, sesiones, dos roles, middleware, CSRF, tokens opacos persistentes y API pública/protegida.
- Se incluyen laboratorio HTTP local, validación de archivos y diagnóstico.
- Se incorpora Docker Compose con Nginx, PHP-FPM, MariaDB, Adminer y fixture, más servidor PHP alternativo.
- Documentación bilingüe, pruebas HTTP y workflow CI. El proyecto de ejemplo no modifica el framework publicado.

## Anterior

Ejemplo mínimo con tres rutas, layouts de cabecera/pie y framework incorporado localmente; compatible con la API 1.x.
