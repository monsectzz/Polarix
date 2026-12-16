<?php
declare(strict_types=1);

namespace Polarix\Http;

final class Respuesta
{
    /** @param array<string,mixed> $datos */
    public function __construct(public readonly int $estado, public readonly array $datos) {}

    public function enviar(): void
    {
        http_response_code($this->estado);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($this->datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
