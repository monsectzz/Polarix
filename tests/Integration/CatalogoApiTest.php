<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

/** US-02 (productos) y US-04 (inventario). */
final class CatalogoApiTest extends ApiTestCase
{
    private const NUEVO = ['nombre' => 'Limón', 'categoria' => 'Agua', 'precio' => '15.50', 'stock' => 20, 'stock_minimo' => 5];

    protected function setUp(): void
    {
        parent::setUp();
        $this->entrar('gus');
    }

    public function test_gerente_crea_un_producto(): void
    {
        $id = $this->espera(201, 'POST', '/api/productos', self::NUEVO)['producto_id'];
        $p = array_column($this->espera(200, 'GET', '/api/inventario')['productos'], null, 'id')[$id];
        $this->assertSame(['Limón', '15.50', 20], [$p['nombre'], $p['precio'], (int) $p['stock']]);
        $this->assertSame(1, $this->contar('bitacora', "accion = 'producto_creado'"));
    }

    #[DataProvider('invalidos')]
    public function test_rechaza_datos_invalidos(array $cambio): void
    {
        $this->espera(422, 'POST', '/api/productos', array_merge(self::NUEVO, $cambio));
        $this->assertSame(2, $this->contar('productos'));
    }

    public static function invalidos(): array
    {
        return [
            'precio negativo'   => [['precio' => -5]],
            'precio cero'       => [['precio' => 0]],
            'precio con letras' => [['precio' => '1e3']],
            'stock negativo'    => [['stock' => -1]],
            'mínimo negativo'   => [['stock_minimo' => -1]],
            'sin nombre'        => [['nombre' => '  ']],
            'nombre larguísimo' => [['nombre' => str_repeat('a', 101)]],
        ];
    }

    public function test_nombre_repetido_da_conflicto_sin_mostrar_sql(): void
    {
        $r = $this->espera(409, 'POST', '/api/productos', array_merge(self::NUEVO, ['nombre' => 'Fresa']));
        $this->assertStringNotContainsString('SQL', $r['error']);
    }

    public function test_producto_desactivado_sale_de_la_lista_de_venta(): void
    {
        $this->espera(200, 'PUT', '/api/productos/1',
            ['nombre' => 'Fresa', 'categoria' => 'Agua', 'precio' => 16, 'stock_minimo' => 2, 'activo' => false]);
        $this->assertSame(['Mango con chile'], array_column($this->espera(200, 'GET', '/api/productos')['productos'], 'nombre'));
        $this->assertSame(10, $this->stock(1), 'Editar el producto no debe cambiar la existencia');
    }

    public function test_actualizar_producto_inexistente(): void
    {
        $this->espera(404, 'PUT', '/api/productos/999', self::NUEVO);
    }

    public function test_inventario_marca_lo_que_esta_en_el_minimo_o_debajo(): void
    {
        $marcas = array_column($this->espera(200, 'GET', '/api/inventario')['productos'], 'bajo_minimo', 'nombre');
        $this->assertSame([0, 1], [(int) $marcas['Fresa'], (int) $marcas['Mango con chile']]);
        $this->assertSame(['Mango con chile'], array_column($this->espera(200, 'GET', '/api/panel')['bajo_minimo'], 'nombre'));
    }
}
