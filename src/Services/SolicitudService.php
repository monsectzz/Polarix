<?php
declare(strict_types=1);

namespace Polarix\Services;

use PDO;
use Polarix\Exceptions\ConflictoException;
use Polarix\Exceptions\NoEncontradoException;
use Polarix\Exceptions\ValidationException;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\ProductoRepository;
use Polarix\Repositories\ProveedorRepository;
use Polarix\Repositories\SolicitudRepository;
use Polarix\Validador;

/** Proveedores y reabastecimiento. */
final class SolicitudService
{
    public function __construct(
        private PDO $pdo,
        private SolicitudRepository $solicitudes,
        private ProveedorRepository $proveedores,
        private ProductoRepository $productos,
        private BitacoraRepository $bitacora,
    ) {}

    public function crearProveedor(array $usuario, array $datos, string $ip): array
    {
        $v = new Validador($datos);
        $telefono = $v->texto('telefono', 'El teléfono', 25);
        if (!preg_match('/^[0-9 +()-]{7,25}$/D', $telefono)) {
            throw new ValidationException('El teléfono no es válido.');
        }
        $id = $this->proveedores->crear($v->texto('nombre', 'El nombre', 120), $telefono, $v->email('email', false));
        $this->bitacora->registrar($usuario['id'], 'proveedor_creado', "Proveedor $id", $ip);
        return ['proveedor_id' => $id];
    }

    public function crear(array $usuario, array $datos, string $ip): array
    {
        $v = new Validador($datos);
        $proveedorId = $v->entero('proveedor_id', 'El proveedor', 1, PHP_INT_MAX);
        $productoId = $v->entero('producto_id', 'El producto', 1, PHP_INT_MAX);
        $cantidad = $v->entero('cantidad', 'La cantidad', 1, 10000);
        if (!$this->proveedores->existe($proveedorId) || !$this->productos->existe($productoId)) {
            throw new ValidationException('El proveedor o el producto no existe.');
        }
        $id = $this->solicitudes->crear($proveedorId, $productoId, $usuario['id'], $cantidad,
            $v->texto('observaciones', 'Las observaciones', 1000, false));
        $this->bitacora->registrar($usuario['id'], 'solicitud_creada', "Solicitud $id por $cantidad piezas", $ip);
        return ['solicitud_id' => $id];
    }

    /** Recibe la mercancía: cambia el estado, registra la entrada y sube el stock en una sola transacción. */
    public function recibir(array $usuario, int $id, array $datos, string $ip): array
    {
        $observaciones = (new Validador($datos))->texto('observaciones', 'Las observaciones', 1000, false);
        return Transaccion::ejecutar($this->pdo, function () use ($usuario, $id, $observaciones, $ip): array {
            $s = $this->pendiente($id);
            $this->solicitudes->cambiarEstado($id, 'recibida');
            $this->solicitudes->registrarEntrada($id, (int) $s['producto_id'], $usuario['id'], (int) $s['cantidad'], $observaciones);
            $this->productos->aumentarStock((int) $s['producto_id'], (int) $s['cantidad']);
            $this->bitacora->registrar($usuario['id'], 'entrada_registrada', "Solicitud $id: +{$s['cantidad']} piezas", $ip);
            return ['solicitud_id' => $id, 'estado' => 'recibida'];
        });
    }

    public function cancelar(array $usuario, int $id, string $ip): array
    {
        return Transaccion::ejecutar($this->pdo, function () use ($usuario, $id, $ip): array {
            $this->pendiente($id);
            $this->solicitudes->cambiarEstado($id, 'cancelada');
            $this->bitacora->registrar($usuario['id'], 'solicitud_cancelada', "Solicitud $id", $ip);
            return ['solicitud_id' => $id, 'estado' => 'cancelada'];
        });
    }

    private function pendiente(int $id): array
    {
        $s = $this->solicitudes->buscarParaActualizar($id)
            ?? throw new NoEncontradoException('La solicitud no existe.');
        if ($s['estado'] !== 'pendiente') {
            throw new ConflictoException("La solicitud ya está {$s['estado']}.");
        }
        return $s;
    }
}
