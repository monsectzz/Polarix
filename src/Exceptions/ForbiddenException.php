<?php
declare(strict_types=1);

namespace Polarix\Exceptions;

final class ForbiddenException extends AppException
{
    public function httpStatus(): int
    {
        return 403;
    }
}
