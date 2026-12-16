<?php
declare(strict_types=1);

namespace Polarix\Repositories;

use PDO;

final class ProductoRepository
{
    public function __construct(private PDO $pdo) {}

    /** Productos que se pueden vender. */
    public function activos(): array
    {
        return $this->pdo->query(
            'SELECT id, nombre, categoria, precio, stock FROM productos WHERE activo = 1 ORDER BY nombre'
        )->fetchAll();
    }

    /** Catálogo completo con la marca de existencia baja. */
    public function inventario(): array
    {
        return $this->pdo->query(
            'SELECT id, nombre, categoria, precio, stock, stock_minimo, activo, actualizado_en,
                    (activo = 1 AND stock <= stock_minimo) AS bajo_minimo
             FROM productos ORDER BY activo DESC, nombre'
        )->fetchAll();
    }

    public function existe(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM productos WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    /** Bloquea la fila hasta terminar la transacción (evita vender el mismo stock dos veces). */
    public function buscarParaActualizar(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, nombre, precio, stock, activo FROM productos WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(string $nombre, string $categoria, string $precio, int $stock, int $minimo): int
    {
        $this->pdo->prepare('INSERT INTO productos (nombre, categoria, precio, stock, stock_minimo) VALUES (?, ?, ?, ?, ?)')
            ->execute([$nombre, $categoria, $precio, $stock, $minimo]);
        return (int) $this->pdo->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, string $categoria, string $precio, int $minimo, bool $activo): void
    {
        $this->pdo->prepare('UPDATE productos SET nombre = ?, categoria = ?, precio = ?, stock_minimo = ?, activo = ? WHERE id = ?')
            ->execute([$nombre, $categoria, $precio, $minimo, (int) $activo, $id]);
    }

    public function descontarStock(int $id, int $cantidad): void
    {
        $this->pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id = ?')->execute([$cantidad, $id]);
    }

    public function aumentarStock(int $id, int $cantidad): void
    {
        $this->pdo->prepare('UPDATE productos SET stock = stock + ? WHERE id = ?')->execute([$cantidad, $id]);
    }
}
