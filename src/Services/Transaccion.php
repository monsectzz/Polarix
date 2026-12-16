<?php
declare(strict_types=1);

namespace Polarix\Services;

use PDO;
use Throwable;

/** Ejecuta un bloque completo o no deja ningún cambio. */
final class Transaccion
{
    public static function ejecutar(PDO $pdo, callable $operacion): mixed
    {
        $pdo->beginTransaction();
        try {
            $resultado = $operacion();
            $pdo->commit();
            return $resultado;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
