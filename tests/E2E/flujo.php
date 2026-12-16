<?php
// Prueba de extremo a extremo contra un servidor real (local, contenedor o producción de pruebas).
// Uso: POLARIX_URL=http://127.0.0.1:8000 php tests/E2E/flujo.php
// Necesita las cuentas de demostración (php bin/instalar.php --demo). Registra datos reales.
declare(strict_types=1);

$url = rtrim(getenv('POLARIX_URL') ?: 'http://127.0.0.1:8000', '/');
$cookies = [];
$csrf = '';

function pedir(string $metodo, string $ruta, ?array $cuerpo = null): array
{
    global $url, $cookies, $csrf;
    $galletas = implode('; ', array_map(fn ($k, $v) => "$k=$v", array_keys($cookies), $cookies));
    $contexto = stream_context_create(['http' => [
        'method' => $metodo, 'ignore_errors' => true, 'timeout' => 90, 'follow_location' => 0,
        'header' => ["Cookie: $galletas", 'Content-Type: application/json', "X-CSRF-Token: $csrf"],
        'content' => $cuerpo === null ? ($metodo === 'GET' ? '' : '{}') : json_encode($cuerpo),
    ]]);
    $texto = file_get_contents($url . $ruta, false, $contexto);
    if ($texto === false) {
        throw new RuntimeException("Sin respuesta de $url$ruta");
    }
    preg_match('/ (\d{3})/', $http_response_header[0], $estado);
    $recibidas = implode("\n", $http_response_header);
    if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/mi', $recibidas, $m)) {
        $cookies[$m[1]] = $m[2];
    }
    $datos = json_decode($texto, true);
    $csrf = $datos['csrf'] ?? $csrf;
    return [(int) $estado[1], $datos, $recibidas];
}

function revisar(string $paso, bool $bien): void
{
    if (!$bien) {
        fwrite(STDERR, "FALLÓ: $paso\n");
        exit(1);
    }
    echo "  bien: $paso\n";
}

function stock(int $id): int
{
    return (int) array_column(pedir('GET', '/api/inventario')[1]['productos'], 'stock', 'id')[$id];
}

[$e, $d] = pedir('GET', '/api/salud');
revisar('la aplicación y la base responden', $e === 200 && $d['estado'] === 'ok');

foreach (['/login.html', '/panel.html', '/js/panel.js', '/css/style.css'] as $archivo) {
    [$e, , $c] = pedir('GET', $archivo);
    revisar("$archivo se entrega con cabeceras de seguridad",
        $e === 200 && stripos($c, 'Content-Security-Policy') !== false && stripos($c, 'nosniff') !== false);
}
foreach (['/.env', '/../.env', '/composer.json', '/src/Config.php', '/api/login.php'] as $oculto) {
    revisar("$oculto no es público", pedir('GET', $oculto)[0] >= 400);
}

revisar('sin sesión no hay productos', pedir('GET', '/api/productos')[0] === 401);
revisar('contraseña incorrecta da 401', pedir('POST', '/api/login', ['email' => 'gerente@polarix.test', 'password' => 'mala'])[0] === 401);
[$e, , $c] = pedir('POST', '/api/login', ['email' => 'gerente@polarix.test', 'password' => 'Gerente#2026']);
revisar('el gerente entra y su cookie está protegida', $e === 200 && stripos($c, 'HttpOnly') !== false && stripos($c, 'SameSite=Strict') !== false);

$producto = pedir('GET', '/api/productos')[1]['productos'][0];
$id = (int) $producto['id'];
$antes = stock($id);
[$e, $venta] = pedir('POST', '/api/ventas', ['items' => [['producto_id' => $id, 'cantidad' => 2]], 'pago' => 500]);
revisar('la venta se registra y baja el stock', $e === 201 && stock($id) === $antes - 2);
revisar('el cambio es correcto', abs(500 - 2 * (float) $producto['precio'] - (float) $venta['cambio']) < 0.001);
revisar('el cliente se contabiliza', pedir('POST', '/api/clientes', ['venta_id' => $venta['venta_id']])[0] === 201);
$bueno = $csrf;
$csrf = 'falso';
revisar('con un token CSRF falso se rechaza', pedir('POST', '/api/ventas')[0] === 403);
$csrf = $bueno;

$proveedor = (int) pedir('GET', '/api/proveedores')[1]['proveedores'][0]['id'];
[$e, $s] = pedir('POST', '/api/solicitudes', ['proveedor_id' => $proveedor, 'producto_id' => $id, 'cantidad' => 2]);
revisar('la solicitud se crea', $e === 201);
revisar('al recibirla sube el stock', pedir('POST', "/api/solicitudes/{$s['solicitud_id']}/recibir")[0] === 200 && stock($id) === $antes);
revisar('el corte pendiente incluye la venta', pedir('GET', '/api/cortes/pendiente')[1]['num_ventas'] >= 1);
revisar('salir cierra la sesión', pedir('POST', '/api/logout')[0] === 200 && pedir('GET', '/api/productos')[0] === 401);

pedir('POST', '/api/login', ['email' => 'empleado@polarix.test', 'password' => 'Empleado#2026']);
revisar('el empleado no entra a módulos del gerente', pedir('GET', '/api/usuarios')[0] === 403);
echo "Flujo completo correcto.\n";
