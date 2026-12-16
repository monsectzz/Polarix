<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Polarix\Config;

Config::cargarArchivo(__DIR__ . '/../.env');
date_default_timezone_set(Config::ZONA_HORARIA);

// Las pruebas BORRAN datos: siempre usan su propia base, nunca la real.
putenv('DB_NAME=' . Config::opcional('DB_NAME_PRUEBAS', 'polarix_test'));
