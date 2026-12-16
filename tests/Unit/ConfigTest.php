<?php
declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PHPUnit\Framework\TestCase;
use Polarix\Config;
use Polarix\Database;
use RuntimeException;

final class ConfigTest extends TestCase
{
    protected function tearDown(): void
    {
        foreach (['PX_A', 'PX_B', 'PX_C', 'PX_D', 'APP_ENV'] as $clave) {
            putenv($clave);
        }
    }

    public function test_lee_el_archivo_sin_pisar_el_entorno(): void
    {
        $archivo = (string) tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($archivo, "# comentario\nPX_A=uno   # nota\nPX_B=\"con # y espacio \"\nPX_C=archivo\nPX_D=\nbasura\n");
        putenv('PX_C=entorno');
        Config::cargarArchivo($archivo);
        unlink($archivo);
        $this->assertSame(['uno', 'con # y espacio ', 'entorno', 'defecto'],
            [Config::requerida('PX_A'), Config::requerida('PX_B'), Config::requerida('PX_C'), Config::opcional('PX_D', 'defecto')]);
        Config::cargarArchivo('/no/existe');
    }

    public function test_avisa_si_falta_una_variable(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('PX_A');
        Config::requerida('PX_A');
    }

    public function test_detecta_produccion(): void
    {
        $this->assertFalse(Config::esProduccion());
        putenv('APP_ENV=produccion');
        $this->assertTrue(Config::esProduccion());
    }

    public function test_con_certificado_exige_tls_verificado(): void
    {
        $this->assertArrayNotHasKey(PDO::MYSQL_ATTR_SSL_CA, Database::opciones(''));
        $o = Database::opciones('/ca.pem');
        $this->assertSame(['/ca.pem', true], [$o[PDO::MYSQL_ATTR_SSL_CA], $o[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT]]);
    }
}
