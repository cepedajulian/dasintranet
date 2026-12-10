<?php

declare(strict_types=1);

use App\Services\{Demo, Users};
use Dasintranet\Framework\{App, Request, Response};

App::get('/api/status', static fn () => ['status' => 'ok', 'framework' => Demo::version()]);
App::post('/api/echo', static fn () => Response::json(['method' => Request::method(), 'data' => Request::input()]))->middleware([Demo::class, 'guard']);

App::group('/api/users', static function () {
    App::get('/', static function () {
        try { return Response::json(Users::list(is_string(Request::get('q')) ? Request::get('q') : '', (int) Request::get('page', 1))); }
        catch (Throwable $e) { return Demo::dbError($e); }
    });
    App::get('/{id}', static function (string $id) {
        try { $user = Users::get((int) $id); return $user ? Response::json($user) : Response::json(['message' => 'Not found'], 404); }
        catch (Throwable $e) { return Demo::dbError($e); }
    })->where('id', '[1-9][0-9]{0,9}');
    App::post('/', static function () {
        try { $id = Users::create(Users::validate(Request::input())); return Response::json(['id' => $id], 201, ['Location' => '/api/users/' . $id]); }
        catch (InvalidArgumentException $e) { return Response::json(['message' => $e->getMessage()], 422); }
        catch (PDOException $e) { return $e->getCode() === '23000' ? Response::json(['message' => 'Email already exists'], 409) : Demo::dbError($e); }
        catch (Throwable $e) { if ($e instanceof UnexpectedValueException) { throw $e; } return Demo::dbError($e); }
    });
    $update = static function (string $id) {
        try {
            $old = Users::get((int) $id);
            if (!$old) { return Response::json(['message' => 'Not found'], 404); }
            Users::update((int) $id, Users::validate(Request::input(), Request::method() === 'PATCH' ? $old : null));
            return Response::json(Users::get((int) $id));
        } catch (InvalidArgumentException $e) { return Response::json(['message' => $e->getMessage()], 422); }
        catch (PDOException $e) { return $e->getCode() === '23000' ? Response::json(['message' => 'Email already exists'], 409) : Demo::dbError($e); }
        catch (Throwable $e) { if ($e instanceof UnexpectedValueException) { throw $e; } return Demo::dbError($e); }
    };
    App::put('/{id}', $update)->where('id', '[1-9][0-9]{0,9}');
    App::patch('/{id}', $update)->where('id', '[1-9][0-9]{0,9}');
    App::delete('/{id}', static function (string $id) {
        try { return Users::delete((int) $id) ? Response::noContent() : Response::json(['message' => 'Not found'], 404); }
        catch (Throwable $e) { return Demo::dbError($e); }
    })->where('id', '[1-9][0-9]{0,9}');
})->middleware([Demo::class, 'guard'], [Demo::class, 'apiAuth']);

// API versionada: autenticación sin cookies mediante tokens opacos.
use Dasintranet\Framework\{Db, Token};
App::get('/api/v1/status', static fn () => ['status' => 'ok', 'version' => 1]);
App::post('/api/v1/login', static function () {
    $data = Request::input();
    if (!is_array($data) || ($data['username'] ?? null) !== 'demo' || ($data['password'] ?? null) !== 'demo-local-only') {
        return Response::json(['message' => 'Invalid credentials'], 401);
    }
    try {
        $token = Token::generate();
        Db::insert('INSERT INTO api_tokens (token_hash, expires_at) VALUES (?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR))', [Token::hash($token)]);
        return Response::json(['access_token' => $token, 'token_type' => 'Bearer', 'expires_in' => 3600], 201);
    } catch (Throwable $e) { return Demo::dbError($e); }
})->middleware([Demo::class, 'guard']);
$bearerOnly = static function () {
    if (Request::bearerToken() === null) { return Response::json(['message' => 'Bearer token required'], 401, ['WWW-Authenticate' => 'Bearer']); }
    return Demo::apiAuth();
};
App::get('/api/v1/profile', static fn () => ['username' => 'demo', 'role' => 'admin'])->middleware([Demo::class, 'guard'], $bearerOnly);
App::post('/api/v1/logout', static function () {
    try {
        Db::update('UPDATE api_tokens SET revoked_at = UTC_TIMESTAMP() WHERE token_hash = ?', [Token::hash(Request::bearerToken())]);
        return Response::noContent();
    } catch (Throwable $e) { return Demo::dbError($e); }
})->middleware([Demo::class, 'guard'], $bearerOnly);
