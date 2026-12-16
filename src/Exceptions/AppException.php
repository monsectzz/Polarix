<?php
declare(strict_types=1);

namespace Polarix\Exceptions;

use RuntimeException;

/** Error de negocio con código HTTP asociado. */
abstract class AppException extends RuntimeException
{
    abstract public function httpStatus(): int;
}
