<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Exception thrown when user authentication fails.
 */
final class AuthenticationException extends \RuntimeException
{
    /**
     * @param string $message Human-readable failure reason.
     * @param int    $code    HTTP-style status code (default 401).
     */
    public function __construct(string $message = 'Authentication failed', int $code = 401)
    {
        parent::__construct($message, $code);
    }
}
