<?php
declare(strict_types=1);

namespace Polarix\Services;

use PDO;
use Polarix\Dinero;
use Polarix\Exceptions\AppException;
use Polarix\Exceptions\ForbiddenException;
use Polarix\Exceptions\StockInsuficienteException;
use Polarix\Exceptions\ValidationException;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\ProductoRepository;
use Polarix\Repositories\VentaRepository;
use Throwable;

final class VentaService
{
    private const ROLES_PERMITIDOS = ['empleado', 'gerente'];
    private const MAX_CANTIDAD = 1000;

    public function __construct(
        private PDO $pdo,
        private ProductoRepository $productos,
        private VentaRepository $ventas,
        private BitacoraRepository $bitacora,
    ) {}

    /**
     * @param array{id:int,rol:string} $usuario  Usuario autenticado (viene de la sesión, no del cliente)
     * @param mixed $items  [['producto_id'=>int,'cantidad'=>int], ...]
     * @param mixed $pago  Efectivo recibido
     * @return array{venta_id:int,total:string,pago:string,cambio:string}
     */
    public function registrarVenta(array $usuario, mixed $items, mixed $pago, string $ip): array
    {
        if (!in_array($usuario['rol'], self::ROLES_PERMITIDOS, true)) {
            $this->bitacora->registrar($usuario['id'], 'venta_denegada', 'Rol sin permiso: ' . $usuario['rol'], $ip);
            throw new ForbiddenException('Tu rol no puede registrar ventas.');
        }

        $lineas = $this->validarItems($items);
        $pagoCentavos = Dinero::aCentavos($pago);
        if ($pagoCentavos === null) {
            throw new ValidationException('Escribe una cantidad válida de pago recibido.');
        }

        $this->pdo->beginTransaction();
        try {
            $detalles = [];
            $totalCentavos = 0;

            foreach ($lineas as $productoId => $cantidad) {
                $p = $this->productos->buscarParaActualizar($productoId);
                if ($p === null || !(int) $p['activo']) {
                    throw new ValidationException("El producto $productoId no existe o ya no está a la venta.");
                }
                if ((int) $p['stock'] < $cantidad) {
                    throw new StockInsuficienteException(
                        "No hay suficientes existencias de {$p['nombre']} (quedan {$p['stock']})."
                    );
                }
                // El precio SIEMPRE sale de la base de datos, nunca del cliente.
                $precioCent = Dinero::desdeDecimal($p['precio']);
                $subCent = $precioCent * $cantidad;
                $totalCentavos += $subCent;
                $detalles[] = [$productoId, $cantidad, $precioCent, $subCent];
            }

            if ($pagoCentavos < $totalCentavos) {
                throw new ValidationException('El pago no cubre el total de $' . Dinero::formato($totalCentavos) . '.');
            }

            $ventaId = $this->ventas->crear($usuario['id'], Dinero::formato($totalCentavos),
                Dinero::formato($pagoCentavos), Dinero::formato($pagoCentavos - $totalCentavos));
            foreach ($detalles as [$productoId, $cantidad, $precioCent, $subCent]) {
                $this->ventas->agregarDetalle($ventaId, $productoId, $cantidad, Dinero::formato($precioCent), Dinero::formato($subCent));
                $this->productos->descontarStock($productoId, $cantidad);
            }
            $this->bitacora->registrar($usuario['id'], 'venta_registrada',
                "Venta $ventaId por $" . Dinero::formato($totalCentavos), $ip);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof AppException) {
                // El rechazo se registra fuera de la transacción ya revertida.
                $this->bitacora->registrar($usuario['id'], 'venta_rechazada', $e->getMessage(), $ip);
            }
            throw $e;
        }

        return [
            'venta_id' => $ventaId,
            'total'    => Dinero::formato($totalCentavos),
            'pago'     => Dinero::formato($pagoCentavos),
            'cambio'   => Dinero::formato($pagoCentavos - $totalCentavos),
        ];
    }

    /** @return array<int,int> producto_id => cantidad (duplicados sumados, ordenado para evitar deadlocks) */
    private function validarItems(mixed $items): array
    {
        if (!is_array($items) || $items === [] || count($items) > 50) {
            throw new ValidationException('La venta debe incluir entre 1 y 50 productos.');
        }
        $lineas = [];
        foreach ($items as $item) {
            $id = is_array($item) ? ($item['producto_id'] ?? null) : null;
            $cant = is_array($item) ? ($item['cantidad'] ?? null) : null;
            if (!is_int($id) || $id < 1 || !is_int($cant) || $cant < 1 || $cant > self::MAX_CANTIDAD) {
                throw new ValidationException('Cada producto necesita un id válido y una cantidad entera entre 1 y ' . self::MAX_CANTIDAD . '.');
            }
            $lineas[$id] = ($lineas[$id] ?? 0) + $cant;
            if ($lineas[$id] > self::MAX_CANTIDAD) {
                throw new ValidationException('La cantidad por producto no puede superar ' . self::MAX_CANTIDAD . '.');
            }
        }
        ksort($lineas);
        return $lineas;
    }
}
