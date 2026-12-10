# Dasintranet — proyecto de ejemplo

**Español · [English](README.en.md)**

Aplicación de demostración y esqueleto de proyectos para [Dasintranet Framework 2](https://github.com/cepedajulian/framework). PHP 8.4+, licencia MIT. El framework se instala desde Packagist (`dasintranet/framework:^2.0`); no se incluye una copia local. Interfaz PHP nativa bilingüe (ES/EN), CSS y JavaScript sin dependencias externas.

> Laboratorio local, no una aplicación de producción. Los usuarios, contraseñas y datos son ficticios. No publiques los endpoints de demostración ni Adminer en Internet.

## Inicio rápido con Docker

Desde la raíz, con Docker y el plugin Compose instalados:

```sh
docker compose up -d --build
```

Abre <http://localhost:8080>. Adminer: <http://localhost:8081> (servidor `db`, usuario `demo`, contraseña `demo-local-only`, base `dasintranet_demo`). Nginx y Adminer escuchan solo en loopback. Compose descarga las imágenes, instala Composer y la dependencia, inicializa MariaDB y espera sus healthchecks. El servicio auxiliar `fixture` permite probar clientes HTTP sin Internet. El código local se monta en PHP; `vendor` y MariaDB tienen volúmenes separados. La primera ejecución necesita conexión a los registros de imágenes y Packagist/GitHub.

```sh
docker compose ps
docker compose logs -f php nginx db
docker compose down
```

`down` conserva los datos. `docker compose down -v` elimina **todos los datos de demostración y vendor**; la próxima ejecución recrea la base. El SQL inicial solo se ejecuta en un volumen vacío. Véase [Docker](docs/DOCKER.md).

## Inicio local sin Docker

Instala PHP 8.4+, Composer y, para las demos de DB/HTTP, las extensiones PDO MySQL y cURL. Ejecuta:

```sh
composer install
php -S 127.0.0.1:8000 -t public public/router.php
```

Abre <http://127.0.0.1:8000>. Las rutas públicas, login de demostración y ejemplos de vistas funcionan sin MariaDB. Para las demos SQL, crea la base y el usuario e importa `database/demo.sql`; consulta [Servidor local](docs/LOCAL.md). Para probar clientes HTTP, abre otra terminal y ejecuta `php -S 127.0.0.1:8090 -t fixtures`. El segundo proceso evita bloquear el servidor PHP mientras espera su propia respuesta.

## Credenciales y permisos

| Usuario | Contraseña | Permisos |
|---|---|---|
| `demo` | `demo-local-only` | Administrador: CRUD y tokens |
| `viewer` | `demo-local-only` | Perfil y laboratorio autenticado, sin CRUD ni emisión de tokens |

El login web usa sesiones PHP, regeneración del ID y CSRF. Los dos usuarios son cuentas de ejemplo codificadas en `app/routes/web.php`; no son las filas de la tabla CRUD. Para producción, reemplaza este mecanismo por un repositorio de identidades, `password_hash`/`password_verify`, autorización por usuario y límites de intentos. El login API de ejemplo solo admite `demo`. Los tokens son opacos, duran una hora, se almacenan mediante SHA-256 y pueden revocarse. Usa HTTPS en producción y nunca almacenes tokens en registros.

`DEMO_ENABLED=1` habilita expresamente el laboratorio; Docker lo fija en 1 y limita los puertos a localhost. En el servidor integrado se habilita automáticamente para clientes loopback, salvo `DEMO_ENABLED=0`. En otros entornos se deshabilita por defecto. Esto no sustituye un control de acceso de producción.

## Mapa de ejemplos

| Ruta | Acceso | Funcionalidad |
|---|---|---|
| `/`, `/helloRender`, `/helloExtend` | Público | Inicio sin sesión/DB, compatibilidad de rutas antiguas |
| `/demo/routing`, `/demo/item/42`, `/demo/item/new`, `/demo/controller` | Público | Router, grupos, nombres, restricciones, controladores estáticos y de instancia |
| `/demo/views`, `/demo/print` | Público | Layouts, parciales, escape, vistas modulares |
| `/demo/request`, `/demo/response`, `/demo/loader` | Público | Entrada HTTP, formatos de salida, estructura flexible |
| `/demo/errors` | Público | 400/401/403/404/405; 500 intencional solo en laboratorio |
| `/login`, `/demo/csrf`, `/playground`, `/demo/diagnostics` | Laboratorio | Sesión, formularios, explorador API, diagnóstico |
| `/admin`, `/profile`, `/demo/db`, `/demo/transactions`, `/demo/files`, `/demo/clients` | Autenticado | Datos, transacciones, archivos y clientes HTTP |
| `/users`, `/tokens` | Administrador | CRUD real, emisión y revocación |
| `/api/status`, `/api/v1/status` | Público | JSON sin DB |
| `/api/echo`, `/api/v1/login` | Laboratorio | JSON/formulario y emisión de token |
| `/api/users`, `/api/users/{id}` | Administrador por sesión+CSRF o token | API CRUD |
| `/api/v1/profile`, `/api/v1/logout` | Bearer | Identidad y revocación |

El archivo `app/routes/web.php` contiene los ejemplos de middleware y rutas; `app/routes/api.php` contiene los endpoints. La interfaz incluye ejemplos de código y resultados; el playground ejecuta las peticiones de verdad. Las demos con DB muestran 503 si falta la conexión. El ejemplo de archivos valida un texto de hasta 1 MiB y calcula su hash sin persistirlo; la descarga usa un archivo de muestra fijo.

## API REST

| Método | Ruta | Resultado normal |
|---|---|---|
| GET | `/api/users` | 200 con `items`, `total`, `page`; admite `q` y `page` |
| GET | `/api/users/{id}` | 200, o 404 |
| POST | `/api/users` | 201, Location e ID |
| PUT | `/api/users/{id}` | 200, actualización completa |
| PATCH | `/api/users/{id}` | 200, actualización parcial |
| DELETE | `/api/users/{id}` | 204, sin cuerpo |

La aplicación valida nombre, correo y estado, usa consultas preparadas y responde 422 ante datos inválidos y 409 ante correo duplicado. Las escrituras con sesión necesitan `X-CSRF-Token`; el token Bearer no requiere sesión. El frontend usa `fetch` y no inserta respuestas no confiables como HTML.

Prueba local (tras iniciar Docker, solo datos ficticios):

```sh
curl -i http://localhost:8080/api/status
curl -i -X POST http://localhost:8080/api/v1/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"demo","password":"demo-local-only"}'
```

Copia el `access_token` devuelto a una variable de tu terminal `TOKEN` (no lo publiques). Después:

```sh
curl -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/v1/profile
curl -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/users
curl -X POST -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/v1/logout
unset TOKEN
```

En producción las credenciales se transmiten únicamente mediante HTTPS. El cliente `Api` del framework exige HTTPS al enviar credenciales; la demo local de clientes no envía tokens. `ApiFree` puede compartir una sesión solo con destinos autorizados; esta demo lo desactiva expresamente para aislar el fixture. Consulta [el manual del framework](https://github.com/cepedajulian/framework) para los ejemplos de Basic, Bearer, sesiones compartidas y configuración avanzada.

## Estructura

```text
app/controllers/    Controlador de ejemplo
app/services/       Servicios de aplicación: Demo y Users
app/routes/         Rutas web y API
app/views/          Layouts, parciales, pantallas y errores
app/modules/        Vistas modulares (alias sample)
public/             Raíz web; index.php, router.php, CSS y JS
fixtures/           Servicio HTTP auxiliar y archivo de muestra
database/           SQL inicial
docker/             Nginx, PHP, entrypoint
set.php             Configuración DB diferida
compose.yaml        Servicios de desarrollo
tests/              Pruebas HTTP
docs/               Guías bilingües
```

La estructura es una convención de la aplicación, no una obligación del framework. Los servicios y la validación son código de ejemplo, no API nativa de Dasintranet.

## Crear un proyecto propio

Puedes usar este repositorio como plantilla o empezar en un directorio vacío:

```sh
composer require dasintranet/framework:^2.0
```

Crea `public/index.php`:

```php
<?php
require dirname(__DIR__) . '/vendor/autoload.php';
use Dasintranet\Framework\App;
use Dasintranet\Framework\Response;
App::get('/', fn() => Response::html('<h1>Hola</h1>'));
App::get('/api/status', fn() => ['ok' => true]);
App::run();
```

Inicia `php -S 127.0.0.1:8000 -t public public/index.php`. Para una aplicación mayor, usa el `router.php` de este ejemplo, registra tus namespaces PSR-4 en `composer.json` y separa las rutas. No necesitas `.env`, MVC ni una base de datos. `Loader::run($root . '/app')` carga las rutas del ejemplo; también acepta un array con `views`, `routes` y `functions`.

### Vistas

```php
use Dasintranet\Framework\View;
View::setPath(__DIR__ . '/views');
View::setLayout('app');
View::share(['appName' => 'Mi aplicación']);
// views/layouts/app.php contiene <?= $content ?>
return View::extend('home', ['title' => 'Inicio']);
```

En la vista usa `<?= View::escape($title) ?>`; para componentes `View::partial('partials.menu')`. `View::addPath('module', $path)` permite `View::render('module::index')`. Usa `View::json()` para valores JSON dentro de JavaScript, no para construir atributos HTML arbitrarios.

### DB y transacciones

```php
use Dasintranet\Framework\Db;
Db::configure(['host'=>'localhost','database'=>'demo','username'=>'demo','password'=>getenv('DB_PASSWORD') ?: '']);
$rows = Db::select('SELECT id, name FROM users WHERE active = ?', [1]);
$id = Db::transaction(function () {
    Db::insert('INSERT INTO users (name,email) VALUES (?,?)', ['Ana','ana@example.net']);
    return Db::lastInsertId();
});
```

`configure()` no abre conexión; `select()`, `first()`, `value()`, `insert()`, `update()`, `delete()`, `find()`, `query()`, `prepare()` y `cursor()` la reutilizan. Cierra los cursores que controles directamente; usa `try/finally`. El demo de transacciones muestra commit y rollback con filas reales. No hay ORM ni migrador incluido.

### Router, middleware y respuestas

```php
use Dasintranet\Framework\{App, Request, Response};
App::middleware('auth', function () {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    return isset($_SESSION['user']) ? true : Response::redirect('/login');
});
App::group('/account', function () {
    App::get('/{id}', fn(string $id) => Response::json(['id'=>$id]))
       ->where('id', '[0-9]+')->name('account.show');
})->middleware('auth');
```

Genera URLs con `App::url('account.show', ['id'=>42])`. Usa `Request::input()`, `Request::json()`, `Request::header()`, `Request::file()`, `Request::bearerToken()`. `Response` permite HTML, texto, JSON, redirecciones, descargas y 204. No se imponen formatos JSON ni autenticación. Autoriza el acceso al objeto solicitado además de autenticar al usuario. Configura CORS solo para orígenes concretos mediante `CORS_ALLOWED_ORIGIN` en este ejemplo; CORS no es autenticación.

### Configuración

`set.php` lee variables `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. `DEMO_FIXTURE_URL` configura el servidor auxiliar (solo administrador del entorno; no procede del navegador). No es obligatorio usar `.env`. En producción guarda secretos fuera de Git y de `public/`. En Nginx apunta el document root exclusivamente a `public/`, usa HTTPS y desactiva las demos; véase [Nginx](docs/NGINX.md).

## Pruebas y estado

```sh
# Con Docker iniciado
php tests/smoke.php http://127.0.0.1:8080
# O desde el contenedor (Nginx por red interna)
docker compose exec php php tests/smoke.php http://nginx
```

Incluye 38 comprobaciones HTTP de rutas, idiomas, errores, login, roles, CSRF y pantallas. Las pruebas de integración `tests/integration.php` requieren DB y cURL reales, realizan CRUD y revocan un token propio. Consulta `TESTING.md` para los resultados verificados en la entrega. Composer genera `composer.lock` en la primera instalación; consérvalo en Git para reproducibilidad.

## Actualización y licencia

[Historial](CHANGELOG.md) · [Guía de actualización](UPGRADE.md) · [Manual del framework](https://github.com/cepedajulian/framework). MIT. Autor del proyecto: Julián Cepeda.

Para probar MariaDB y los clientes HTTP con Docker: `docker compose exec php php tests/integration.php http://nginx`.
