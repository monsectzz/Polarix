<?php
declare(strict_types=1);

namespace Polarix\Exceptions;

final class AuthenticationException extends AppException
{
    public function httpStatus(): int
    {
        return 401;
    }
}
