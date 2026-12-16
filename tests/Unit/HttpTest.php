<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Polarix\Exceptions\ValidationException;
use Polarix\Http\Peticion;
use Polarix\Http\Respuesta;
use Polarix\Http\SesionPhp;

final class HttpTest extends TestCase
{
    private const POST = ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/api/ventas?x=1', 'REMOTE_ADDR' => '10.0.0.1',
        'CONTENT_TYPE' => 'application/json; charset=utf-8', 'HTTP_X_CSRF_TOKEN' => 'abc'];

    public function test_lee_una_peticion_json(): void
    {
        $p = Peticion::desde(self::POST, ['x' => '1'], '{"pago":20}', false);
        $this->assertSame(['POST', '/api/ventas', ['x' => '1'], ['pago' => 20], '10.0.0.1', 'abc'],
            [$p->metodo, $p->ruta, $p->query, $p->cuerpo, $p->ip, $p->csrf]);
    }

    #[DataProvider('cuerposMalos')]
    public function test_rechaza_cuerpos_invalidos(string $tipo, string $crudo): void
    {
        $this->expectException(ValidationException::class);
        Peticion::desde(['CONTENT_TYPE' => $tipo] + self::POST, [], $crudo, false);
    }

    public static function cuerposMalos(): array
    {
        return [
            'formulario de otro sitio' => ['application/x-www-form-urlencoded', 'pago=1'],
            'json roto'                => ['application/json', '{"a":'],
            'json que no es objeto'    => ['application/json', '5'],
            'demasiado grande'         => ['application/json', '["' . str_repeat('a', 70000) . '"]'],
        ];
    }

    public function test_solo_confia_en_el_proxy_si_esta_configurado(): void
    {
        $s = ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '201.1.1.1, 10.0.0.2', 'HTTP_X_FORWARDED_PROTO' => 'https'];
        $this->assertSame('10.0.0.1', Peticion::desde($s, [], '', false)->ip);
        $this->assertSame('201.1.1.1', Peticion::desde($s, [], '', true)->ip);
        $this->assertSame('10.0.0.1', Peticion::desde(['HTTP_X_FORWARDED_FOR' => '<script>'] + $s, [], '', true)->ip);
        $this->assertFalse(Peticion::esHttps($s, false));
        $this->assertTrue(Peticion::esHttps($s, true));
        $this->assertTrue(Peticion::esHttps(['HTTPS' => 'on'], false));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_respuesta_json_y_sesion_de_php(): void
    {
        $s = new SesionPhp(true);
        $cookie = session_get_cookie_params();
        $this->assertSame([true, true, 'Strict'], [$cookie['httponly'], $cookie['secure'], $cookie['samesite']]);
        $s->guardar('usuario_id', 7);
        $antes = session_id();
        $s->regenerar();
        $this->assertNotSame($antes, session_id());
        $this->assertSame(7, $s->obtener('usuario_id'));
        $s->destruir();
        $this->assertNull($s->obtener('usuario_id'));

        ob_start();
        (new Respuesta(201, ['nombre' => 'Limón']))->enviar();
        $this->assertSame('{"nombre":"Limón"}', ob_get_clean());
        $this->assertSame(201, http_response_code());
    }
}
