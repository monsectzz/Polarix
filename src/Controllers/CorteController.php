<?php
declare(strict_types=1);

namespace Polarix\Controllers;

use Polarix\Http\Peticion;
use Polarix\Repositories\CorteRepository;
use Polarix\Services\CorteService;

final class CorteController
{
    public function __construct(private CorteService $servicio, private CorteRepository $cortes) {}

    public function historial(): array
    {
        return ['cortes' => $this->cortes->historial()];
    }

    public function pendiente(Peticion $p): array
    {
        return $this->servicio->previsualizar($p->query, date('Y-m-d'));
    }

    public function crear(Peticion $p, array $usuario): array
    {
        return $this->servicio->registrar($usuario, $p->cuerpo, date('Y-m-d'), $p->ip);
    }
}
