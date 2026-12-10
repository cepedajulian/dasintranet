<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Demo;
use Dasintranet\Framework\{Controller, View, Response};

class HomeController extends Controller
{
    public static function index(): Response { return Demo::page(Demo::t('Inicio', 'Home'), 'home'); }
    public static function helloRender(): string { return View::render('hello', ['title' => 'Hello · render()', 'message' => Demo::t('Vista sin layout.', 'View without a layout.')]); }
    public static function helloExtend(): Response { return Demo::page('Hello · extend()', 'hello2', ['message' => Demo::t('Vista con layout.', 'View with a layout.')]); }
    public function instance(): array { return ['controller' => self::class, 'method' => 'instance']; }
}
