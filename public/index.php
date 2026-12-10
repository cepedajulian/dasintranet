<?php

declare(strict_types=1);

use App\Services\Demo;
use Dasintranet\Framework\App;
use Dasintranet\Framework\Loader;
use Dasintranet\Framework\View;

ini_set('display_errors', '0');
error_reporting(E_ALL);
$root = dirname(__DIR__);
if (!is_file($root . '/vendor/autoload.php')) {
    http_response_code(503);
    exit('Ejecuta composer install en la raíz del proyecto. / Run composer install in the project root.');
}
require $root . '/vendor/autoload.php';
try {
    require $root . '/set.php';
    App::debug(false);
    Demo::init();
    View::setLayout('app');
    View::addPath('sample', $root . '/app/modules/sample/views');
    $origin = getenv('CORS_ALLOWED_ORIGIN');
    if ($origin) {
        App::cors(['origins' => [$origin], 'headers' => ['Content-Type', 'Authorization', 'X-CSRF-Token'], 'credentials' => false]);
    }
    Loader::run($root . '/app');
} catch (Throwable $e) {
    error_log($e::class . ': ' . $e->getMessage());
    http_response_code(500);
    echo 'Internal Server Error';
}
