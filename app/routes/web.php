<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use App\Services\{Demo, Users};
use Dasintranet\Framework\{Api, ApiFree, App, Csrf, Db, Request, Response, Token, View};

App::get('/', [HomeController::class, 'index'])->name('home');
App::get('/helloRender', [HomeController::class, 'helloRender']);
App::get('/helloExtend', [HomeController::class, 'helloExtend']);
App::get('/demo/controller', [HomeController::class, 'instance']);
App::middleware('demo', [Demo::class, 'guard']);
App::middleware('auth', [Demo::class, 'auth']);
App::middleware('admin', [Demo::class, 'admin']);
App::middleware('csrf', [Demo::class, 'csrf']);

App::group('/demo', static function () {
    App::get('/routing', static fn () => Demo::example(Demo::t('Enrutamiento', 'Routing'), Demo::t('Rutas nombradas, grupos, restricciones y controladores.', 'Named routes, groups, constraints and controllers.'), "App::get('/demo/item/{id}', \$handler)->where('id', '[0-9]+')->name('item');\nApp::url('item', ['id' => 42]);", ['url' => App::url('item', ['id' => 42]), 'try' => ['/demo/item/42', '/demo/item/new', '/demo/controller'] ]));
    App::get('/item/{id}', static fn (string $id) => ['id' => (int) $id])->where('id', '[0-9]+')->name('item');
    App::get('/item/new', static fn () => ['route' => 'static']);
    App::get('/views', static fn () => Demo::page(Demo::t('Vistas y layouts', 'Views and layouts'), 'views-demo', ['sample' => View::render('sample::message'), 'escaped' => '<script>alert(1)</script>']));
    App::get('/print', static fn () => Response::html(View::extend('hello2', ['title' => 'Print', 'message' => 'View::extend(..., "print")'], 'print')));
    App::get('/request', static fn () => Demo::example('Request', Demo::t('Prueba ?name=Ana. No mostramos cabeceras sensibles.', 'Try ?name=Ana. Sensitive headers are not displayed.'), "Request::method();\nRequest::get('name');\nRequest::header('Accept');", ['method' => Request::method(), 'path' => Request::path(), 'name' => Request::get('name', 'Ana'), 'accept' => Request::header('Accept')]));
    App::get('/response', static fn () => Demo::example('Response', Demo::t('Visita las rutas indicadas para ver distintos formatos.', 'Visit the listed routes for different formats.'), "return Response::json(['ok' => true], 200);\nreturn Response::text('Hello');\nreturn Response::noContent();", ['json' => '/api/status', 'text' => '/demo/text', '204' => '/demo/empty', 'redirect' => '/demo/redirect', 'download' => '/demo/download']));
    App::get('/text', static fn () => Response::text('Dasintranet · Response::text()'));
    App::get('/empty', static fn () => Response::noContent());
    App::get('/redirect', static fn () => Response::redirect('/demo/response'));
    App::get('/download', static fn () => Response::download(dirname(__DIR__, 2) . '/fixtures/sample.txt', 'dasintranet.txt', 'text/plain'));
    App::get('/file', static fn () => Response::file(dirname(__DIR__, 2) . '/fixtures/sample.txt', 'text/plain'));
    App::get('/loader', static fn () => Demo::example('Loader', Demo::t('La estructura es una convención; puedes configurar rutas, funciones y vistas.', 'The structure is a convention; routes, functions and views are configurable.'), "Loader::run([\n    'views' => __DIR__ . '/views',\n    'routes' => [__DIR__ . '/web.php'],\n    'functions' => []\n]);", ['current' => 'Loader::run($root . "/app")', 'module' => 'sample::message']));
    App::get('/errors', static fn () => Demo::page(Demo::t('Errores HTTP', 'HTTP errors'), 'errors-demo'));
    App::get('/error/400', static fn () => Response::json(['message' => 'Bad request'], 400));
    App::get('/error/401', static fn () => Response::json(['message' => 'Unauthorized'], 401));
    App::get('/error/403', static fn () => Response::text('Forbidden', 403));
    App::get('/error/500', static function () { throw new RuntimeException('Intentional demo exception'); })->middleware('demo');
    App::get('/diagnostics', static function () {
        $result = ['PHP' => PHP_VERSION, 'Framework' => Demo::version(), 'SAPI' => PHP_SAPI, 'PDO' => extension_loaded('pdo'), 'pdo_mysql' => extension_loaded('pdo_mysql'), 'curl' => extension_loaded('curl'), 'OPcache' => extension_loaded('Zend OPcache'), 'session' => extension_loaded('session')];
        try { $result['MariaDB'] = Db::value('SELECT VERSION()'); } catch (Throwable) { $result['MariaDB'] = Demo::t('No disponible', 'Unavailable'); }
        return Demo::example(Demo::t('Diagnóstico', 'Diagnostics'), Demo::t('No incluye credenciales. Esta página sí intenta conectar con la base de datos.', 'No credentials. This page does attempt a database connection.'), "PHP_VERSION;\nextension_loaded('pdo_mysql');\nDb::value('SELECT VERSION()');", $result);
    })->middleware('demo');
    App::get('/db', static function () {
        try {
            $stmt = Db::prepare('SELECT ? AS example');
            $stmt->execute(['PDO']); $prepared = $stmt->fetchColumn(); $stmt->closeCursor();
            $cursor = Db::cursor('SELECT id, name FROM users ORDER BY id LIMIT 3');
            $rows = []; try { while ($row = $cursor->fetch()) { $rows[] = $row; } } finally { $cursor->closeCursor(); }
            return Demo::example(Demo::t('Base de datos', 'Database'), Demo::t('Consultas reales, preparadas y cursor PDO.', 'Real queries, prepared statements and PDO cursor.'), "Db::select('SELECT id, name FROM users LIMIT 3');\nDb::first('SELECT id, name FROM users WHERE id = ?', [1]);\nDb::value('SELECT COUNT(*) FROM users');\nDb::find('users', 1);\nDb::query('SELECT 1 AS example');\nDb::prepare('SELECT ?');\nDb::cursor('SELECT id FROM users');", ['select' => Db::select('SELECT id,name FROM users LIMIT 3'), 'first' => Db::first('SELECT id,name FROM users ORDER BY id LIMIT 1'), 'value' => Db::value('SELECT COUNT(*) FROM users'), 'find' => Db::find('users', 1), 'query' => Db::query('SELECT 1 AS example'), 'prepare' => $prepared, 'cursor' => $rows]);
        } catch (Throwable $e) { return Demo::dbError($e); }
    })->middleware('demo', 'auth');
    App::get('/transactions', static function () { Demo::session(); return Demo::page(Demo::t('Transacciones', 'Transactions'), 'transaction', ['csrf' => Csrf::token(), 'result' => null]); })->middleware('demo', 'auth');
    App::post('/transactions', static function () {
        $commit = Request::post('action') === 'commit';
        try {
            $before = (int) Db::value('SELECT COUNT(*) FROM transaction_demo');
            if ($commit) { Db::transaction(static fn () => Db::insert('INSERT INTO transaction_demo (note) VALUES (?)', ['demo'])); }
            else { Db::beginTransaction(); try { Db::insert('INSERT INTO transaction_demo (note) VALUES (?)', ['demo']); } finally { if (Db::inTransaction()) { Db::rollBack(); } } }
            return Demo::page(Demo::t('Transacciones', 'Transactions'), 'transaction', ['csrf' => Csrf::token(), 'result' => ['before' => $before, 'after' => (int) Db::value('SELECT COUNT(*) FROM transaction_demo'), 'commit' => $commit]]);
        } catch (Throwable $e) { return Demo::dbError($e); }
    })->middleware('demo', 'auth', 'csrf');
    App::get('/csrf', static function () { Demo::session(); return Demo::page('CSRF', 'form-demo', ['csrf' => Csrf::token(), 'result' => null]); })->middleware('demo');
    App::post('/csrf', static fn () => Demo::page('CSRF', 'form-demo', ['csrf' => Csrf::token(), 'result' => Request::post('message', '')]))->middleware('demo', 'csrf');
    App::get('/files', static function () { Demo::session(); return Demo::page(Demo::t('Archivos', 'Files'), 'files', ['csrf' => Csrf::token(), 'result' => null]); })->middleware('demo', 'auth');
    App::post('/files', static function () {
        $file = Request::file('sample');
        if (!is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] > 1048576) { return Response::text('Invalid file (max 1 MiB)', 422); }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($mime !== 'text/plain') { return Response::text('Only plain text is accepted', 422); }
        return Demo::page(Demo::t('Archivos', 'Files'), 'files', ['csrf' => Csrf::token(), 'result' => ['size' => $file['size'], 'mime' => $mime, 'sha256' => hash_file('sha256', $file['tmp_name'])]]);
    })->middleware('demo', 'auth', 'csrf');
    App::get('/clients', static function () { Demo::session(); return Demo::page(Demo::t('Clientes HTTP', 'HTTP clients'), 'clients', ['csrf' => Csrf::token(), 'result' => null]); })->middleware('demo', 'auth');
    App::post('/clients', static function () {
        $mode = Request::post('client');
        $client = $mode === 'api' ? new Api() : new ApiFree();
        if ($client instanceof ApiFree) { $client->shareSession = false; $client->bodyEncoding = 'json'; }
        $client->connectTimeout = 2; $client->timeout = 5; $client->maxResponseBytes = 65536;
        $url = getenv('DEMO_FIXTURE_URL') ?: 'http://127.0.0.1:8090/';
        try { $client->exec($url, 'POST', ['hello' => 'Dasintranet']); $result = ['status' => $client->status, 'response' => $client->response, 'duration' => $client->duration]; }
        catch (Throwable) { $result = ['error' => Demo::t('Comprueba cURL y el servidor fixture (puerto 8090).', 'Check cURL and the fixture server (port 8090).')]; }
        return Demo::page(Demo::t('Clientes HTTP', 'HTTP clients'), 'clients', ['csrf' => Csrf::token(), 'result' => $result]);
    })->middleware('demo', 'auth', 'csrf');
});

