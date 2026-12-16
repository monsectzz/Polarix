<?php
declare(strict_types=1);

namespace Polarix;

use PDO;
use Polarix\Repositories\ProductoRepository;
use Polarix\Repositories\ProveedorRepository;
use Polarix\Repositories\UsuarioRepository;
use Polarix\Services\UsuarioService;
use RuntimeException;

/** Prepara la base de datos. Cada paso se puede repetir sin duplicar ni borrar datos. */
final class Instalador
{
    private UsuarioRepository $usuarios;

    public function __construct(private PDO $pdo)
    {
        $this->usuarios = new UsuarioRepository($pdo);
    }

    public function esquema(string $archivoSql): void
    {
        $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($archivoSql));
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $sentencia) {
            $this->pdo->exec($sentencia);
        }
    }

    public function usuario(string $nombre, string $email, string $password, string $rol): bool
    {
        $email = mb_strtolower(trim($email));
        if ($this->usuarios->buscarPorEmail($email) !== null) {
            return false;
        }
        $this->usuarios->crear($nombre, $email, UsuarioService::hash($password), $rol);
        return true;
    }

    public function catalogo(): void
    {
        $productos = new ProductoRepository($this->pdo);
        $proveedores = new ProveedorRepository($this->pdo);
        if ($productos->inventario() === []) {
            $productos->crear('Paleta de fresa', 'Paletas de agua', '15.00', 50, 10);
            $productos->crear('Paleta de limón', 'Paletas de agua', '15.00', 30, 10);
            $productos->crear('Paleta de mango con chile', 'Paletas de agua', '18.00', 40, 10);
            $productos->crear('Paleta de queso con zarzamora', 'Paletas de crema', '22.00', 8, 10);
        }
        if ($proveedores->listar() === []) {
            $proveedores->crear('Insumos Demo', '449 000 0000', 'contacto@polarix.test');
        }
    }

    /** Cuentas con contraseña pública: solo para desarrollo. */
    public function usuariosDemo(): void
    {
        if (Config::esProduccion()) {
            throw new RuntimeException('Las cuentas de demostración no se pueden crear en producción.');
        }
        $this->usuario('Gerente Demo', 'gerente@polarix.test', 'Gerente#2026', 'gerente');
        $this->usuario('Empleado Demo', 'empleado@polarix.test', 'Empleado#2026', 'empleado');
        $this->usuario('Proveedor Demo', 'proveedor@polarix.test', 'Proveedor#2026', 'proveedor');
    }
}
