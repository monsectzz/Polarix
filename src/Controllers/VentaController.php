<?php
declare(strict_types=1);

namespace Polarix\Controllers;

use Polarix\Http\Peticion;
use Polarix\Services\ReporteService;
use Polarix\Services\VentaService;

final class VentaController
{
    public function __construct(private VentaService $ventas, private ReporteService $reportes) {}

    public function crear(Peticion $p, array $usuario): array
    {
        return $this->ventas->registrarVenta($usuario, $p->cuerpo['items'] ?? null, $p->cuerpo['pago'] ?? null, $p->ip);
    }

    public function listar(Peticion $p): array
    {
        return $this->reportes->ventas($p->query, date('Y-m-d'));
    }

    public function panel(): array
    {
        return $this->reportes->panel(date('Y-m-d'));
    }

    public function registrarCliente(Peticion $p, array $usuario): array
    {
        return $this->reportes->registrarCliente($usuario, $p->cuerpo, $p->ip);
    }

    public function clientes(Peticion $p): array
    {
        return $this->reportes->clientes($p->query, date('Y-m-d'));
    }
}
