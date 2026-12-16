<?php
declare(strict_types=1);

namespace Tests\Integration;

use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use Polarix\Aplicacion;
use Polarix\Http\Peticion;

final class SeguridadApiTest extends ApiTestCase
{
    public function test_salud_es_publica(): void
    {
        $this->assertSame(['estado' => 'ok'], $this->espera(200, 'GET', '/api/salud'));
    }

    public function test_login_regenera_la_sesion_y_entrega_token(): void
    {
        $this->entrar('ana');
        $this->assertSame(1, $this->sesion->regeneraciones);
        $s = $this->espera(200, 'GET', '/api/sesion');
        $this->assertSame('empleado', $s['usuario']['rol']);
        $this->assertSame(64, strlen($s['csrf']));
        $this->assertArrayNotHasKey('password_hash', $s['usuario']);
    }

    public function test_sin_sesion_no_hay_acceso(): void
    {
        $this->espera(401, 'GET', '/api/productos');
        $this->espera(401, 'POST', '/api/ventas');
    }

    public function test_cerrar_sesion_quita_el_acceso(): void
    {
        $this->entrar('ana');
        $this->espera(200, 'POST', '/api/logout');
        $this->espera(401, 'GET', '/api/productos');
    }

    public function test_sesion_expira_tras_30_minutos_sin_uso(): void
    {
        $this->entrar('ana');
        $this->espera(200, 'GET', '/api/productos');
        $this->ahora += 1800;
        $this->espera(200, 'GET', '/api/productos');
        $this->ahora += 1801;
        $this->assertStringContainsString('inactividad', $this->espera(401, 'GET', '/api/productos')['error']);
        $this->assertSame([], $this->sesion->datos);
    }

    public function test_token_csrf_faltante_o_falso_se_rechaza(): void
    {
        $this->entrar('ana');
        foreach (['', 'falso'] as $token) {
            $r = $this->enviar('POST', '/api/ventas', ['items' => [['producto_id' => 1, 'cantidad' => 1]], 'pago' => 100], [], $token);
            $this->assertSame(403, $r->estado);
        }
        $this->assertSame(0, $this->contar('ventas'));
    }

    public function test_usuario_desactivado_pierde_el_acceso_de_inmediato(): void
    {
        $this->entrar('ana');
        $this->pdo->exec("UPDATE usuarios SET activo = 0 WHERE email = 'ana@polarix.test'");
        $this->espera(401, 'GET', '/api/productos');
    }

    #[DataProvider('rutasDeGerente')]
    public function test_empleado_no_entra_a_rutas_de_gerente(string $metodo, string $ruta): void
    {
        $this->entrar('ana');
        $this->espera(403, $metodo, $ruta);
        $this->assertSame(1, $this->contar('bitacora', "accion = 'acceso_denegado'"));
    }

    public static function rutasDeGerente(): array
    {
        $rutas = ['GET /api/inventario', 'POST /api/productos', 'PUT /api/productos/1', 'GET /api/ventas', 'GET /api/panel',
            'GET /api/proveedores', 'POST /api/proveedores', 'GET /api/solicitudes', 'POST /api/solicitudes',
            'POST /api/solicitudes/1/recibir', 'POST /api/solicitudes/1/cancelar', 'GET /api/cortes',
            'GET /api/cortes/pendiente', 'POST /api/cortes', 'GET /api/usuarios', 'POST /api/usuarios',
            'PUT /api/usuarios/1/estado', 'GET /api/bitacora'];
        return array_combine($rutas, array_map(static fn (string $r): array => explode(' ', $r), $rutas));
    }

    public function test_proveedor_no_vende_ni_consulta_productos(): void
    {
        $this->entrar('pepe');
        $this->espera(403, 'GET', '/api/productos');
        $this->espera(403, 'POST', '/api/ventas');
    }

    public function test_ruta_o_metodo_desconocido(): void
    {
        $this->espera(404, 'GET', '/api/login.php');
        $this->espera(404, 'DELETE', '/api/productos/1');
    }

    public function test_error_interno_no_revela_detalles(): void
    {
        $log = ini_set('error_log', '/dev/null');
        $rota = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $r = (new Aplicacion($rota, $this->sesion))->manejar(
            new Peticion('POST', '/api/login', [], ['email' => 'a@b.mx', 'password' => 'x']));
        ini_set('error_log', (string) $log);
        $this->assertSame(500, $r->estado);
        $this->assertSame(['error' => 'Ocurrió un error inesperado.'], $r->datos);
    }
}
