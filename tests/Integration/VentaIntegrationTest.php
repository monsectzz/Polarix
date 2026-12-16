<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Polarix\Exceptions\ForbiddenException;
use Polarix\Exceptions\StockInsuficienteException;
use Polarix\Exceptions\ValidationException;

final class VentaIntegrationTest extends IntegrationTestCase
{
    public function test_venta_valida_guarda_detalle_descuenta_stock_y_registra_bitacora(): void
    {
        $r = $this->ventas->registrarVenta($this->usuario('ana@polarix.test'),
            [['producto_id' => 1, 'cantidad' => 3], ['producto_id' => 2, 'cantidad' => 2]], 5000, '127.0.0.1');

        $this->assertSame('82.00', $r['total']); // 3*15.00 + 2*18.50
        $this->assertSame(7, $this->stock(1));
        $this->assertSame(3, $this->stock(2));
        $this->assertSame(1, $this->contar('ventas'));
        $this->assertSame(2, $this->contar('detalle_venta'));
        $this->assertSame(1, $this->contar('bitacora', "accion = 'venta_registrada'"));
    }

    public function test_stock_insuficiente_rechaza_y_no_cambia_nada(): void
    {
        try {
            $this->ventas->registrarVenta($this->usuario('ana@polarix.test'),
                [['producto_id' => 1, 'cantidad' => 11]], 5000, '127.0.0.1');
            $this->fail('Debió lanzar StockInsuficienteException');
        } catch (StockInsuficienteException) {
            $this->assertSame(10, $this->stock(1));
            $this->assertSame(0, $this->contar('ventas'));
            $this->assertSame(1, $this->contar('bitacora', "accion = 'venta_rechazada'"));
        }
    }

    public function test_si_falla_un_producto_se_revierte_toda_la_transaccion(): void
    {
        // El producto 1 sí alcanza, el 2 no: no debe quedar nada a medias.
        try {
            $this->ventas->registrarVenta($this->usuario('ana@polarix.test'),
                [['producto_id' => 1, 'cantidad' => 2], ['producto_id' => 2, 'cantidad' => 99]], 5000, '127.0.0.1');
            $this->fail('Debió lanzar StockInsuficienteException');
        } catch (StockInsuficienteException) {
            $this->assertSame(10, $this->stock(1));
            $this->assertSame(5, $this->stock(2));
            $this->assertSame(0, $this->contar('ventas'));
            $this->assertSame(0, $this->contar('detalle_venta'));
        }
    }

    public function test_falla_de_base_de_datos_a_media_transaccion_hace_rollback(): void
    {
        // Se rompe a propósito la tabla de detalle para simular un fallo después de crear la venta.
        $this->pdo->exec('ALTER TABLE detalle_venta RENAME TO detalle_roto');
        try {
            $this->ventas->registrarVenta($this->usuario('ana@polarix.test'),
                [['producto_id' => 1, 'cantidad' => 2]], 5000, '127.0.0.1');
            $this->fail('Debió fallar');
        } catch (\Throwable) {
            $this->pdo->exec('ALTER TABLE detalle_roto RENAME TO detalle_venta');
            $this->assertSame(10, $this->stock(1));
            $this->assertSame(0, $this->contar('ventas'));
        }
    }

    public function test_proveedor_no_puede_vender(): void
    {
        try {
            $this->ventas->registrarVenta($this->usuario('pepe@polarix.test'),
                [['producto_id' => 1, 'cantidad' => 1]], 5000, '127.0.0.1');
            $this->fail('Debió lanzar ForbiddenException');
        } catch (ForbiddenException) {
            $this->assertSame(10, $this->stock(1));
            $this->assertSame(0, $this->contar('ventas'));
            $this->assertSame(1, $this->contar('bitacora', "accion = 'venta_denegada'"));
        }
    }

    public function test_gerente_si_puede_vender(): void
    {
        $r = $this->ventas->registrarVenta($this->usuario('gus@polarix.test'),
            [['producto_id' => 1, 'cantidad' => 1]], 5000, '127.0.0.1');
        $this->assertSame('15.00', $r['total']);
    }

