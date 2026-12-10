<?php

declare(strict_types=1);

namespace App\Services;

use Dasintranet\Framework\{Csrf, Db, Request, Response, Token, View};

final class Demo
{
    private static string $lang = 'es';

    public static function init(): void
    {
        $lang = Request::get('lang');
        if (in_array($lang, ['es', 'en'], true)) {
            setcookie('demo_lang', $lang, ['path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => self::https()]);
        } else {
            $lang = $_COOKIE['demo_lang'] ?? 'es';
        }
        self::$lang = $lang === 'en' ? 'en' : 'es';
        View::share(['lang' => self::$lang, 'appName' => 'Dasintranet', 'frameworkVersion' => self::version()]);
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
    }

    public static function t(string $es, string $en): string { return self::$lang === 'en' ? $en : $es; }
    public static function https(): bool { return isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' && $_SERVER['HTTPS'] !== ''; }
    public static function version(): string { return \Composer\InstalledVersions::isInstalled('dasintranet/framework') ? (\Composer\InstalledVersions::getPrettyVersion('dasintranet/framework') ?? '2.x') : '2.x'; }
    public static function enabled(): bool
    {
        return getenv('DEMO_ENABLED') === '1' || (getenv('DEMO_ENABLED') !== '0' && PHP_SAPI === 'cli-server' && in_array(Request::ip(), ['127.0.0.1', '::1'], true));
    }
    public static function guard(): true|Response { return self::enabled() ? true : Response::text(self::t('Demostración deshabilitada.', 'Demo disabled.'), 403); }
    public static function session(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) { return; }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('DASDEMO');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => self::https(), 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
    public static function authenticated(): bool { self::session(); return in_array($_SESSION['demo_user'] ?? null, ['demo', 'viewer'], true); }
    public static function auth(): true|Response { return self::authenticated() ? true : Response::redirect('/login'); }
    public static function admin(): true|Response
    {
        if (($auth = self::auth()) !== true) { return $auth; }
        return $_SESSION['demo_user'] === 'demo' ? true : Response::html(View::render('errors.403'), 403);
    }
    public static function csrf(): true|Response
    {
        self::session();
        return Csrf::validate(Request::header('X-CSRF-Token') ?? Request::post('_token')) ? true : Response::json(['message' => 'Invalid CSRF token'], 403);
    }
    public static function apiAuth(): true|Response
    {
        if (($token = Request::bearerToken()) !== null) {
            // El hash se almacena en MariaDB; el cliente no necesita una cookie.
            try {
                $entry = Db::first('SELECT token_hash FROM api_tokens WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP() AND revoked_at IS NULL', [Token::hash($token)]);
                if ($entry && Token::verify($token, $entry->token_hash)) { return true; }
            } catch (\Throwable $e) { return self::dbError($e); }
            return Response::json(['message' => 'Invalid or expired token'], 401, ['WWW-Authenticate' => 'Bearer']);
        }
        if ((Request::header('Authorization') ?? '') !== '') { return Response::json(['message' => 'Invalid authorization'], 401); }
        if (!self::authenticated()) { return Response::json(['message' => 'Login required'], 401); }
        if ($_SESSION['demo_user'] !== 'demo') { return Response::json(['message' => 'Admin role required'], 403); }
        return in_array(Request::method(), ['GET', 'HEAD'], true) ? true : self::csrf();
    }
    public static function page(string $title, string $view, array $data = [], int $status = 200): Response
    {
        return Response::html(View::extend($view, ['title' => $title] + $data), $status);
    }
    public static function example(string $title, string $description, string $source, mixed $result): Response
    {
        return self::page($title, 'example', compact('description', 'source', 'result'));
    }
    public static function dbError(\Throwable $e): Response
    {
        error_log($e::class . ': demo database operation failed');
        return Response::json(['message' => self::t('Base de datos no disponible o error de consulta. Revisa la instalación y los registros.', 'Database unavailable or query failed. Check setup and logs.')], 503);
    }
}
