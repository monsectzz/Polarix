<?php
declare(strict_types=1);

namespace Polarix;

use Closure;
use PDO;
use PDOException;
use Polarix\Controllers\AbastecimientoController;
use Polarix\Controllers\AuthController;
use Polarix\Controllers\CorteController;
use Polarix\Controllers\ProductoController;
use Polarix\Controllers\UsuarioController;
use Polarix\Controllers\VentaController;
use Polarix\Exceptions\AppException;
use Polarix\Exceptions\AuthenticationException;
use Polarix\Exceptions\ConflictoException;
use Polarix\Exceptions\ForbiddenException;
use Polarix\Exceptions\NoEncontradoException;
use Polarix\Http\Peticion;
use Polarix\Http\Respuesta;
use Polarix\Http\Sesion;
use Polarix\Repositories\BitacoraRepository;
use Polarix\Repositories\ClienteRepository;
use Polarix\Repositories\CorteRepository;
use Polarix\Repositories\ProductoRepository;
use Polarix\Repositories\ProveedorRepository;
use Polarix\Repositories\SolicitudRepository;
use Polarix\Repositories\UsuarioRepository;
use Polarix\Repositories\VentaRepository;
use Polarix\Services\AuthService;
use Polarix\Services\CorteService;
use Polarix\Services\ProductoService;
use Polarix\Services\ReporteService;
use Polarix\Services\SolicitudService;
use Polarix\Services\UsuarioService;
use Polarix\Services\VentaService;
use Throwable;

/** Recibe una petición, aplica las reglas de acceso y la lleva al controlador correcto. */
final class Aplicacion
{
    private const INACTIVIDAD_SEGUNDOS = 1800;
    private const PUBLICA = [];
    private const TODOS = ['gerente', 'empleado', 'proveedor'];
    private const VENTAS = ['gerente', 'empleado'];
    private const GERENTE = ['gerente'];

    private UsuarioRepository $usuarios;
    private BitacoraRepository $bitacora;

    /** @param Closure():int|null $reloj Se puede sustituir en las pruebas */
    public function __construct(private PDO $pdo, private Sesion $sesion, private ?Closure $reloj = null)
    {
        $this->usuarios = new UsuarioRepository($pdo);
        $this->bitacora = new BitacoraRepository($pdo);
    }

    public function manejar(Peticion $p): Respuesta
    {
        try {
            [$estado, $roles, $accion, $id] = $this->resolver($p);
            $usuario = $roles === self::PUBLICA ? [] : $this->autorizar($p, $roles);
            return new Respuesta($estado, $accion($p, $usuario, $id));
        } catch (Throwable $e) {
            return self::error($e);
        }
    }

    /** Traduce una excepción a una respuesta sin revelar detalles técnicos. */
    public static function error(Throwable $e): Respuesta
    {
        if ($e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062) {
            $e = new ConflictoException('Ya existe un registro con esos datos.');
        }
        if ($e instanceof AppException) {
            return new Respuesta($e->httpStatus(), ['error' => $e->getMessage()]);
        }
        error_log((string) $e); // el detalle técnico va al log, no al cliente
        return new Respuesta(500, ['error' => 'Ocurrió un error inesperado.']);
    }

    /** @return array{0:int,1:list<string>,2:callable,3:int} */
    private function resolver(Peticion $p): array
    {
        foreach ($this->rutas() as [$metodo, $patron, $estado, $roles, $accion]) {
            if ($metodo === $p->metodo && preg_match("#^$patron$#D", $p->ruta, $m)) {
                return [$estado, $roles, $accion, (int) ($m[1] ?? 0)];
            }
        }
        throw new NoEncontradoException('Ruta no encontrada.');
    }

    /** Sesión vigente + usuario activo + token CSRF + rol permitido. */
    private function autorizar(Peticion $p, array $roles): array
    {
        $ahora = $this->reloj ? ($this->reloj)() : time();
        $id = $this->sesion->obtener('usuario_id');
        $ultima = $this->sesion->obtener('ultima_actividad');
        if ($id === null) {
            throw new AuthenticationException('Inicia sesión para continuar.');
        }
        if ($ultima !== null && $ahora - $ultima > self::INACTIVIDAD_SEGUNDOS) {
            $this->sesion->destruir();
            throw new AuthenticationException('Tu sesión expiró por inactividad.');
        }
        // Se consulta en cada petición: si el gerente desactiva la cuenta, pierde el acceso de inmediato.
        $u = $this->usuarios->buscarPorId($id);
        if ($u === null || !(int) $u['activo']) {
            $this->sesion->destruir();
            throw new AuthenticationException('Tu cuenta ya no está activa.');
        }
        if ($p->metodo !== 'GET' && !hash_equals((string) $this->sesion->obtener('csrf'), $p->csrf)) {
            throw new ForbiddenException('Token de seguridad inválido. Recarga la página.');
        }
        if (!in_array($u['rol'], $roles, true)) {
            $this->bitacora->registrar($id, 'acceso_denegado', "$p->metodo $p->ruta ({$u['rol']})", $p->ip);
            throw new ForbiddenException('Tu rol no tiene permiso para esta operación.');
        }
        $this->sesion->guardar('ultima_actividad', $ahora);
        return ['id' => (int) $u['id'], 'nombre' => $u['nombre'], 'rol' => $u['rol']];
    }

