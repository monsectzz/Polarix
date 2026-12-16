<?php
declare(strict_types=1);

namespace Tests\apoyo;

use Polarix\Http\Sesion;

final class SesionMemoria implements Sesion
{
    public array $datos = [];
    public int $regeneraciones = 0;

    public function obtener(string $clave): mixed { return $this->datos[$clave] ?? null; }
    public function guardar(string $clave, mixed $valor): void { $this->datos[$clave] = $valor; }
    public function regenerar(): void { $this->regeneraciones++; }
    public function destruir(): void { $this->datos = []; }
}
