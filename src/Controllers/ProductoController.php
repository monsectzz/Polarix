<?php
declare(strict_types=1);

namespace Polarix\Controllers;

use Polarix\Http\Peticion;
use Polarix\Repositories\ProductoRepository;
use Polarix\Services\ProductoService;

final class ProductoController
{
    public function __construct(private ProductoService $servicio, private ProductoRepository $productos) {}

    public function activos(): array
    {
        return ['productos' => $this->productos->activos()];
    }

    public function inventario(): array
    {
        return ['productos' => $this->productos->inventario()];
    }

    public function crear(Peticion $p, array $usuario): array
    {
        return $this->servicio->crear($usuario, $p->cuerpo, $p->ip);
    }

    public function actualizar(Peticion $p, array $usuario, int $id): array
    {
        return $this->servicio->actualizar($usuario, $id, $p->cuerpo, $p->ip);
    }
}
