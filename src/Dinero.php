<?php
declare(strict_types=1);

namespace Polarix;

/** El dinero se calcula en centavos enteros para no arrastrar errores de punto flotante. */
final class Dinero
{
    /** Devuelve centavos, o null si no es una cantidad válida (máximo dos decimales, sin negativos). */
    public static function aCentavos(mixed $valor): ?int
    {
        if (!is_int($valor) && !is_float($valor) && !is_string($valor)) {
            return null;
        }
        if (!preg_match('/^(\d{1,8})(?:\.(\d{1,2}))?$/D', (string) $valor, $m)) {
            return null;
        }
        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    /** Convierte un DECIMAL(…,2) que viene de la base de datos. */
    public static function desdeDecimal(string $decimal): int
    {
        return (int) str_replace('.', '', $decimal);
    }

    public static function formato(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }
}
