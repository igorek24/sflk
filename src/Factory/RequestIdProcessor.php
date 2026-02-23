<?php

declare(strict_types=1);

namespace App\Factory;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Monolog processor that appends a unique request ID to every log record.
 *
 * A UUID v4 is generated once per process lifetime and reused across all
 * subsequent log entries, making it possible to correlate all log messages
 * belonging to the same HTTP request or CLI invocation.
 */
final class RequestIdProcessor implements ProcessorInterface
{
    /**
     * The singleton request ID shared across all instances within the same process.
     */
    private static ?string $requestId = null;

    /**
     * Invoke the processor on a log record.
     *
     * @param LogRecord $record The incoming Monolog log record.
     *
     * @return LogRecord The log record with 'request_id' added to the extra array.
     */
    public function __invoke(LogRecord $record): LogRecord
    {
        if (self::$requestId === null) {
            self::$requestId = self::generateUuidV4();
        }

        return $record->with(
            extra: array_merge($record->extra, ['request_id' => self::$requestId]),
        );
    }

    /**
     * Generate a RFC 4122 version 4 UUID.
     *
     * @return string A random UUID in the format xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx.
     */
    private static function generateUuidV4(): string
    {
        $bytes = random_bytes(16);

        // Set version to 0100 (UUID v4)
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        // Set variant to 10xx
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return sprintf(
            '%s-%s-%s-%s-%s',
            bin2hex(substr($bytes, 0, 4)),
            bin2hex(substr($bytes, 4, 2)),
            bin2hex(substr($bytes, 6, 2)),
            bin2hex(substr($bytes, 8, 2)),
            bin2hex(substr($bytes, 10, 6)),
        );
    }
}
