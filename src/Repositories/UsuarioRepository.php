<?php
declare(strict_types=1);

namespace Polarix\Repositories;

use PDO;

final class UsuarioRepository
{
    public function __construct(private PDO $pdo) {}

    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, email, password_hash, rol, activo,
                    (bloqueado_hasta IS NOT NULL AND bloqueado_hasta > NOW()) AS bloqueado
             FROM usuarios WHERE email = ?'
        );
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, nombre, rol, activo FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function listar(): array
    {
        return $this->pdo->query('SELECT id, nombre, email, rol, activo FROM usuarios ORDER BY nombre')->fetchAll();
    }

    public function crear(string $nombre, string $email, string $hash, string $rol): int
    {
        $this->pdo->prepare('INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?, ?, ?, ?)')
            ->execute([$nombre, $email, $hash, $rol]);
        return (int) $this->pdo->lastInsertId();
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $this->pdo->prepare('UPDATE usuarios SET activo = ? WHERE id = ?')->execute([(int) $activo, $id]);
    }

    public function registrarFallo(int $id, int $maxIntentos, int $minutosBloqueo): void
    {
        // Si el bloqueo anterior ya venció, la cuenta de intentos empieza de nuevo.
        $this->pdo->prepare(
            'UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ? AND bloqueado_hasta <= NOW()'
        )->execute([$id]);
        $this->pdo->prepare(
            'UPDATE usuarios
             SET bloqueado_hasta = IF(intentos_fallidos + 1 >= ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), NULL),
                 intentos_fallidos = intentos_fallidos + 1
             WHERE id = ?'
        )->execute([$maxIntentos, $minutosBloqueo, $id]);
    }

    public function reiniciarFallos(int $id): void
    {
        $this->pdo->prepare('UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?')
            ->execute([$id]);
    }
}
