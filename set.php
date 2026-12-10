<?php

declare(strict_types=1);

use Dasintranet\Framework\Db;

// Configuración opcional. No abre ninguna conexión a la base de datos.
Db::configure([
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('DB_PORT') ?: 3306),
    'database' => getenv('DB_DATABASE') ?: 'dasintranet_demo',
    'username' => getenv('DB_USERNAME') ?: 'demo',
    'password' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : 'demo-local-only',
]);
