<?php

declare(strict_types=1);

namespace App\Factory;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Monolog processor that redacts sensitive values from log record context.
 *
 * Any context key matching an exact name from the sensitive keys list, or
 * ending with one of the sensitive suffixes (_key, _secret, _token, _password),
 * will have its value replaced with '[REDACTED]'. Nested arrays are processed
 * recursively.
 */
final class SanitizingProcessor implements ProcessorInterface
{
    /**
     * Exact key names that are always redacted.
     *
     * @var list<string>
     */
    private const array SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'password_confirmation',
        'api_key',
        'api_key_hash',
        'key',
        'token',
        'secret',
        'Authorization',
        'MAIL_PASSWORD',
        'SENDGRID_API_KEY',
        'POSTAL_API_KEY',
        'JWT_SECRET',
    ];

    /**
     * Any key ending with one of these suffixes is redacted.
     *
     * @var list<string>
     */
    private const array SENSITIVE_SUFFIXES = [
        '_key',
        '_secret',
        '_token',
        '_password',
    ];

    private const string REDACTED = '[REDACTED]';

    /**
     * Invoke the processor on a log record.
     *
     * @param LogRecord $record The incoming Monolog log record.
     *
     * @return LogRecord The log record with sensitive context values redacted.
     */
    public function __invoke(LogRecord $record): LogRecord
    {
        $context = $this->sanitize($record->context);

        return $record->with(context: $context);
    }

    /**
     * Recursively sanitize an array by redacting sensitive keys.
     *
     * @param array<string, mixed> $data The data to sanitize.
     *
     * @return array<string, mixed> The sanitized data.
     */
    private function sanitize(array $data): array
    {
        foreach ($data as $key => $value) {
            if ($this->isSensitive($key)) {
                $data[$key] = self::REDACTED;
                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->sanitize($value);
            }
        }

        return $data;
    }

    /**
     * Determine whether a key should be treated as sensitive.
     *
     * @param string|int $key The array key to check.
     *
     * @return bool True if the key matches a sensitive pattern.
     */
    private function isSensitive(string|int $key): bool
    {
        if (!is_string($key)) {
            return false;
        }

        if (in_array($key, self::SENSITIVE_KEYS, true)) {
            return true;
        }

        foreach (self::SENSITIVE_SUFFIXES as $suffix) {
            if (str_ends_with($key, $suffix)) {
                return true;
            }
        }

        return false;
    }
}
