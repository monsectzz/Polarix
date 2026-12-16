<?php
declare(strict_types=1);

namespace Polarix\Services;

use PDO;
use Polarix\Dinero;
use Polarix\Exceptions\ValidationException;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\CorteRepository;
use Polarix\Validador;

/**
 * Corte de caja. Incluye todas las ventas sin corte hasta la fecha elegida, así una venta
 * hecha después del corte del día entra en el siguiente y ninguna queda sin cuadrar.
 */
final class CorteService
{
    public function __construct(private PDO $pdo, private CorteRepository $cortes, private BitacoraRepository $bitacora) {}

    /** @return array{fecha:string,num_ventas:int,total:string} */
    public function previsualizar(array $query, string $hoy): array
    {
        $fecha = $this->fecha($query, $hoy);
        $ventas = $this->cortes->ventasPendientes($fecha);
        return ['fecha' => $fecha, 'num_ventas' => count($ventas), 'total' => Dinero::formato(self::sumar($ventas))];
    }

    public function registrar(array $usuario, array $datos, string $hoy, string $ip): array
    {
        $v = new Validador($datos);
        $fecha = $this->fecha($datos, $hoy);
        $efectivo = $v->dinero('efectivo_contado', 'El efectivo contado');
        $observaciones = $v->texto('observaciones', 'Las observaciones', 1000, false);

        return Transaccion::ejecutar($this->pdo, function () use ($usuario, $fecha, $efectivo, $observaciones, $ip): array {
            $ventas = $this->cortes->ventasPendientes($fecha, true);
            $total = self::sumar($ventas);
            $diferencia = Dinero::formato($efectivo - $total);
            $id = $this->cortes->crear($usuario['id'], $fecha, count($ventas), Dinero::formato($total),
                Dinero::formato($efectivo), $diferencia, $observaciones);
            $this->cortes->asignarVentas($id, array_map('intval', array_column($ventas, 'id')));
            $this->bitacora->registrar($usuario['id'], 'corte_registrado', "Corte $id del $fecha, diferencia $$diferencia", $ip);
            return [
                'corte_id'     => $id,
                'num_ventas'   => count($ventas),
                'total_ventas' => Dinero::formato($total),
                'diferencia'   => $diferencia,
            ];
        });
    }

    private function fecha(array $datos, string $hoy): string
    {
        $fecha = (new Validador($datos))->fecha('fecha', $hoy);
        if ($fecha > $hoy) {
            throw new ValidationException('No se puede hacer el corte de una fecha futura.');
        }
        return $fecha;
    }

    private static function sumar(array $ventas): int
    {
        return array_sum(array_map(static fn (array $v): int => Dinero::desdeDecimal($v['total']), $ventas));
    }
}
