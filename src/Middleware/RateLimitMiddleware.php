<?php

/**
 * Rate limiting middleware.
 *
 * Enforces rate limits using a sliding window counter stored in MySQL.
 * Returns 429 with Retry-After header when limits are exceeded.
 */

declare(strict_types=1);

namespace App\Middleware;

use App\Factory\LoggerFactory;
use App\Service\SiteSettingsReader;
use Monolog\Logger;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class RateLimitMiddleware implements MiddlewareInterface
{
    private Logger $logger;

    public function __construct(
        private readonly PDO $pdo,
        private readonly array $settings,
        LoggerFactory $loggerFactory,
        private readonly SiteSettingsReader $siteSettings,
    ) {
        $this->logger = $loggerFactory->createLogger('rate_limit');
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        $method = $request->getMethod();
        $ip = $this->getClientIp($request);
        $ipHash = hash_ip($ip);

        // Determine which rate limit to apply
        $limit = $this->resolveLimit($request, $path, $method, $ipHash);

        if ($limit === null) {
            return $handler->handle($request);
        }

        [$identifier, $type, $maxRequests, $windowMinutes] = $limit;

        $count = $this->checkAndIncrement($identifier, $type, $windowMinutes);

        if ($count > $maxRequests) {
            $this->logger->warning('Rate limit hit', [
                'identifier_hash' => hash('sha256', $identifier),
                'limit_type' => $type,
                'limit' => $maxRequests,
                'window' => $windowMinutes,
            ]);

            return $this->tooManyRequestsResponse($maxRequests, $windowMinutes);
        }

        return $handler->handle($request);
    }

    /**
     * @return array{string, string, int, int}|null [identifier, type, maxRequests, windowMinutes]
     */
    private function resolveLimit(ServerRequestInterface $request, string $path, string $method, string $ipHash): ?array
    {
        $rateLimits = $this->settings['rate_limit'];
        $userId = $request->getAttribute('uid');

        // API rate limiting — admins and exempt users are unlimited
        if (str_starts_with($path, '/api/') && $userId !== null) {
            if ($request->getAttribute('role') === 'admin') {
                return null;
            }

            if ($this->isRateLimitExempt((int) $userId)) {
                return null;
            }

            $dailyLimit = (int) ($this->siteSettings->get('api_daily_limit') ?? 500);

            return ["user:{$userId}", 'api_request', $dailyLimit, 1440];
        }

        // Anonymous API access forbidden
        if (str_starts_with($path, '/api/v1/') && $userId === null
            && !str_contains($path, '/auth/') && !str_contains($path, '/health')) {
            return null; // Handled by JwtAuthMiddleware
        }

        // Login rate limiting
        if ($path === '/login' && $method === 'POST') {
            return ["ip:{$ipHash}", 'login_attempt', $rateLimits['login_attempts'], $rateLimits['login_window_minutes']];
        }

        // Password reset rate limiting
        if ($path === '/password-reset' && $method === 'POST') {
            return ["ip:{$ipHash}", 'password_reset', $rateLimits['password_reset'], $rateLimits['password_reset_window_minutes']];
        }

        // URL creation rate limiting (anonymous)
        if ($path === '/' && $method === 'POST' && $userId === null) {
            return ["ip:{$ipHash}", 'anonymous_create', $rateLimits['anonymous_create'], 1440];
        }

        // URL creation rate limiting (authenticated)
        if ((str_contains($path, '/links/create') || ($path === '/api/v1/links' && $method === 'POST'))
            && $userId !== null) {
            return ["user:{$userId}", 'authenticated_create', $rateLimits['authenticated_create'], 1440];
        }

        return null;
    }

    private function isRateLimitExempt(int $userId): bool
    {
        $stmt = $this->pdo->prepare('SELECT rate_limit_exempt FROM users WHERE id = :id');
        $stmt->execute(['id' => $userId]);

        return (bool) $stmt->fetchColumn();
    }

    private function checkAndIncrement(string $identifier, string $type, int $windowMinutes): int
    {
        $windowStart = date('Y-m-d H:i:s', time() - ($windowMinutes * 60));

        // Upsert the counter
        $sql = "INSERT INTO rate_limits (identifier, type, requests, window_start)
                VALUES (:identifier, :type, 1, :window_start)
                ON DUPLICATE KEY UPDATE requests = requests + 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'identifier' => $identifier,
            'type' => $type,
            'window_start' => $windowStart,
        ]);

        // Get current count for this window
        $sql = "SELECT SUM(requests) as total FROM rate_limits
                WHERE identifier = :identifier AND type = :type AND window_start >= :window_start";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'identifier' => $identifier,
            'type' => $type,
            'window_start' => $windowStart,
        ]);

        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    private function getClientIp(ServerRequestInterface $request): string
    {
        $serverParams = $request->getServerParams();

        // Check common proxy headers
        $headers = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP'];
        foreach ($headers as $header) {
            if (!empty($serverParams[$header])) {
                $ips = explode(',', $serverParams[$header]);
                return trim($ips[0]);
            }
        }

        return $serverParams['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    private function tooManyRequestsResponse(int $limit, int $windowMinutes): ResponseInterface
    {
        $response = new Response();
        $response->getBody()->write(json_encode([
            'error' => true,
            'type' => 'https://shortener.app/errors/rate-limited',
            'title' => 'Rate limit exceeded',
            'status' => 429,
            'detail' => "You have exceeded {$limit} requests. Please try again later.",
        ], JSON_THROW_ON_ERROR));

        return $response
            ->withStatus(429)
            ->withHeader('Content-Type', 'application/problem+json')
            ->withHeader('Retry-After', (string) ($windowMinutes * 60));
    }
}
