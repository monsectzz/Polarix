<?php
declare(strict_types=1);

namespace Tests\Integration;

use Polarix\Exceptions\ValidationException;
use Polarix\Instalador;
use RuntimeException;

final class InstaladorTest extends IntegrationTestCase
{
    private Instalador $instalador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->instalador = new Instalador($this->pdo);
    }

    protected function tearDown(): void
    {
        putenv('APP_ENV');
    }

    public function test_se_puede_repetir_sin_duplicar_ni_cambiar_nada(): void
    {
        $this->pdo->exec('DELETE FROM productos');
        for ($i = 0; $i < 2; $i++) {
            $this->instalador->catalogo();
            $this->instalador->usuariosDemo();
        }
        $this->assertSame(4, $this->contar('productos'));
        $this->assertSame(1, $this->contar('proveedores'));
        $this->assertSame(6, $this->contar('usuarios'));
        $this->assertFalse($this->instalador->usuario('Otra', ' ANA@polarix.test', 'ClaveLarga#1', 'gerente'));
        $this->assertSame('empleado', $this->usuario('ana@polarix.test')['rol']);
    }

    public function test_las_cuentas_demo_estan_bloqueadas_en_produccion(): void
    {
        putenv('APP_ENV=produccion');
        $this->expectException(RuntimeException::class);
        $this->instalador->usuariosDemo();
    }

    public function test_no_acepta_una_clave_debil_para_el_gerente(): void
    {
        $this->expectException(ValidationException::class);
        $this->instalador->usuario('Gerente', 'nuevo@polarix.test', '123', 'gerente');
    }
}
