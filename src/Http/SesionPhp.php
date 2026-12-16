<?php
declare(strict_types=1);

namespace Polarix\Http;

final class SesionPhp implements Sesion
{
    public function __construct(bool $https)
    {
        session_name('polarix_sesion');
        session_start([
            'cookie_httponly'  => true,
            'cookie_secure'    => $https,
            'cookie_samesite'  => 'Strict',
            'cookie_lifetime'  => 0,
            'use_strict_mode'  => true,
            'use_only_cookies' => true,
        ]);
    }

    public function obtener(string $clave): mixed
    {
        return $_SESSION[$clave] ?? null;
    }

    public function guardar(string $clave, mixed $valor): void
    {
        $_SESSION[$clave] = $valor;
    }

    public function regenerar(): void
    {
        session_regenerate_id(true);
    }

    public function destruir(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
