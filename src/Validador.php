<?php
declare(strict_types=1);

namespace Polarix;

use DateTimeImmutable;
use Polarix\Exceptions\ValidationException;

/** Validación estricta de datos que llegan del cliente. */
final class Validador
{
    /** @param array<string,mixed> $datos */
    public function __construct(private array $datos) {}

    public function texto(string $campo, string $etiqueta, int $max, bool $obligatorio = true): string
    {
        $valor = $this->datos[$campo] ?? '';
        if (!is_string($valor)) {
            throw new ValidationException("$etiqueta no es un texto válido.");
        }
        $valor = trim($valor);
        if ($obligatorio && $valor === '') {
            throw new ValidationException("$etiqueta es obligatorio.");
        }
        if (mb_strlen($valor) > $max) {
            throw new ValidationException("$etiqueta no puede superar $max caracteres.");
        }
        return $valor;
    }

    public function email(string $campo, bool $obligatorio = true): string
    {
        $valor = mb_strtolower($this->texto($campo, 'El correo', 150, $obligatorio));
        if ($valor !== '' && !filter_var($valor, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException('El correo no es válido.');
        }
        return $valor;
    }

    public function entero(string $campo, string $etiqueta, int $min, int $max): int
    {
        $valor = $this->datos[$campo] ?? null;
        if (!is_int($valor) || $valor < $min || $valor > $max) {
            throw new ValidationException("$etiqueta debe ser un número entero entre $min y $max.");
        }
        return $valor;
    }

    public function booleano(string $campo, string $etiqueta): bool
    {
        $valor = $this->datos[$campo] ?? null;
        if (!is_bool($valor)) {
            throw new ValidationException("$etiqueta debe ser verdadero o falso.");
        }
        return $valor;
    }

    /** @return int centavos */
    public function dinero(string $campo, string $etiqueta, int $minCentavos = 0): int
    {
        $centavos = Dinero::aCentavos($this->datos[$campo] ?? null);
        if ($centavos === null || $centavos < $minCentavos) {
            throw new ValidationException("$etiqueta debe ser una cantidad válida desde $" . Dinero::formato($minCentavos) . '.');
        }
        return $centavos;
    }

    /** @param list<string> $opciones */
    public function opcion(string $campo, string $etiqueta, array $opciones): string
    {
        $valor = $this->datos[$campo] ?? null;
        if (!in_array($valor, $opciones, true)) {
            throw new ValidationException("$etiqueta debe ser: " . implode(', ', $opciones) . '.');
        }
        return $valor;
    }

    /** Fecha AAAA-MM-DD real; si falta usa $defecto. */
    public function fecha(string $campo, string $defecto): string
    {
        $valor = $this->datos[$campo] ?? $defecto;
        $fecha = is_string($valor) ? DateTimeImmutable::createFromFormat('!Y-m-d', $valor) : false;
        if ($fecha === false || $fecha->format('Y-m-d') !== $valor) {
            throw new ValidationException('La fecha no es válida (usa AAAA-MM-DD).');
        }
        return $valor;
    }

    /** @return array{0:string,1:string} */
    public function periodo(string $hoy): array
    {
        $desde = $this->fecha('desde', $hoy);
        $hasta = $this->fecha('hasta', $hoy);
        if ($desde > $hasta) {
            throw new ValidationException('La fecha inicial no puede ser posterior a la final.');
        }
        return [$desde, $hasta];
    }
}
