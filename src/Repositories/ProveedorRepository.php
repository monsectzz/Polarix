<?php
declare(strict_types=1);

namespace Polarix\Repositories;

use PDO;

final class ProveedorRepository
{
    public function __construct(private PDO $pdo) {}

    public function listar(): array
    {
        return $this->pdo->query('SELECT id, nombre, telefono, email FROM proveedores ORDER BY nombre')->fetchAll();
    }

    public function existe(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM proveedores WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function crear(string $nombre, string $telefono, string $email): int
    {
        $this->pdo->prepare('INSERT INTO proveedores (nombre, telefono, email) VALUES (?, ?, ?)')
            ->execute([$nombre, $telefono, $email === '' ? null : $email]);
        return (int) $this->pdo->lastInsertId();
    }
}
