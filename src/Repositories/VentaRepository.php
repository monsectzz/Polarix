<?php
declare(strict_types=1);

namespace Polarix\Repositories;

use PDO;

final class VentaRepository
{
    public function __construct(private PDO $pdo) {}

    public function crear(int $usuarioId, string $total, string $pago, string $cambio): int
    {
        $this->pdo->prepare('INSERT INTO ventas (usuario_id, total, pago, cambio) VALUES (?, ?, ?, ?)')
            ->execute([$usuarioId, $total, $pago, $cambio]);
        return (int) $this->pdo->lastInsertId();
    }

    public function agregarDetalle(int $ventaId, int $productoId, int $cantidad, string $precio, string $subtotal): void
    {
        $this->pdo->prepare(
            'INSERT INTO detalle_venta (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)'
        )->execute([$ventaId, $productoId, $cantidad, $precio, $subtotal]);
    }

    public function existe(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM ventas WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function entre(string $desde, string $hasta): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT v.id, v.creado_en, u.nombre AS empleado, v.total, v.pago, v.cambio, v.corte_id
             FROM ventas v JOIN usuarios u ON u.id = v.usuario_id
             WHERE v.creado_en >= ? AND v.creado_en < DATE_ADD(?, INTERVAL 1 DAY)
             ORDER BY v.id DESC LIMIT 500'
        );
        $stmt->execute([$desde, $hasta]);
        return $stmt->fetchAll();
    }

    /** @return array{num_ventas:int,total:string} */
    public function resumen(string $desde, string $hasta): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS num_ventas, COALESCE(SUM(total), 0.00) AS total FROM ventas
             WHERE creado_en >= ? AND creado_en < DATE_ADD(?, INTERVAL 1 DAY)'
        );
        $stmt->execute([$desde, $hasta]);
        $fila = $stmt->fetch();
        return ['num_ventas' => (int) $fila['num_ventas'], 'total' => $fila['total']];
    }
}
