<?php
declare(strict_types=1);

namespace Polarix\Controllers;

use Polarix\Http\Peticion;
use Polarix\Repositories\ProveedorRepository;
use Polarix\Repositories\SolicitudRepository;
use Polarix\Services\SolicitudService;

final class AbastecimientoController
{
    public function __construct(
        private SolicitudService $servicio,
        private ProveedorRepository $proveedores,
        private SolicitudRepository $solicitudes,
    ) {}

    public function proveedores(): array
    {
        return ['proveedores' => $this->proveedores->listar()];
    }

    public function crearProveedor(Peticion $p, array $usuario): array
    {
        return $this->servicio->crearProveedor($usuario, $p->cuerpo, $p->ip);
    }

    public function solicitudes(): array
    {
        return ['solicitudes' => $this->solicitudes->listar()];
    }

    public function crear(Peticion $p, array $usuario): array
    {
        return $this->servicio->crear($usuario, $p->cuerpo, $p->ip);
    }

    public function recibir(Peticion $p, array $usuario, int $id): array
    {
        return $this->servicio->recibir($usuario, $id, $p->cuerpo, $p->ip);
    }

    public function cancelar(Peticion $p, array $usuario, int $id): array
    {
        return $this->servicio->cancelar($usuario, $id, $p->ip);
    }
}
