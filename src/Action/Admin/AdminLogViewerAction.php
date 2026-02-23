<?php

/**
 * Admin log viewer action.
 *
 * Reads and displays application log files from storage/logs/ with
 * optional level filtering and AJAX/JSON support for auto-refresh.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Responder\HtmlResponder;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminLogViewerAction
{
    /** @var int Maximum number of log lines to read from the file. */
    private const int MAX_LINES = 500;

    /**
     * @param HtmlResponder $responder The HTML responder for rendering templates.
     * @param string        $logsPath  Absolute path to the storage/logs directory.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly string $logsPath,
    ) {}

    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $queryParams = $request->getQueryParams();
        $levelFilter = $queryParams['level'] ?? null;
        $search = $queryParams['search'] ?? null;

        $logFile = $this->resolveLogFile();
        $lines = $this->readLogLines($logFile);
        $parsedLines = $this->parseLogLines($lines);

        // Newest first
        $parsedLines = array_reverse($parsedLines);

        if ($levelFilter !== null && $levelFilter !== '') {
            $levelFilter = strtoupper($levelFilter);
            $parsedLines = array_values(array_filter(
                $parsedLines,
                static fn(array $entry): bool => $entry['level'] === $levelFilter,
            ));
        }

        if ($search !== null && $search !== '') {
            $searchLower = strtolower($search);
            $parsedLines = array_values(array_filter(
                $parsedLines,
                static fn(array $entry): bool => str_contains(strtolower($entry['line']), $searchLower),
            ));
        }

        // Return JSON for AJAX auto-refresh requests
        $acceptHeader = $request->getHeaderLine('Accept');
        if (str_contains($acceptHeader, 'application/json')) {
            $payload = json_encode([
                'logs' => $parsedLines,
                'file' => basename($logFile ?? ''),
                'total' => count($parsedLines),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

            $response->getBody()->write($payload);

            return $response
                ->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
        }

        return $this->responder->render($response, 'admin/logs.twig', [
            'logs' => $parsedLines,
            'log_file' => basename($logFile ?? ''),
            'total' => count($parsedLines),
            'level' => $levelFilter,
            'search' => $search,
            'available_levels' => ['DEBUG', 'INFO', 'NOTICE', 'WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'],
        ]);
    }

    private function resolveLogFile(): ?string
    {
        $dailyLog = $this->logsPath . '/app-' . date('Y-m-d') . '.log';
        if (is_file($dailyLog)) {
            return $dailyLog;
        }

        $defaultLog = $this->logsPath . '/app.log';
        if (is_file($defaultLog)) {
            return $defaultLog;
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function readLogLines(?string $filePath): array
    {
        if ($filePath === null || !is_readable($filePath)) {
            return [];
        }

        $allLines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($allLines === false) {
            return [];
        }

        return array_values(array_slice($allLines, -self::MAX_LINES));
    }

    /**
     * Parse raw Monolog lines into structured entries.
     *
     * Format: [2026-02-23T05:04:25.590130+00:00] channel.LEVEL: Message {"key":"val"} {"request_id":"..."}
     *
     * @param list<string> $lines
     *
     * @return list<array{line: string, level: string, channel: string, timestamp: string, time_short: string, message: string, context: array<string, mixed>}>
     */
    private function parseLogLines(array $lines): array
    {
        $parsed = [];

        foreach ($lines as $line) {
            $entry = [
                'line' => $line,
                'level' => 'UNKNOWN',
                'channel' => '',
                'timestamp' => '',
                'time_short' => '',
                'message' => $line,
                'context' => [],
            ];

            // Full Monolog pattern:
            // [timestamp] channel.LEVEL: message {context} {extra}
            $pattern = '/^\[(?P<ts>[^\]]+)\]\s+(?P<channel>[^.]+)\.(?P<level>\w+):\s+(?P<message>.+)$/';

            if (preg_match($pattern, $line, $m)) {
                $entry['timestamp'] = $m['ts'];
                $entry['channel'] = $m['channel'];
                $entry['level'] = strtoupper($m['level']);

                // Format short time for display (HH:MM:SS)
                $dt = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s.uP', $m['ts']);
                if ($dt !== false) {
                    $entry['time_short'] = $dt->format('H:i:s');
                } else {
                    $entry['time_short'] = substr($m['ts'], 11, 8);
                }

                // Separate message from JSON context blocks
                $msg = $m['message'];
                $contextParts = [];

                // Extract all JSON objects from the end of the message
                while (preg_match('/^(.+?)\s+(\{[^{}]*\})\s*$/', $msg, $jsonMatch)) {
                    $msg = $jsonMatch[1];
                    $decoded = json_decode($jsonMatch[2], true);
                    if (is_array($decoded)) {
                        $contextParts[] = $decoded;
                    }
                }

                // Also check if there's still a JSON object at the very end
                if (preg_match('/^(.+?)\s+(\{.*\})$/', $msg, $jsonMatch)) {
                    $decoded = json_decode($jsonMatch[2], true);
                    if (is_array($decoded)) {
                        $msg = $jsonMatch[1];
                        $contextParts[] = $decoded;
                    }
                }

                $entry['message'] = trim($msg);

                // Merge all context objects (skip request_id extra)
                $merged = [];
                foreach (array_reverse($contextParts) as $part) {
                    $merged = array_merge($merged, $part);
                }
                $entry['context'] = $merged;
            }

            $parsed[] = $entry;
        }

        return $parsed;
    }
}
