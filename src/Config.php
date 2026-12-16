<?php
declare(strict_types=1);

namespace Polarix;

use RuntimeException;

/** Único punto de lectura de configuración. Las credenciales nunca están en el código. */
final class Config
{
    public const ZONA_HORARIA = 'America/Mexico_City';
    public const DESFASE_MYSQL = '-06:00';

    /** Carga un archivo .env sin pisar las variables que ya existen en el entorno. */
    public static function cargarArchivo(string $ruta): void
    {
        if (!is_file($ruta)) {
            return;
        }
        foreach (file($ruta, FILE_IGNORE_NEW_LINES) ?: [] as $linea) {
            if (!preg_match('/^\s*([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/', $linea, $m) || getenv($m[1]) !== false) {
                continue;
            }
            $valor = trim($m[2]);
            if (preg_match('/^"(.*)"$/', $valor, $comillas)) {
                $valor = $comillas[1];
            } else {
                $valor = trim(preg_replace('/(^|\s)#.*$/', '', $valor));
            }
            putenv("{$m[1]}=$valor");
        }
    }

    public static function opcional(string $clave, string $defecto = ''): string
    {
        $valor = getenv($clave);
        return $valor === false || $valor === '' ? $defecto : $valor;
    }

    public static function requerida(string $clave): string
    {
        $valor = getenv($clave);
        if ($valor === false) {
            throw new RuntimeException("Falta la variable de entorno $clave (revisa tu archivo .env).");
        }
        return $valor;
    }

    public static function esProduccion(): bool
    {
        return self::opcional('APP_ENV', 'desarrollo') === 'produccion';
    }
}
