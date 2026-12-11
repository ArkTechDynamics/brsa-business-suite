<?php

namespace App\Tenancy\Exceptions;

use RuntimeException;

/**
 * Base class for every error raised by the BRSA tenancy layer.
 *
 * The HTTP status returned by statusCode() is only a hint: these exceptions
 * are not rendered until the tenancy middleware and exception renderer are
 * wired into the application (see docs/08-ARCHITECTURE-MULTI-TENANT.md).
 */
class TenancyException extends RuntimeException
{
    /**
     * Suggested HTTP status for the future tenancy exception renderer.
     */
    public function statusCode(): int
    {
        return 500;
    }
}
