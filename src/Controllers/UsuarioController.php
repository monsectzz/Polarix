<?php
declare(strict_types=1);

namespace Polarix\Controllers;

use Polarix\Http\Peticion;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\UsuarioRepository;
use Polarix\Services\UsuarioService;

final class UsuarioController
{
    public function __construct(
        private UsuarioService $servicio,
        private UsuarioRepository $usuarios,
        private BitacoraRepository $bitacora,
    ) {}

    public function listar(): array
    {
        return ['usuarios' => $this->usuarios->listar()];
    }

    public function crear(Peticion $p, array $usuario): array
    {
        return $this->servicio->crear($usuario, $p->cuerpo, $p->ip);
    }

    public function cambiarEstado(Peticion $p, array $usuario, int $id): array
    {
        return $this->servicio->cambiarEstado($usuario, $id, $p->cuerpo, $p->ip);
    }

    public function bitacora(): array
    {
        return ['bitacora' => $this->bitacora->ultimos(100)];
    }
}
