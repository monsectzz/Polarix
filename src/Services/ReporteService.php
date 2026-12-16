<?php
declare(strict_types=1);

namespace Polarix\Services;

use Polarix\Exceptions\ValidationException;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\ClienteRepository;
use Polarix\Repositories\ProductoRepository;
use Polarix\Repositories\SolicitudRepository;
use Polarix\Repositories\VentaRepository;
use Polarix\Validador;

/** Clientes atendidos, consulta de ventas y resumen del día. */
final class ReporteService
{
    public function __construct(
        private VentaRepository $ventas,
        private ClienteRepository $clientes,
        private ProductoRepository $productos,
        private SolicitudRepository $solicitudes,
        private BitacoraRepository $bitacora,
    ) {}

    public function panel(string $hoy): array
    {
        $bajos = array_values(array_filter($this->productos->inventario(), static fn (array $p): bool => (bool) $p['bajo_minimo']));
        return [
            'fecha'                  => $hoy,
            'ventas_hoy'             => $this->ventas->resumen($hoy, $hoy),
            'clientes_hoy'           => $this->clientes->contar($hoy, $hoy),
            'solicitudes_pendientes' => $this->solicitudes->contarPendientes(),
            'bajo_minimo'            => $bajos,
        ];
    }

    public function ventas(array $query, string $hoy): array
    {
        [$desde, $hasta] = (new Validador($query))->periodo($hoy);
        return ['resumen' => $this->ventas->resumen($desde, $hasta), 'ventas' => $this->ventas->entre($desde, $hasta)];
    }

    public function clientes(array $query, string $hoy): array
    {
        [$desde, $hasta] = (new Validador($query))->periodo($hoy);
        return ['total' => $this->clientes->contar($desde, $hasta), 'clientes' => $this->clientes->entre($desde, $hasta)];
    }

    public function registrarCliente(array $usuario, array $datos, string $ip): array
    {
        $ventaId = (new Validador($datos))->entero('venta_id', 'El folio de venta', 1, PHP_INT_MAX);
        if (!$this->ventas->existe($ventaId)) {
            throw new ValidationException("La venta $ventaId no existe.");
        }
        $id = $this->clientes->registrar($ventaId, $usuario['id']);
        $this->bitacora->registrar($usuario['id'], 'cliente_contabilizado', "Venta $ventaId", $ip);
        return ['registro_id' => $id];
    }
}
