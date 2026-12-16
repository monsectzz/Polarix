<?php
declare(strict_types=1);

namespace Polarix\Repositories;

use PDO;

final class SolicitudRepository
{
    public function __construct(private PDO $pdo) {}

    public function listar(): array
    {
        return $this->pdo->query(
            'SELECT s.id, s.creado_en, p.nombre AS proveedor, pr.nombre AS producto, s.cantidad, s.estado, s.observaciones
             FROM solicitudes_proveedor s
             JOIN proveedores p ON p.id = s.proveedor_id
             JOIN productos pr ON pr.id = s.producto_id
             ORDER BY s.id DESC LIMIT 200'
        )->fetchAll();
    }

    public function contarPendientes(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM solicitudes_proveedor WHERE estado = 'pendiente'")->fetchColumn();
    }

    public function crear(int $proveedorId, int $productoId, int $usuarioId, int $cantidad, string $observaciones): int
    {
        $this->pdo->prepare(
            'INSERT INTO solicitudes_proveedor (proveedor_id, producto_id, usuario_id, cantidad, observaciones) VALUES (?, ?, ?, ?, ?)'
        )->execute([$proveedorId, $productoId, $usuarioId, $cantidad, $observaciones]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Bloquea la solicitud para que no se reciba dos veces a la vez. */
    public function buscarParaActualizar(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, producto_id, cantidad, estado FROM solicitudes_proveedor WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->pdo->prepare('UPDATE solicitudes_proveedor SET estado = ? WHERE id = ?')->execute([$estado, $id]);
    }

    public function registrarEntrada(int $solicitudId, int $productoId, int $usuarioId, int $cantidad, string $observaciones): void
    {
        $this->pdo->prepare(
            'INSERT INTO entradas_producto (solicitud_id, producto_id, usuario_id, cantidad, observaciones) VALUES (?, ?, ?, ?, ?)'
        )->execute([$solicitudId, $productoId, $usuarioId, $cantidad, $observaciones]);
    }
}
