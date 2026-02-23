<?php

/**
 * JWT authentication middleware.
 *
 * Protects API routes by requiring a valid JWT token or API key.
 * Supports both Authorization: Bearer {token} and X-API-Key: {key} headers.
 */

declare(strict_types=1);

namespace App\Middleware;

use App\Domain\ApiKey\Service\ApiKeyManager;
use App\Factory\LoggerFactory;
use App\Routing\JwtAuth;
use Monolog\Logger;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class JwtAuthMiddleware implements MiddlewareInterface
{
    private Logger $logger;

    public function __construct(
        private readonly JwtAuth $jwtAuth,
        private readonly ApiKeyManager $apiKeyManager,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('auth');
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Try JWT Bearer token first
        $authHeader = $request->getHeaderLine('Authorization');
        if (str_starts_with($authHeader, 'Bearer ')) {
            $tokenString = substr($authHeader, 7);
            $token = $this->jwtAuth->validateToken($tokenString);

            if ($token !== null && $this->jwtAuth->getTokenType($token) === 'access') {
                $request = $request
                    ->withAttribute('uid', $this->jwtAuth->getUserId($token))
                    ->withAttribute('role', $this->jwtAuth->getRole($token))
                    ->withAttribute('auth_method', 'jwt');

                return $handler->handle($request);
            }

            $this->logger->warning('JWT authentication failed', [
                'reason' => $token === null ? 'invalid_token' : 'wrong_token_type',
            ]);
        }

        // Try API key
        $apiKey = $request->getHeaderLine('X-API-Key');
        if (!empty($apiKey)) {
            $keyData = $this->apiKeyManager->authenticate($apiKey);

            if ($keyData !== null) {
                $request = $request
                    ->withAttribute('uid', $keyData->userId)
                    ->withAttribute('role', 'user')
                    ->withAttribute('auth_method', 'api_key')
                    ->withAttribute('api_key_prefix', $keyData->keyPrefix);

                $this->logger->info('API key authenticated', [
                    'key_prefix' => $keyData->keyPrefix,
                    'user_id' => $keyData->userId,
                    'endpoint' => $request->getUri()->getPath(),
                ]);

                return $handler->handle($request);
            }

            $this->logger->warning('API key authentication failed', [
                'key_prefix' => substr($apiKey, 0, 8),
                'reason' => 'invalid_or_expired',
            ]);
        }

        // No valid authentication
        return $this->unauthorizedResponse();
    }

    private function unauthorizedResponse(): ResponseInterface
    {
        $response = new Response();
        $response->getBody()->write(json_encode([
            'error' => true,
            'type' => 'https://shortener.app/errors/unauthorized',
            'title' => 'Unauthorized',
            'status' => 401,
            'detail' => 'Valid authentication credentials are required. Use Authorization: Bearer {token} or X-API-Key: {key}.',
        ], JSON_THROW_ON_ERROR));

        return $response
            ->withStatus(401)
            ->withHeader('Content-Type', 'application/problem+json');
    }
}