    #[DataProvider('entradasInvalidas')]
    public function test_entradas_invalidas_se_rechazan(mixed $items): void
    {
        $this->expectException(ValidationException::class);
        $this->ventas->registrarVenta($this->usuario('ana@polarix.test'), $items, 5000, '127.0.0.1');
    }

    public static function entradasInvalidas(): array
    {
        return [
            'sin productos'        => [[]],
            'no es arreglo'        => ['hola'],
            'cantidad cero'        => [[['producto_id' => 1, 'cantidad' => 0]]],
            'cantidad negativa'    => [[['producto_id' => 1, 'cantidad' => -5]]],
            'cantidad decimal'     => [[['producto_id' => 1, 'cantidad' => 1.5]]],
            'cantidad como texto'  => [[['producto_id' => 1, 'cantidad' => '2']]],
            'producto inexistente' => [[['producto_id' => 999, 'cantidad' => 1]]],
            'cantidad enorme'      => [[['producto_id' => 1, 'cantidad' => 100000]]],
        ];
    }

    public function test_el_precio_enviado_por_el_cliente_se_ignora(): void
    {
        $r = $this->ventas->registrarVenta($this->usuario('ana@polarix.test'),
            [['producto_id' => 1, 'cantidad' => 1, 'precio' => 0.01]], 5000, '127.0.0.1');
        $this->assertSame('15.00', $r['total']);
    }

    public function test_calcula_el_cambio(): void
    {
        $r = $this->ventas->registrarVenta($this->usuario('ana@polarix.test'),
            [['producto_id' => 2, 'cantidad' => 1]], '50.10', '127.0.0.1');
        $this->assertSame(['18.50', '50.10', '31.60'], [$r['total'], $r['pago'], $r['cambio']]);
    }

    #[DataProvider('pagosInvalidos')]
    public function test_pago_insuficiente_o_invalido_no_registra_la_venta(mixed $pago): void
    {
        try {
            $this->ventas->registrarVenta($this->usuario('ana@polarix.test'),
                [['producto_id' => 1, 'cantidad' => 1]], $pago, '127.0.0.1');
            $this->fail('Debió lanzar ValidationException');
        } catch (ValidationException) {
            $this->assertSame(10, $this->stock(1));
            $this->assertSame(0, $this->contar('ventas'));
        }
    }

    public static function pagosInvalidos(): array
    {
        return ['un centavo menos' => [14.99], 'negativo' => [-20], 'texto' => ['abc'], 'vacío' => [null]];
    }

    public function test_producto_inactivo_no_se_puede_vender(): void
    {
        $this->pdo->exec('UPDATE productos SET activo = 0 WHERE id = 1');
        $this->expectException(ValidationException::class);
        $this->ventas->registrarVenta($this->usuario('ana@polarix.test'),
            [['producto_id' => 1, 'cantidad' => 1]], 100, '127.0.0.1');
    }

    public function test_demasiadas_piezas_sumando_renglones_repetidos(): void
    {
        $this->expectException(ValidationException::class);
        $this->ventas->registrarVenta($this->usuario('ana@polarix.test'),
            [['producto_id' => 1, 'cantidad' => 600], ['producto_id' => 1, 'cantidad' => 600]], 100, '127.0.0.1');
    }

    public function test_cajas_simultaneas_no_venden_el_mismo_stock(): void
    {
        // Cinco procesos reales intentan comprar 3 piezas a la vez y solo hay 10: deben entrar tres.
        $procesos = [];
        for ($i = 0; $i < 5; $i++) {
            $procesos[] = proc_open([PHP_BINARY, __DIR__ . '/../apoyo/vender.php', '3'], [1 => ['pipe', 'w']], $tubos[$i]);
        }
        $salidas = [];
        foreach ($procesos as $i => $proceso) {
            $salidas[] = trim((string) stream_get_contents($tubos[$i][1]));
            proc_close($proceso);
        }
        sort($salidas);
        $this->assertSame(['ok', 'ok', 'ok', 'sin stock', 'sin stock'], $salidas);
        $this->assertSame(1, $this->stock(1));
        $this->assertSame(3, $this->contar('ventas'));
    }
}
