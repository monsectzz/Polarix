<?php
declare(strict_types=1);

// Autoload simple (PSR-4) para correr la app sin Composer.
spl_autoload_register(function (string $class): void {
    $prefix = 'Polarix\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
