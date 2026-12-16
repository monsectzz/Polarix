<?php
declare(strict_types=1);

namespace Tests\Integration;

/** US-05: proveedores y reabastecimiento. */
final class AbastecimientoApiTest extends ApiTestCase
{
    private int $proveedor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->entrar('gus');
        $this->proveedor = $this->espera(201, 'POST', '/api/proveedores',
            ['nombre' => 'Frutas del Valle', 'telefono' => '449 123 4567', 'email' => ''])['proveedor_id'];
    }

    private function solicitar(int $cantidad = 12): int
    {
        return $this->espera(201, 'POST', '/api/solicitudes',
            ['proveedor_id' => $this->proveedor, 'producto_id' => 1, 'cantidad' => $cantidad, 'observaciones' => 'Urgente'])['solicitud_id'];
    }

    public function test_proveedor_invalido_se_rechaza(): void
    {
        $this->espera(422, 'POST', '/api/proveedores', ['nombre' => 'X', 'telefono' => 'llámame']);
        $this->espera(422, 'POST', '/api/proveedores', ['nombre' => 'X', 'telefono' => '4491234567', 'email' => 'no-es-correo']);
        $this->assertCount(1, $this->espera(200, 'GET', '/api/proveedores')['proveedores']);
    }

    public function test_recibir_aumenta_el_stock_una_sola_vez(): void
    {
        $id = $this->solicitar();
        $this->assertSame('pendiente', $this->espera(200, 'GET', '/api/solicitudes')['solicitudes'][0]['estado']);
        $this->assertSame(10, $this->stock(1));

        $this->espera(200, 'POST', "/api/solicitudes/$id/recibir", ['observaciones' => 'Completo']);
        $this->assertSame(22, $this->stock(1));
        $this->espera(409, 'POST', "/api/solicitudes/$id/recibir");
        $this->assertSame(22, $this->stock(1));
        $this->assertSame(1, $this->contar('entradas_producto'));
    }

    public function test_solicitud_cancelada_no_se_puede_recibir(): void
    {
        $id = $this->solicitar();
        $this->espera(200, 'POST', "/api/solicitudes/$id/cancelar");
        $this->espera(409, 'POST', "/api/solicitudes/$id/recibir");
        $this->assertSame(10, $this->stock(1));
    }

    public function test_solicitudes_invalidas(): void
    {
        $base = ['proveedor_id' => $this->proveedor, 'producto_id' => 1, 'cantidad' => 5];
        $this->espera(422, 'POST', '/api/solicitudes', ['cantidad' => 0] + $base);
        $this->espera(422, 'POST', '/api/solicitudes', ['producto_id' => 999] + $base);
        $this->espera(404, 'POST', '/api/solicitudes/999/recibir');
        $this->assertSame(0, $this->contar('solicitudes_proveedor'));
    }
}