    /**
     * Tabla única de rutas: método, patrón, código de éxito, roles permitidos y acción.
     *
     * @return list<array{0:string,1:string,2:int,3:list<string>,4:callable}>
     */
    private function rutas(): array
    {
        $productosRepo = new ProductoRepository($this->pdo);
        $ventasRepo = new VentaRepository($this->pdo);
        $proveedoresRepo = new ProveedorRepository($this->pdo);
        $solicitudesRepo = new SolicitudRepository($this->pdo);
        $cortesRepo = new CorteRepository($this->pdo);

        $auth = new AuthController(new AuthService($this->usuarios, $this->bitacora), $this->sesion);
        $ventas = new VentaController(
            new VentaService($this->pdo, $productosRepo, $ventasRepo, $this->bitacora),
            new ReporteService($ventasRepo, new ClienteRepository($this->pdo), $productosRepo, $solicitudesRepo, $this->bitacora),
        );
        $productos = new ProductoController(new ProductoService($productosRepo, $this->bitacora), $productosRepo);
        $abasto = new AbastecimientoController(
            new SolicitudService($this->pdo, $solicitudesRepo, $proveedoresRepo, $productosRepo, $this->bitacora),
            $proveedoresRepo, $solicitudesRepo,
        );
        $cortes = new CorteController(new CorteService($this->pdo, $cortesRepo, $this->bitacora), $cortesRepo);
        $usuarios = new UsuarioController(new UsuarioService($this->usuarios, $this->bitacora), $this->usuarios, $this->bitacora);

        return [
            ['GET',  '/api/salud',  200, self::PUBLICA, fn () => ['estado' => $this->pdo->query("SELECT 'ok'")->fetchColumn()]],
            ['POST', '/api/login',  200, self::PUBLICA, $auth->login(...)],
            ['GET',  '/api/sesion', 200, self::TODOS,   fn (Peticion $p, array $u) => $auth->sesion($u)],
            ['POST', '/api/logout', 200, self::TODOS,   fn () => $auth->logout()],

            ['GET',  '/api/productos',        200, self::VENTAS,  fn () => $productos->activos()],
            ['GET',  '/api/inventario',       200, self::GERENTE, fn () => $productos->inventario()],
            ['POST', '/api/productos',        201, self::GERENTE, $productos->crear(...)],
            ['PUT',  '/api/productos/(\d{1,9})', 200, self::GERENTE, $productos->actualizar(...)],

            ['POST', '/api/ventas',   201, self::VENTAS,  $ventas->crear(...)],
            ['GET',  '/api/ventas',   200, self::GERENTE, $ventas->listar(...)],
            ['POST', '/api/clientes', 201, self::VENTAS,  $ventas->registrarCliente(...)],
            ['GET',  '/api/clientes', 200, self::VENTAS,  $ventas->clientes(...)],
            ['GET',  '/api/panel',    200, self::GERENTE, fn () => $ventas->panel()],

            ['GET',  '/api/proveedores', 200, self::GERENTE, fn () => $abasto->proveedores()],
            ['POST', '/api/proveedores', 201, self::GERENTE, $abasto->crearProveedor(...)],
            ['GET',  '/api/solicitudes', 200, self::GERENTE, fn () => $abasto->solicitudes()],
            ['POST', '/api/solicitudes', 201, self::GERENTE, $abasto->crear(...)],
            ['POST', '/api/solicitudes/(\d{1,9})/recibir',  200, self::GERENTE, $abasto->recibir(...)],
            ['POST', '/api/solicitudes/(\d{1,9})/cancelar', 200, self::GERENTE, $abasto->cancelar(...)],

            ['GET',  '/api/cortes',           200, self::GERENTE, fn () => $cortes->historial()],
            ['GET',  '/api/cortes/pendiente', 200, self::GERENTE, $cortes->pendiente(...)],
            ['POST', '/api/cortes',           201, self::GERENTE, $cortes->crear(...)],

            ['GET',  '/api/usuarios', 200, self::GERENTE, fn () => $usuarios->listar()],
            ['POST', '/api/usuarios', 201, self::GERENTE, $usuarios->crear(...)],
            ['PUT',  '/api/usuarios/(\d{1,9})/estado', 200, self::GERENTE, $usuarios->cambiarEstado(...)],
            ['GET',  '/api/bitacora', 200, self::GERENTE, fn () => $usuarios->bitacora()],
        ];
    }
}
