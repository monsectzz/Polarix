<?php
declare(strict_types=1);

namespace Tests\Integration;

final class UsuariosApiTest extends ApiTestCase
{
    private const NUEVO = ['nombre' => 'Luis', 'email' => 'LUIS@polarix.test', 'password' => 'ClaveLarga#1', 'rol' => 'empleado'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->entrar('gus');
    }

    public function test_gerente_crea_un_usuario_que_puede_entrar(): void
    {
        $this->espera(201, 'POST', '/api/usuarios', self::NUEVO);
        $this->assertSame('Luis', $this->espera(200, 'POST', '/api/login',
            ['email' => 'luis@polarix.test', 'password' => 'ClaveLarga#1'])['usuario']['nombre']);
    }

    public function test_rechaza_clave_corta_correo_o_rol_invalidos(): void
    {
        foreach ([['password' => 'corta'], ['password' => str_repeat('a', 73)], ['password' => null],
                  ['email' => 'sin-arroba'], ['rol' => 'admin']] as $cambio) {
            $this->espera(422, 'POST', '/api/usuarios', array_merge(self::NUEVO, $cambio));
        }
        $this->espera(409, 'POST', '/api/usuarios', array_merge(self::NUEVO, ['email' => 'ana@polarix.test']));
        $this->assertSame(3, $this->contar('usuarios'));
    }

    public function test_desactivar_y_activar(): void
    {
        $this->espera(200, 'PUT', '/api/usuarios/1/estado', ['activo' => false]);
        $this->assertSame(1, $this->contar('usuarios', 'activo = 0'));
        $this->espera(200, 'PUT', '/api/usuarios/1/estado', ['activo' => true]);
        $this->espera(422, 'PUT', '/api/usuarios/1/estado', ['activo' => 'sí']);
        $this->espera(404, 'PUT', '/api/usuarios/99/estado', ['activo' => false]);
        $propio = $this->usuario('gus@polarix.test')['id'];
        $this->espera(422, 'PUT', "/api/usuarios/$propio/estado", ['activo' => false]);
    }

    public function test_el_listado_no_incluye_contrasenas_y_la_bitacora_se_consulta(): void
    {
        $this->assertArrayNotHasKey('password_hash', $this->espera(200, 'GET', '/api/usuarios')['usuarios'][0]);
        $this->assertSame('login_exitoso', $this->espera(200, 'GET', '/api/bitacora')['bitacora'][0]['accion']);
    }
}
