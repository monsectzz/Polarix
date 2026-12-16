<?php
declare(strict_types=1);

namespace Polarix;

use PDO;

final class Database
{
    public static function connect(): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            Config::requerida('DB_HOST'), Config::opcional('DB_PORT', '3306'), Config::requerida('DB_NAME'));

        $pdo = new PDO($dsn, Config::requerida('DB_USER'), Config::requerida('DB_PASS'),
            self::opciones(Config::opcional('DB_SSL_CA')));
        // Las fechas de ventas y cortes usan la hora de Aguascalientes aunque el servidor esté en UTC.
        $pdo->exec("SET time_zone = '" . Config::DESFASE_MYSQL . "'");
        return $pdo;
    }

    /** @return array<int,mixed> */
    public static function opciones(string $certificadoCa): array
    {
        $opciones = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // consultas parametrizadas reales
            PDO::ATTR_TIMEOUT            => 10,
        ];
        if ($certificadoCa !== '') {
            $opciones[PDO::MYSQL_ATTR_SSL_CA] = $certificadoCa;
            $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        return $opciones;
    }
}
