<?php
declare(strict_types=1);
require_once __DIR__ . '/env.php';

function db(): PDO {
    static $connection;
    if ($connection instanceof PDO) return $connection;
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        environment('POLARIX_DB_HOST'),
        environment('POLARIX_DB_PORT'),
        environment('POLARIX_DB_NAME')
    );
    $connection = new PDO($dsn, environment('POLARIX_DB_USER'), environment('POLARIX_DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    return $connection;
}
