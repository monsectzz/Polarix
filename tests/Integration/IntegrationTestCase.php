<?php
declare(strict_types=1);

namespace Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;
use Polarix\Database;
use Polarix\Instalador;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\ProductoRepository;
use Polarix\Repositories\UsuarioRepository;
use Polarix\Repositories\VentaRepository;
use Polarix\Services\AuthService;
use Polarix\Services\VentaService;

abstract class IntegrationTestCase extends TestCase
{
    private const TABLAS = ['entradas_producto', 'solicitudes_proveedor', 'proveedores', 'clientes_atendidos',
        'detalle_venta', 'ventas', 'cortes_caja', 'bitacora', 'productos', 'usuarios'];

    protected PDO $pdo;
    protected AuthService $auth;
    protected VentaService $ventas;

    protected function setUp(): void
    {
        $this->pdo = Database::connect();
        (new Instalador($this->pdo))->esquema(__DIR__ . '/../../database/schema.sql');
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::TABLAS as $t) {
            $this->pdo->exec("TRUNCATE TABLE $t");
        }
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

        $this->crearUsuario('Ana', 'ana@polarix.test', 'Secreta#123', 'empleado');
        $this->crearUsuario('Gus', 'gus@polarix.test', 'Gerente#123', 'gerente');
        $this->crearUsuario('Pepe', 'pepe@polarix.test', 'Proveedor#123', 'proveedor');
        $this->pdo->exec("INSERT INTO productos (nombre, precio, stock, stock_minimo) VALUES
            ('Fresa', 15.00, 10, 3), ('Mango con chile', 18.50, 5, 5)");

        $bitacora = new BitacoraRepository($this->pdo);
        $this->auth = new AuthService(new UsuarioRepository($this->pdo), $bitacora);
        $this->ventas = new VentaService($this->pdo, new ProductoRepository($this->pdo),
            new VentaRepository($this->pdo), $bitacora);
    }

    protected function crearUsuario(string $nombre, string $email, string $pass, string $rol): void
    {
        $this->pdo->prepare('INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?,?,?,?)')
            ->execute([$nombre, $email, password_hash($pass, PASSWORD_DEFAULT), $rol]);
    }

    protected function usuario(string $email): array
    {
        $r = $this->pdo->prepare('SELECT id, nombre, rol FROM usuarios WHERE email = ?');
        $r->execute([$email]);
        $u = $r->fetch();
        return ['id' => (int) $u['id'], 'nombre' => $u['nombre'], 'rol' => $u['rol']];
    }

    protected function stock(int $productoId): int
    {
        return (int) $this->pdo->query("SELECT stock FROM productos WHERE id = $productoId")->fetchColumn();
    }

    protected function contar(string $tabla, string $where = '1=1'): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM $tabla WHERE $where")->fetchColumn();
    }
}
