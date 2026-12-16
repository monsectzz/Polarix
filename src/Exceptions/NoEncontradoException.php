<?php
declare(strict_types=1);

namespace Polarix\Exceptions;

final class NoEncontradoException extends AppException
{
    public function httpStatus(): int
    {
        return 404;
    }
}
