<?php
declare(strict_types=1);

namespace Polarix\Repositories;

use PDO;

final class CorteRepository
{
    public function __construct(private PDO $pdo) {}

    /** Ventas sin corte hasta la fecha indicada (inclusive). */
    public function ventasPendientes(string $fecha, bool $bloquear = false): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, total FROM ventas
             WHERE corte_id IS NULL AND creado_en < DATE_ADD(?, INTERVAL 1 DAY)
             ORDER BY id' . ($bloquear ? ' FOR UPDATE' : '')
        );
        $stmt->execute([$fecha]);
        return $stmt->fetchAll();
    }

    public function crear(int $usuarioId, string $fecha, int $numVentas, string $total, string $efectivo,
        string $diferencia, string $observaciones): int
    {
        $this->pdo->prepare(
            'INSERT INTO cortes_caja (usuario_id, fecha, num_ventas, total_ventas, efectivo_contado, diferencia, observaciones)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$usuarioId, $fecha, $numVentas, $total, $efectivo, $diferencia, $observaciones]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @param list<int> $ventaIds */
    public function asignarVentas(int $corteId, array $ventaIds): void
    {
        $stmt = $this->pdo->prepare('UPDATE ventas SET corte_id = ? WHERE id = ?');
        foreach ($ventaIds as $ventaId) {
            $stmt->execute([$corteId, $ventaId]);
        }
    }

    public function historial(): array
    {
        return $this->pdo->query(
            'SELECT c.id, c.fecha, u.nombre AS responsable, c.num_ventas, c.total_ventas, c.efectivo_contado,
                    c.diferencia, c.observaciones
             FROM cortes_caja c JOIN usuarios u ON u.id = c.usuario_id ORDER BY c.fecha DESC LIMIT 100'
        )->fetchAll();
    }
}
