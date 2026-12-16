<?php
declare(strict_types=1);

namespace Polarix\Services;

use Polarix\Dinero;
use Polarix\Exceptions\NoEncontradoException;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\ProductoRepository;
use Polarix\Validador;

final class ProductoService
{
    public function __construct(private ProductoRepository $productos, private BitacoraRepository $bitacora) {}

    /** @return array{producto_id:int} */
    public function crear(array $usuario, array $datos, string $ip): array
    {
        $v = new Validador($datos);
        $nombre = $v->texto('nombre', 'El nombre', 100);
        $id = $this->productos->crear(
            $nombre,
            $v->texto('categoria', 'La categoría', 80),
            Dinero::formato($v->dinero('precio', 'El precio', 1)),
            $v->entero('stock', 'La existencia', 0, 100000),
            $v->entero('stock_minimo', 'El nivel mínimo', 0, 100000),
        );
        $this->bitacora->registrar($usuario['id'], 'producto_creado', "Producto $id: $nombre", $ip);
        return ['producto_id' => $id];
    }

    /** El stock no se edita aquí: solo cambia con ventas y entradas, para conservar la trazabilidad. */
    public function actualizar(array $usuario, int $id, array $datos, string $ip): array
    {
        if (!$this->productos->existe($id)) {
            throw new NoEncontradoException('El producto no existe.');
        }
        $v = new Validador($datos);
        $nombre = $v->texto('nombre', 'El nombre', 100);
        $precio = Dinero::formato($v->dinero('precio', 'El precio', 1));
        $activo = $v->booleano('activo', 'El estado');
        $this->productos->actualizar($id, $nombre, $v->texto('categoria', 'La categoría', 80), $precio,
            $v->entero('stock_minimo', 'El nivel mínimo', 0, 100000), $activo);
        $this->bitacora->registrar($usuario['id'], 'producto_actualizado',
            "Producto $id: $nombre, precio $$precio, " . ($activo ? 'activo' : 'inactivo'), $ip);
        return ['producto_id' => $id];
    }
}
