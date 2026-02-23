<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Exception thrown when input validation fails.
 *
 * Carries a structured array of field-level error messages suitable for
 * serialization into an API response.
 */
final class ValidationException extends \RuntimeException
{
    /** @var array<string, list<string>> */
    private array $errors;

    /**
     * @param string                      $message Human-readable summary.
     * @param array<string, list<string>> $errors  Field-keyed validation errors.
     * @param int                         $code    HTTP-style status code (default 422).
     */
    public function __construct(string $message, array $errors, int $code = 422)
    {
        parent::__construct($message, $code);
        $this->errors = $errors;
    }

    /**
     * Get the structured validation errors.
     *
     * @return array<string, list<string>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
