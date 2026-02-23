<?php

/**
 * Health check API action.
 *
 * Returns application health status including PHP version and database connectivity.
 */

declare(strict_types=1);

namespace App\Action\Api;

use App\Responder\JsonResponder;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class HealthAction
{
    /**
     * @param JsonResponder $responder The JSON API responder.
     * @param PDO           $pdo      The database connection.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly PDO $pdo,
    ) {
    }

    /**
     * Return application health status.
     *
     * Checks database connectivity by executing a simple query and returns
     * the current PHP version, database status, and an ISO 8601 timestamp.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response with health status.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $databaseStatus = 'error';

        try {
            $stmt = $this->pdo->query('SELECT 1');
            if ($stmt !== false) {
                $databaseStatus = 'connected';
            }
        } catch (\PDOException) {
            // Database is unreachable; status remains "error".
        }

        return $this->responder->json($response, [
            'status' => 'ok',
            'php_version' => PHP_VERSION,
            'database' => $databaseStatus,
            'timestamp' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('c'),
        ]);
    }
}
