<?php
// Proceso auxiliar de la prueba de concurrencia: intenta vender N piezas del producto 1.
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use Polarix\Database;
use Polarix\Exceptions\StockInsuficienteException;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\ProductoRepository;
use Polarix\Repositories\VentaRepository;
use Polarix\Services\VentaService;

$pdo = Database::connect();
$servicio = new VentaService($pdo, new ProductoRepository($pdo), new VentaRepository($pdo), new BitacoraRepository($pdo));
try {
    $servicio->registrarVenta(['id' => 1, 'rol' => 'empleado'], [['producto_id' => 1, 'cantidad' => (int) $argv[1]]], 1000, '127.0.0.1');
    echo 'ok';
} catch (StockInsuficienteException) {
    echo 'sin stock';
}
