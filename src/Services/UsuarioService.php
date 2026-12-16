<?php
declare(strict_types=1);

namespace Polarix\Services;

use Polarix\Exceptions\NoEncontradoException;
use Polarix\Exceptions\ValidationException;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\UsuarioRepository;
use Polarix\Validador;

final class UsuarioService
{
    public const ROLES = ['gerente', 'empleado', 'proveedor'];

    public function __construct(private UsuarioRepository $usuarios, private BitacoraRepository $bitacora) {}

    /** @return array{usuario_id:int} */
    public function crear(array $usuario, array $datos, string $ip): array
    {
        $v = new Validador($datos);
        $email = $v->email('email');
        $rol = $v->opcion('rol', 'El rol', self::ROLES);
        $id = $this->usuarios->crear($v->texto('nombre', 'El nombre', 100), $email,
            self::hash($datos['password'] ?? null), $rol);
        $this->bitacora->registrar($usuario['id'], 'usuario_creado', "Usuario $id: $email ($rol)", $ip);
        return ['usuario_id' => $id];
    }

    public function cambiarEstado(array $usuario, int $id, array $datos, string $ip): array
    {
        $activo = (new Validador($datos))->booleano('activo', 'El estado');
        if ($id === $usuario['id']) {
            throw new ValidationException('No puedes desactivar tu propia cuenta.');
        }
        if ($this->usuarios->buscarPorId($id) === null) {
            throw new NoEncontradoException('El usuario no existe.');
        }
        $this->usuarios->cambiarEstado($id, $activo);
        $this->bitacora->registrar($usuario['id'], $activo ? 'usuario_activado' : 'usuario_desactivado', "Usuario $id", $ip);
        return ['usuario_id' => $id, 'activo' => $activo];
    }

    public static function hash(mixed $password): string
    {
        // bcrypt ignora lo que pase de 72 bytes, por eso se limita.
        if (!is_string($password) || mb_strlen($password) < 10 || strlen($password) > 72) {
            throw new ValidationException('La contraseña debe tener entre 10 y 72 caracteres.');
        }
        return password_hash($password, PASSWORD_BCRYPT);
    }
}
