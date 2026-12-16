<?php
declare(strict_types=1);

namespace Tests\Integration;

use Polarix\Exceptions\AuthenticationException;
use Polarix\Exceptions\DemasiadosIntentosException;
use Polarix\Exceptions\ValidationException;

final class LoginIntegrationTest extends IntegrationTestCase
{
    public function test_login_correcto_devuelve_usuario_y_rol(): void
    {
        $u = $this->auth->login('ana@polarix.test', 'Secreta#123', '127.0.0.1');
        $this->assertSame('empleado', $u['rol']);
        $this->assertSame(1, $this->contar('bitacora', "accion = 'login_exitoso'"));
    }

    public function test_contrasena_incorrecta_se_rechaza_y_se_registra(): void
    {
        $this->expectException(AuthenticationException::class);
        try {
            $this->auth->login('ana@polarix.test', 'mala', '127.0.0.1');
        } finally {
            $this->assertSame(1, $this->contar('bitacora', "accion = 'login_fallido'"));
        }
    }

    public function test_usuario_inexistente_recibe_el_mismo_mensaje(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Correo o contraseña incorrectos.');
        $this->auth->login('nadie@polarix.test', 'x', '127.0.0.1');
    }

    public function test_la_contrasena_se_guarda_con_hash(): void
    {
        $hash = $this->pdo->query("SELECT password_hash FROM usuarios WHERE email = 'ana@polarix.test'")->fetchColumn();
        $this->assertNotSame('Secreta#123', $hash);
        $this->assertTrue(password_verify('Secreta#123', $hash));
    }

    public function test_inyeccion_sql_en_el_correo_no_permite_entrar(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->auth->login("' OR '1'='1", "' OR '1'='1", '127.0.0.1');
    }

    public function test_cuenta_se_bloquea_tras_varios_intentos_fallidos(): void
    {
        for ($i = 0; $i < 6; $i++) {
            try { $this->auth->login('ana@polarix.test', 'mala', '127.0.0.1'); } catch (AuthenticationException) {}
        }
        // Con la contraseña correcta también debe seguir bloqueada.
        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('bloqueada');
        $this->auth->login('ana@polarix.test', 'Secreta#123', '127.0.0.1');
    }

    public function test_campos_vacios_o_de_tipo_incorrecto_son_invalidos(): void
    {
        $this->expectException(ValidationException::class);
        $this->auth->login(['array'], '', '127.0.0.1');
    }

    public function test_usuario_inactivo_no_entra(): void
    {
        $this->pdo->exec("UPDATE usuarios SET activo = 0 WHERE email = 'ana@polarix.test'");
        $this->expectException(AuthenticationException::class);
        $this->auth->login('ana@polarix.test', 'Secreta#123', '127.0.0.1');
    }

    public function test_bloqueo_vencido_permite_entrar_y_reinicia_la_cuenta(): void
    {
        $this->pdo->exec("UPDATE usuarios SET intentos_fallidos = 5, bloqueado_hasta = DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                          WHERE email = 'ana@polarix.test'");
        try { $this->auth->login('ana@polarix.test', 'mala', '127.0.0.1'); } catch (AuthenticationException) {}
        $this->assertSame(1, $this->contar('usuarios', "email = 'ana@polarix.test' AND intentos_fallidos = 1 AND bloqueado_hasta IS NULL"));
        $this->assertSame('Ana', $this->auth->login('ana@polarix.test', 'Secreta#123', '127.0.0.1')['nombre']);
        $this->assertSame(1, $this->contar('usuarios', "email = 'ana@polarix.test' AND intentos_fallidos = 0"));
    }

    public function test_el_mensaje_no_revela_si_el_correo_existe_o_esta_bloqueado(): void
    {
        $mensajes = [];
        for ($i = 0; $i < 7; $i++) {
            foreach (['ana@polarix.test', 'nadie@polarix.test'] as $email) {
                try { $this->auth->login($email, 'mala', '127.0.0.1'); } catch (AuthenticationException $e) { $mensajes[] = $e->getMessage(); }
            }
        }
        $this->assertCount(14, $mensajes);
        $this->assertCount(1, array_unique($mensajes));
    }

    public function test_muchos_fallos_desde_una_ip_frenan_esa_ip_y_no_a_las_demas(): void
    {
        for ($i = 0; $i < 20; $i++) {
            try { $this->auth->login("correo$i@polarix.test", 'mala', '10.0.0.9'); } catch (AuthenticationException) {}
        }
        $this->assertSame('empleado', $this->auth->login('ana@polarix.test', 'Secreta#123', '10.0.0.10')['rol']);
        $this->expectException(DemasiadosIntentosException::class);
        $this->auth->login('ana@polarix.test', 'Secreta#123', '10.0.0.9');
    }
}
