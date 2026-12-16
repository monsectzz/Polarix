<?php
declare(strict_types=1);

namespace Polarix\Repositories;

use PDO;

final class ClienteRepository
{
    public function __construct(private PDO $pdo) {}

    public function registrar(int $ventaId, int $usuarioId): int
    {
        $this->pdo->prepare('INSERT INTO clientes_atendidos (venta_id, usuario_id) VALUES (?, ?)')
            ->execute([$ventaId, $usuarioId]);
        return (int) $this->pdo->lastInsertId();
    }

    public function entre(string $desde, string $hasta): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.creado_en, c.venta_id, v.total, u.nombre AS empleado
             FROM clientes_atendidos c
             JOIN ventas v ON v.id = c.venta_id
             JOIN usuarios u ON u.id = c.usuario_id
             WHERE c.creado_en >= ? AND c.creado_en < DATE_ADD(?, INTERVAL 1 DAY)
             ORDER BY c.id DESC LIMIT 500'
        );
        $stmt->execute([$desde, $hasta]);
        return $stmt->fetchAll();
    }

    public function contar(string $desde, string $hasta): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM clientes_atendidos WHERE creado_en >= ? AND creado_en < DATE_ADD(?, INTERVAL 1 DAY)'
        );
        $stmt->execute([$desde, $hasta]);
        return (int) $stmt->fetchColumn();
    }
}
