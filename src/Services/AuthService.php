<?php
declare(strict_types=1);

namespace Polarix\Services;

use Polarix\Exceptions\AuthenticationException;
use Polarix\Exceptions\DemasiadosIntentosException;
use Polarix\Exceptions\ValidationException;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\UsuarioRepository;

final class AuthService
{
    private const MAX_INTENTOS = 5;
    private const MINUTOS_BLOQUEO = 5;
    private const MAX_FALLOS_IP = 20;
    private const MINUTOS_IP = 15;
    /** Mismo texto en todos los casos: no revela si el correo existe ni si la cuenta está bloqueada. */
    private const RECHAZO = 'Correo o contraseña incorrectos. Tras 5 intentos fallidos la cuenta queda bloqueada 5 minutos.';

    public function __construct(private UsuarioRepository $usuarios, private BitacoraRepository $bitacora) {}

    /** @return array{id:int,nombre:string,rol:string} */
    public function login(mixed $email, mixed $password, string $ip): array
    {
        if (!is_string($email) || !is_string($password) || $email === '' || $password === ''
            || mb_strlen($email) > 150 || mb_strlen($password) > 200) {
            throw new ValidationException('Escribe tu correo y tu contraseña.');
        }

        // Freno por dirección IP: detiene a quien prueba muchas cuentas distintas.
        if ($this->bitacora->fallosRecientes($ip, self::MINUTOS_IP) >= self::MAX_FALLOS_IP) {
            throw new DemasiadosIntentosException('Demasiados intentos desde esta conexión. Espera unos minutos.');
        }

        $u = $this->usuarios->buscarPorEmail(mb_strtolower(trim($email)));

        // Siempre se verifica un hash para que el tiempo de respuesta no revele si el correo existe.
        $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforsaltOuL4gQkq1rJcJ9QWb0p5zXn2eP3QKy';
        $passwordOk = password_verify($password, $hash);

        if ($u === null || !(int) $u['activo']) {
            $this->bitacora->registrar(null, 'login_fallido', 'Correo desconocido o usuario inactivo', $ip);
            throw new AuthenticationException(self::RECHAZO);
        }
        if ((int) $u['bloqueado']) {
            $this->bitacora->registrar((int) $u['id'], 'login_bloqueado', 'Cuenta bloqueada temporalmente', $ip);
            throw new AuthenticationException(self::RECHAZO);
        }
        if (!$passwordOk) {
            $this->usuarios->registrarFallo((int) $u['id'], self::MAX_INTENTOS, self::MINUTOS_BLOQUEO);
            $this->bitacora->registrar((int) $u['id'], 'login_fallido', 'Contraseña incorrecta', $ip);
            throw new AuthenticationException(self::RECHAZO);
        }

        $this->usuarios->reiniciarFallos((int) $u['id']);
        $this->bitacora->registrar((int) $u['id'], 'login_exitoso', 'Inicio de sesión', $ip);

        return ['id' => (int) $u['id'], 'nombre' => $u['nombre'], 'rol' => $u['rol']];
    }
}
