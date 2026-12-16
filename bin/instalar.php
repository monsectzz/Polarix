<?php
// Uso: php bin/instalar.php [--catalogo] [--demo]
//   (sin opciones)  crea las tablas y, si existen ADMIN_EMAIL y ADMIN_PASSWORD, la cuenta del gerente
//   --catalogo      agrega productos y un proveedor de ejemplo si no hay ninguno
//   --demo          agrega además las cuentas de demostración (bloqueado en producción)
declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use Polarix\Config;
use Polarix\Database;
use Polarix\Instalador;

Config::cargarArchivo(__DIR__ . '/../.env');
$opciones = array_slice($argv, 1);

try {
    $instalador = new Instalador(Database::connect());
    $instalador->esquema(__DIR__ . '/../database/schema.sql');
    echo "Esquema listo.\n";

    if (Config::opcional('ADMIN_EMAIL') !== '') {
        $creado = $instalador->usuario('Gerente', Config::requerida('ADMIN_EMAIL'), Config::requerida('ADMIN_PASSWORD'), 'gerente');
        echo $creado ? "Cuenta de gerente creada.\n" : "La cuenta de gerente ya existía.\n";
    }
    if (array_intersect(['--catalogo', '--demo'], $opciones)) {
        $instalador->catalogo();
        echo "Catálogo de ejemplo listo.\n";
    }
    if (in_array('--demo', $opciones, true)) {
        $instalador->usuariosDemo();
        echo "Cuentas de demostración listas.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Error al instalar: ' . $e->getMessage() . "\n");
    exit(1);
}
