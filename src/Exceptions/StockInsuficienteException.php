<?php
declare(strict_types=1);

namespace Polarix\Exceptions;

final class StockInsuficienteException extends AppException
{
    public function httpStatus(): int
    {
        return 409;
    }
}
