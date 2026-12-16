<?php
declare(strict_types=1);

namespace Polarix\Repositories;

use PDO;

final class BitacoraRepository
{
    public function __construct(private PDO $pdo) {}

    public function registrar(?int $usuarioId, string $accion, string $detalle, string $ip): void
    {
        $this->pdo->prepare('INSERT INTO bitacora (usuario_id, accion, detalle, ip) VALUES (?, ?, ?, ?)')
            ->execute([$usuarioId, $accion, mb_substr($detalle, 0, 500), $ip]);
    }

    public function fallosRecientes(string $ip, int $minutos): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM bitacora
             WHERE ip = ? AND accion = 'login_fallido' AND creado_en > DATE_SUB(NOW(), INTERVAL ? MINUTE)"
        );
        $stmt->execute([$ip, $minutos]);
        return (int) $stmt->fetchColumn();
    }

    public function ultimos(int $limite): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.id, b.creado_en, u.nombre AS usuario, b.accion, b.detalle, b.ip
             FROM bitacora b LEFT JOIN usuarios u ON u.id = b.usuario_id
             ORDER BY b.id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