App::get('/login', static function () { Demo::session(); return Demo::page('Login', 'login', ['csrf' => Csrf::token(), 'error' => false]); })->middleware('demo');
App::post('/login', static function () {
    if (in_array(Request::post('username'), ['demo', 'viewer'], true) && Request::post('password') === 'demo-local-only') {
        session_regenerate_id(true); $_SESSION['demo_user'] = Request::post('username'); Csrf::rotate(); return Response::redirect('/admin', 303);
    }
    return Demo::page('Login', 'login', ['csrf' => Csrf::token(), 'error' => true], 401);
})->middleware('demo', 'csrf');
App::post('/logout', static function () { $_SESSION = []; session_regenerate_id(true); session_destroy(); return Response::redirect('/', 303); })->middleware('demo', 'auth', 'csrf');
App::get('/admin', static fn () => Demo::page(Demo::t('Administración', 'Administration'), 'admin', ['csrf' => Csrf::token()]))->middleware('demo', 'auth');
App::get('/users', static fn () => Demo::page(Demo::t('Usuarios', 'Users'), 'users', ['csrf' => Csrf::token()]))->middleware('demo', 'admin');
App::get('/profile', static fn () => Demo::example(Demo::t('Perfil', 'Profile'), Demo::t('Ruta protegida mediante sesión.', 'Session-protected route.'), "App::get('/profile', \$handler)->middleware('auth');", ['user' => $_SESSION['demo_user']]))->middleware('demo', 'auth');
App::get('/playground', static function () { Demo::session(); return Demo::page('API Playground', 'playground', ['csrf' => Csrf::token()]); })->middleware('demo');
App::get('/tokens', static function () {
    try { return Demo::page('Tokens', 'tokens', ['csrf' => Csrf::token(), 'tokens' => Db::select('SELECT id, expires_at, revoked_at FROM api_tokens ORDER BY id DESC LIMIT 50'), 'issued' => null]); }
    catch (Throwable $e) { return Demo::dbError($e); }
})->middleware('demo', 'admin');
App::post('/tokens', static function () {
    try {
        $issued = Token::generate();
        Db::insert('INSERT INTO api_tokens (token_hash, expires_at) VALUES (?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR))', [Token::hash($issued)]);
        return Demo::page('Tokens', 'tokens', ['csrf' => Csrf::token(), 'tokens' => Db::select('SELECT id, expires_at, revoked_at FROM api_tokens ORDER BY id DESC LIMIT 50'), 'issued' => $issued]);
    } catch (Throwable $e) { return Demo::dbError($e); }
})->middleware('demo', 'admin', 'csrf');
App::post('/tokens/{id}/revoke', static function (string $id) {
    try { Db::update('UPDATE api_tokens SET revoked_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $id]); return Response::redirect('/tokens', 303); }
    catch (Throwable $e) { return Demo::dbError($e); }
})->where('id', '[1-9][0-9]{0,9}')->middleware('demo', 'admin', 'csrf');
