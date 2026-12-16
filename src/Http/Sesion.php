<?php
declare(strict_types=1);

namespace Polarix\Http;

/** Abstracción de la sesión: permite probar la aplicación sin cookies reales. */
interface Sesion
{
    public function obtener(string $clave): mixed;

    public function guardar(string $clave, mixed $valor): void;

    /** Cambia el identificador (evita fijación de sesión). */
    public function regenerar(): void;

    public function destruir(): void;
}
