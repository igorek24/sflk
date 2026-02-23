<?php

declare(strict_types=1);

namespace App\Factory;

use Gelf\Publisher;
use Gelf\Transport\TcpTransport;
use Gelf\Transport\UdpTransport;
use Monolog\Handler\GelfHandler;
use Monolog\Handler\NullHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\WhatFailureGroupHandler;
use Monolog\Level;
use Monolog\Logger;

/**
 * Factory for creating Monolog logger instances based on application settings.
 *
 * Supports the following channels:
 * - single:  Logs to a single file (storage/logs/app.log)
 * - daily:   Logs to daily-rotated files
 * - stderr:  Logs to php://stderr
 * - graylog: Sends logs to a Graylog server via GELF (UDP or TCP)
 * - null:    Discards all log messages
 * - stack:   Combines multiple channels into one logger
 */
final class LoggerFactory
{
    /** @var array<string, mixed> */
    private readonly array $settings;

    /**
     * @param array<string, mixed> $settings The full application settings array.
     *                                       The 'logger' key is extracted and used for configuration.
     */
    public function __construct(array $settings)
    {
        $this->settings = $settings['logger'] ?? [];
    }

    /**
     * Create a configured Monolog Logger instance.
     *
     * @param string|null $name The logger channel name. Defaults to the configured channel.
     *
     * @return Logger
     */
    public function createLogger(?string $name = null): Logger
    {
        $channel = $name ?? ($this->settings['channel'] ?? 'single');
        $level = $this->resolveLevel($this->settings['level'] ?? 'debug');

        $logger = new Logger($channel);

        $handlers = $this->createHandlers($channel, $level);
        foreach ($handlers as $handler) {
            $logger->pushHandler($handler);
        }

        $logger->pushProcessor(new RequestIdProcessor());
        $logger->pushProcessor(new SanitizingProcessor());

        return $logger;
    }

    /**
     * Create handlers for the given channel.
     *
     * @param string $channel The channel name.
     * @param Level  $level   The minimum log level.
     *
     * @return list<\Monolog\Handler\HandlerInterface>
     */
    private function createHandlers(string $channel, Level $level): array
    {
        return match ($channel) {
            'single' => $this->createSingleHandlers($level),
            'daily' => $this->createDailyHandlers($level),
            'stderr' => $this->createStderrHandlers($level),
            'graylog' => $this->createGraylogHandlers($level),
            'null' => [new NullHandler()],
            'stack' => $this->createStackHandlers($level),
            default => $this->createSingleHandlers($level),
        };
    }

    /**
     * Create a single-file stream handler.
     *
     * @param Level $level The minimum log level.
     *
     * @return list<StreamHandler>
     */
    private function createSingleHandlers(Level $level): array
    {
        $path = ($this->settings['path'] ?? 'storage/logs') . '/app.log';

        return [new StreamHandler($path, $level)];
    }

    /**
     * Create a daily rotating file handler.
     *
     * @param Level $level The minimum log level.
     *
     * @return list<RotatingFileHandler>
     */
    private function createDailyHandlers(Level $level): array
    {
        $path = ($this->settings['path'] ?? 'storage/logs') . '/app.log';
        $maxFiles = (int) ($this->settings['daily_days'] ?? 14);

        return [new RotatingFileHandler($path, $maxFiles, $level)];
    }

    /**
     * Create a stderr stream handler.
     *
     * @param Level $level The minimum log level.
     *
     * @return list<StreamHandler>
     */
    private function createStderrHandlers(Level $level): array
    {
        return [new StreamHandler('php://stderr', $level)];
    }

    /**
     * Create a Graylog GELF handler wrapped in WhatFailureGroupHandler.
     *
     * @param Level $level The minimum log level.
     *
     * @return list<WhatFailureGroupHandler>
     */
    private function createGraylogHandlers(Level $level): array
    {
        $host = $this->settings['graylog']['host'] ?? '127.0.0.1';
        $port = (int) ($this->settings['graylog']['port'] ?? 12201);
        $transport = $this->settings['graylog']['transport'] ?? 'udp';

        $gelfTransport = match ($transport) {
            'tcp' => new TcpTransport($host, $port),
            default => new UdpTransport($host, $port),
        };

        $publisher = new Publisher($gelfTransport);
        $gelfHandler = new GelfHandler($publisher, $level);

        return [new WhatFailureGroupHandler([$gelfHandler])];
    }

    /**
     * Create a stack of handlers from multiple configured channels.
     *
     * @param Level $level The minimum log level.
     *
     * @return list<\Monolog\Handler\HandlerInterface>
     */
    private function createStackHandlers(Level $level): array
    {
        /** @var list<string> $channels */
        $channels = $this->settings['channels'] ?? ['daily', 'stderr'];

        // Add Graylog if configured
        $graylogHost = $this->settings['graylog']['host'] ?? '';
        if (!empty($graylogHost) && !in_array('graylog', $channels, true)) {
            $channels[] = 'graylog';
        }
        $handlers = [];

        foreach ($channels as $channel) {
            $handlers = [...$handlers, ...$this->createHandlers($channel, $level)];
        }

        return $handlers;
    }

    /**
     * Resolve a string log level to a Monolog Level enum value.
     *
     * @param string $level The log level as a string (e.g. 'debug', 'info', 'error').
     *
     * @return Level
     */
    private function resolveLevel(string $level): Level
    {
        return match (strtolower($level)) {
            'debug' => Level::Debug,
            'info' => Level::Info,
            'notice' => Level::Notice,
            'warning' => Level::Warning,
            'error' => Level::Error,
            'critical' => Level::Critical,
            'alert' => Level::Alert,
            'emergency' => Level::Emergency,
            default => Level::Debug,
        };
    }
}
