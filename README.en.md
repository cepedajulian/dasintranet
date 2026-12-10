# Dasintranet — example project

**[Español](README.md) · English**

Runnable examples and an application skeleton for [Dasintranet Framework 2](https://github.com/cepedajulian/framework). PHP 8.4+, MIT. Composer installs `dasintranet/framework:^2.0` from Packagist; no bundled framework. The native PHP interface defaults to Spanish and offers English through the ES/EN links. No frontend packages.

> Local demonstration only. All credentials and records are fictional. Do not expose the demo endpoints or Adminer to the Internet.

## Docker quick start

With Docker and Compose installed, run from the project root:

```sh
docker compose up -d --build
```

Visit <http://localhost:8080>. Adminer: <http://localhost:8081>, server `db`, user `demo`, password `demo-local-only`, database `dasintranet_demo`. Published ports bind to loopback only. Compose builds PHP-FPM, installs dependencies with Composer, starts Nginx and MariaDB, seeds the database and waits for health checks. A separate fixture service handles HTTP client demos. Source is bind-mounted; vendor and database files use named volumes. First startup requires network access to package and image registries.

```sh
docker compose ps
docker compose logs -f php nginx db
docker compose down
```

`down` preserves data. `docker compose down -v` **deletes demo data and vendor**. Initial SQL runs only on an empty DB volume. See [Docker](docs/DOCKER.en.md).

## Local PHP without Docker

Install PHP 8.4+, Composer and PDO MySQL/cURL for the relevant demos:

```sh
composer install
php -S 127.0.0.1:8000 -t public public/router.php
```

Open <http://127.0.0.1:8000>. Public pages, the demo login and views do not require MariaDB. To use the SQL examples, create a database and user and import `database/demo.sql`; see [Local setup](docs/LOCAL.en.md). In a second terminal run `php -S 127.0.0.1:8090 -t fixtures` for HTTP client examples. A separate server avoids blocking a single-threaded PHP development server with self-requests.

## Demo credentials and access

| User | Password | Access |
|---|---|---|
| `demo` | `demo-local-only` | Admin CRUD and token management |
| `viewer` | `demo-local-only` | Profile and authenticated lab; no CRUD or token issuance |

Web authentication uses native PHP sessions, session ID regeneration and CSRF. These accounts are hard-coded sample identities in `app/routes/web.php`, not the CRUD records. Replace them with your own identity store, `password_hash`/`password_verify`, authorization and rate limits for production. The API login accepts only `demo`. Opaque tokens expire after one hour, are stored as SHA-256 hashes and can be revoked. Use HTTPS for real credentials.

`DEMO_ENABLED=1` explicitly enables the lab. Docker sets it and binds published ports to localhost. The PHP development server enables the lab for loopback clients unless `DEMO_ENABLED=0`; other environments default to disabled. This flag is not a production security boundary.

## Example map

| Route | Access | Feature |
|---|---|---|
| `/`, `/helloRender`, `/helloExtend` | Public | No DB/session on home; original example routes |
| `/demo/routing`, `/demo/item/42`, `/demo/item/new`, `/demo/controller` | Public | Groups, constraints, route names, static/instance controllers |
| `/demo/views`, `/demo/print` | Public | Layouts, partials, escape and module views |
| `/demo/request`, `/demo/response`, `/demo/loader` | Public | HTTP input/output, flexible directories |
| `/demo/errors` | Public | 400/401/403/404/405 and lab-only intentional 500 |
| `/login`, `/demo/csrf`, `/playground`, `/demo/diagnostics` | Lab | Sessions, forms, API explorer, diagnostics |
| `/admin`, `/profile`, `/demo/db`, `/demo/transactions`, `/demo/files`, `/demo/clients` | Authenticated | SQL, transactions, uploads and HTTP clients |
| `/users`, `/tokens` | Admin | Persistent CRUD, issue and revoke tokens |
| `/api/status`, `/api/v1/status` | Public | JSON without DB |
| `/api/echo`, `/api/v1/login` | Lab | JSON/form input, token issuance |
| `/api/users`, `/api/users/{id}` | Admin session + CSRF or bearer | CRUD API |
| `/api/v1/profile`, `/api/v1/logout` | Bearer | Identity and revocation |

See `app/routes/web.php` and `app/routes/api.php` for implementations. The playground performs actual requests. DB demos return 503 when DB is unavailable. Upload accepts plain text up to 1 MiB and calculates a hash without storing it; downloads use a fixed sample file.

## REST API

GET `/api/users` returns `items`, `total`, `page`, with search `q` and pagination `page`; GET `/api/users/{id}` returns a record or 404. POST creates a record (201 and Location), PUT replaces fields, PATCH changes selected fields, DELETE returns 204. Invalid data returns 422, duplicate email 409. Writes authenticated by session require `X-CSRF-Token`; bearer requests do not need a session. Queries are parameterized and the UI uses text nodes for response values.

```sh
curl -i http://localhost:8080/api/status
curl -i -X POST http://localhost:8080/api/v1/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"demo","password":"demo-local-only"}'
```

Copy the returned access token to your shell variable `TOKEN` (do not publish it):

```sh
curl -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/v1/profile
curl -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/users
curl -X POST -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/v1/logout
unset TOKEN
```

The framework's `Api` client requires HTTPS for credentials. The local client demo sends no credentials; session forwarding in `ApiFree` is explicitly disabled to isolate the fixture. The [framework manual](https://github.com/cepedajulian/framework) covers Basic/Bearer authentication, authorized session forwarding and advanced configuration.

## Structure

```text
app/controllers/    Example controller
app/services/       Demo and Users application services
app/routes/         Web and API routes
app/views/          Layouts, partials, pages and errors
app/modules/        Module views (sample alias)
public/             Web root: index.php, router.php, CSS, JS
fixtures/           HTTP fixture and sample file
database/           Initial SQL
docker/             Nginx, PHP, entrypoint
set.php             Lazy DB configuration
compose.yaml        Development services
tests/              HTTP tests
docs/               Bilingual deployment guides
```

This layout is an application convention, not a framework requirement. Validation and application services are sample code, not built-in framework APIs.

## Start your own project

Use this repository as a template, or run `composer require dasintranet/framework:^2.0` in a new directory. Create `public/index.php`:

```php
<?php
require dirname(__DIR__) . '/vendor/autoload.php';
use Dasintranet\Framework\App;
use Dasintranet\Framework\Response;
App::get('/', fn() => Response::html('<h1>Hello</h1>'));
App::get('/api/status', fn() => ['ok' => true]);
App::run();
```

Run `php -S 127.0.0.1:8000 -t public public/index.php`. For larger apps, use this project's router, configure PSR-4 namespaces and split routes. No `.env`, MVC or database is required. `Loader::run($root . '/app')` loads the example routes, or accepts an array with `views`, `routes`, `functions`.

### Views

```php
use Dasintranet\Framework\View;
View::setPath(__DIR__ . '/views');
View::setLayout('app');
View::share(['appName' => 'My application']);
// views/layouts/app.php contains <?= $content ?>
return View::extend('home', ['title' => 'Home']);
```

Escape text with `<?= View::escape($title) ?>`. Use `View::partial('partials.menu')` for reusable components and `View::addPath('module', $path)` with `View::render('module::index')`. Use `View::json()` for JSON expressions in JavaScript, not arbitrary HTML attributes.

### Database and transactions

```php
use Dasintranet\Framework\Db;
Db::configure(['host'=>'localhost','database'=>'demo','username'=>'demo','password'=>getenv('DB_PASSWORD') ?: '']);
$rows = Db::select('SELECT id, name FROM users WHERE active = ?', [1]);
$id = Db::transaction(function () {
    Db::insert('INSERT INTO users (name,email) VALUES (?,?)', ['Ana','ana@example.net']);
    return Db::lastInsertId();
});
```

`configure()` does not open a connection. `select`, `first`, `value`, `insert`, `update`, `delete`, `find`, `query`, `prepare` and `cursor` reuse the connection. Close caller-owned cursors with `try/finally`. The transaction demo compares commit and rollback. There is no built-in ORM or migration tool.

### Routing, middleware and HTTP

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

Generate URLs with `App::url('account.show', ['id'=>42])`. `Request` reads input, JSON, headers, uploads and bearer tokens. `Response` supports HTML, text, JSON, redirects, file downloads and 204. There is no mandatory JSON schema or auth system. Authorize the requested object as well as authenticating the user. CORS is not authentication; use a specific allowed origin (`CORS_ALLOWED_ORIGIN` in this demo).

### Configuration and deployment

`set.php` reads `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. `DEMO_FIXTURE_URL` is an administrator-controlled endpoint, never browser input. `.env` is optional. Keep secrets outside Git and `public/`. Nginx must expose only `public/`; configure HTTPS and disable demos for production. See [Nginx](docs/NGINX.en.md).

## Tests

```sh
php tests/smoke.php http://127.0.0.1:8080
# or inside Docker
 docker compose exec php php tests/smoke.php http://nginx
```

38 HTTP checks cover routing, language, errors, sessions, roles, CSRF and pages. `tests/integration.php` requires real DB and cURL and exercises CRUD and token revocation. See `TESTING.md` for release verification. Composer generates `composer.lock` on first install; commit it for reproducible installs.

[Changelog](CHANGELOG.en.md) · [Upgrade guide](UPGRADE.en.md) · [Framework manual](https://github.com/cepedajulian/framework). MIT. Project author: Julián Cepeda.

To test MariaDB and the HTTP clients with Docker: `docker compose exec php php tests/integration.php http://nginx`.
