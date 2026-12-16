<?php
declare(strict_types=1);

namespace Polarix\Http;

use Polarix\Exceptions\ValidationException;

final class Peticion
{
    private const MAX_CUERPO = 65536;

    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed> $cuerpo
     */
    public function __construct(
        public readonly string $metodo,
        public readonly string $ruta,
        public readonly array $query = [],
        public readonly array $cuerpo = [],
        public readonly string $ip = '127.0.0.1',
        public readonly string $csrf = '',
    ) {}

    /**
     * @param array<string,mixed> $server
     * @param array<string,mixed> $query
     */
    public static function desde(array $server, array $query, string $crudo, bool $confiarProxy): self
    {
        $metodo = (string) ($server['REQUEST_METHOD'] ?? 'GET');
        $cuerpo = [];
        if (!in_array($metodo, ['GET', 'HEAD'], true)) {
            // Exigir JSON impide que un formulario de otro sitio mande peticiones a la API.
            if (!str_starts_with(strtolower((string) ($server['CONTENT_TYPE'] ?? '')), 'application/json')) {
                throw new ValidationException('La petición debe enviarse como JSON.');
            }
            $cuerpo = strlen($crudo) <= self::MAX_CUERPO ? json_decode($crudo, true, 16) : null;
            if (!is_array($cuerpo)) {
                throw new ValidationException('JSON inválido.');
            }
        }
        $ruta = parse_url((string) ($server['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        return new self($metodo, is_string($ruta) ? $ruta : '/', $query, $cuerpo,
            self::ip($server, $confiarProxy), (string) ($server['HTTP_X_CSRF_TOKEN'] ?? ''));
    }

    /** @param array<string,mixed> $server */
    public static function esHttps(array $server, bool $confiarProxy): bool
    {
        return (!empty($server['HTTPS']) && $server['HTTPS'] !== 'off')
            || ($confiarProxy && ($server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    /** @param array<string,mixed> $server */
    private static function ip(array $server, bool $confiarProxy): string
    {
        if ($confiarProxy) {
            $reenviada = trim(explode(',', (string) ($server['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
            if (filter_var($reenviada, FILTER_VALIDATE_IP)) {
                return $reenviada;
            }
        }
        return (string) ($server['REMOTE_ADDR'] ?? '');
    }
}
