<?php
declare(strict_types=1);

namespace Polarix\Controllers;

use Polarix\Http\Peticion;
use Polarix\Http\Sesion;
use Polarix\Services\AuthService;

final class AuthController
{
    public function __construct(private AuthService $auth, private Sesion $sesion) {}

    public function login(Peticion $p): array
    {
        $usuario = $this->auth->login($p->cuerpo['email'] ?? null, $p->cuerpo['password'] ?? null, $p->ip);
        $this->sesion->regenerar();
        $this->sesion->guardar('usuario_id', $usuario['id']);
        $this->sesion->guardar('csrf', bin2hex(random_bytes(32)));
        return $this->sesion($usuario);
    }

    public function sesion(array $usuario): array
    {
        return ['usuario' => $usuario, 'csrf' => $this->sesion->obtener('csrf')];
    }

    public function logout(): array
    {
        $this->sesion->destruir();
        return ['ok' => true];
    }
}
