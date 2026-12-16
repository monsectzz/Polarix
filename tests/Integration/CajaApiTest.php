<?php
declare(strict_types=1);

namespace Tests\Integration;

/** US-06 (corte de caja), CU-13 y CU-14 (clientes atendidos) y consulta de ventas. */
final class CajaApiTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->entrar('gus');
    }

    public function test_corte_calcula_diferencia_y_enlaza_las_ventas(): void
    {
        $this->vender(2);
        $this->vender(1);
        $this->assertSame(['fecha' => date('Y-m-d'), 'num_ventas' => 2, 'total' => '45.00'],
            $this->espera(200, 'GET', '/api/cortes/pendiente'));

        $c = $this->espera(201, 'POST', '/api/cortes', ['efectivo_contado' => '40.50', 'observaciones' => 'Faltó cambio']);
        $this->assertSame([2, '45.00', '-4.50'], [$c['num_ventas'], $c['total_ventas'], $c['diferencia']]);
        $this->assertSame(2, $this->contar('ventas', "corte_id = {$c['corte_id']}"));
        $this->assertSame('Gus', $this->espera(200, 'GET', '/api/cortes')['cortes'][0]['responsable']);
    }

    public function test_solo_un_corte_por_fecha(): void
    {
        $this->espera(201, 'POST', '/api/cortes', ['efectivo_contado' => 0]);
        $this->vender();
        $this->espera(409, 'POST', '/api/cortes', ['efectivo_contado' => 15]);
        $this->assertSame(1, $this->contar('cortes_caja'));
        $this->assertSame(1, $this->contar('ventas', 'corte_id IS NULL'), 'La venta debe seguir pendiente');
    }

    public function test_una_venta_posterior_al_corte_entra_en_el_siguiente(): void
    {
        $ayer = date('Y-m-d', strtotime('-1 day'));
        $this->vender();
        $this->pdo->exec("UPDATE ventas SET creado_en = '$ayer 12:00:00'");
        $this->espera(201, 'POST', '/api/cortes', ['fecha' => $ayer, 'efectivo_contado' => 15]);
        $this->vender();
        $this->pdo->exec("UPDATE ventas SET creado_en = '$ayer 22:00:00' WHERE corte_id IS NULL");
        $this->assertSame(1, $this->espera(200, 'GET', '/api/cortes/pendiente')['num_ventas']);
    }

    public function test_corte_rechaza_fecha_futura_y_cantidades_invalidas(): void
    {
        $this->espera(422, 'POST', '/api/cortes', ['fecha' => '2999-01-01', 'efectivo_contado' => 0]);
        $this->espera(422, 'POST', '/api/cortes', ['fecha' => '2026-02-31', 'efectivo_contado' => 0]);
        foreach ([-1, 'abc', null] as $malo) {
            $this->espera(422, 'POST', '/api/cortes', ['efectivo_contado' => $malo]);
        }
        $this->assertSame(0, $this->contar('cortes_caja'));
    }

    public function test_cliente_se_cuenta_una_vez_por_venta(): void
    {
        $this->entrar('ana');
        $folio = $this->vender();
        $this->espera(201, 'POST', '/api/clientes', ['venta_id' => $folio]);
        $this->espera(409, 'POST', '/api/clientes', ['venta_id' => $folio]);
        $this->espera(422, 'POST', '/api/clientes', ['venta_id' => 999]);

        $hoy = $this->espera(200, 'GET', '/api/clientes');
        $this->assertSame(1, $hoy['total']);
        $this->assertSame('Ana', $hoy['clientes'][0]['empleado']);
        $this->assertSame(0, $this->espera(200, 'GET', '/api/clientes', [], ['desde' => '2020-01-01', 'hasta' => '2020-01-31'])['total']);
        $this->espera(422, 'GET', '/api/clientes', [], ['desde' => '2026-02-01', 'hasta' => '2026-01-01']);
    }

    public function test_panel_y_listado_de_ventas(): void
    {
        $this->vender(2);
        $panel = $this->espera(200, 'GET', '/api/panel');
        $this->assertSame(['num_ventas' => 1, 'total' => '30.00'], $panel['ventas_hoy']);
        $ventas = $this->espera(200, 'GET', '/api/ventas');
        $this->assertSame('470.00', $ventas['ventas'][0]['cambio']);
        $this->assertSame('30.00', $ventas['resumen']['total']);
    }
}
