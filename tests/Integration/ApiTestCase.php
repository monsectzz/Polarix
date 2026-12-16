<?php
declare(strict_types=1);

namespace Tests\Integration;

use Polarix\Aplicacion;
use Polarix\Http\Peticion;
use Polarix\Http\Respuesta;
use Tests\apoyo\SesionMemoria;

/** Prueba la aplicación completa (ruta, sesión, CSRF, rol, servicio y MySQL) sin levantar un servidor. */
abstract class ApiTestCase extends IntegrationTestCase
{
    protected SesionMemoria $sesion;
    protected Aplicacion $app;
    protected int $ahora = 1_800_000_000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sesion = new SesionMemoria();
        $this->app = new Aplicacion($this->pdo, $this->sesion, fn (): int => $this->ahora);
    }

    protected function entrar(string $quien): void
    {
        $claves = ['ana' => 'Secreta#123', 'gus' => 'Gerente#123', 'pepe' => 'Proveedor#123'];
        $r = $this->enviar('POST', '/api/login', ['email' => "$quien@polarix.test", 'password' => $claves[$quien]]);
        $this->assertSame(200, $r->estado);
    }

    protected function enviar(string $metodo, string $ruta, array $cuerpo = [], array $query = [], ?string $csrf = null): Respuesta
    {
        return $this->app->manejar(new Peticion($metodo, $ruta, $query, $cuerpo, '127.0.0.1',
            $csrf ?? (string) $this->sesion->obtener('csrf')));
    }

    /** Envía y exige el código esperado; devuelve los datos. */
    protected function espera(int $estado, string $metodo, string $ruta, array $cuerpo = [], array $query = []): array
    {
        $r = $this->enviar($metodo, $ruta, $cuerpo, $query);
        $this->assertSame($estado, $r->estado, "$metodo $ruta: " . json_encode($r->datos, JSON_UNESCAPED_UNICODE));
        return $r->datos;
    }

    protected function vender(int $cantidad = 1): int
    {
        return $this->espera(201, 'POST', '/api/ventas',
            ['items' => [['producto_id' => 1, 'cantidad' => $cantidad]], 'pago' => 500])['venta_id'];
    }
}
