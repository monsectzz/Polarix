<?php
declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use Polarix\Aplicacion;
use Polarix\Config;
use Polarix\Database;
use Polarix\Http\Peticion;
use Polarix\Http\SesionPhp;

ini_set('display_errors', '0');
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

$ruta = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (!str_starts_with($ruta, '/api/')) {
    // Servidor integrado de PHP (desarrollo). En Apache los archivos estáticos no pasan por aquí.
    if (PHP_SAPI === 'cli-server' && preg_match('#^/(?:(?:css|js|img)/)?[\w.-]+\.(html|css|js|svg)$#D', $ruta, $m)
        && is_file(__DIR__ . $ruta)) {
        $tipos = ['html' => 'text/html', 'css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml'];
        header("Content-Type: {$tipos[$m[1]]}; charset=utf-8");
        readfile(__DIR__ . $ruta);
        exit;
    }
    if ($ruta === '/' || $ruta === '/index.php') {
        header('Location: /login.html');
        exit;
    }
    http_response_code(404);
    exit('No encontrado');
}

try {
    Config::cargarArchivo(__DIR__ . '/../.env');
    date_default_timezone_set(Config::ZONA_HORARIA);
    $confiarProxy = Config::opcional('CONFIAR_PROXY') === '1';
    $peticion = Peticion::desde($_SERVER, $_GET, (string) file_get_contents('php://input'), $confiarProxy);
    $sesion = new SesionPhp(Peticion::esHttps($_SERVER, $confiarProxy));
    (new Aplicacion(Database::connect(), $sesion))->manejar($peticion)->enviar();
} catch (Throwable $e) {
    Aplicacion::error($e)->enviar();
}
