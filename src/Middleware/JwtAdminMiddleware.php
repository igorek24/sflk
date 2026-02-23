<?php

/**
 * JWT admin middleware.
 *
 * Protects admin API routes by requiring the 'admin' role
 * on the already-authenticated request (must run after JwtAuthMiddleware).
 */

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class JwtAdminMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $role = $request->getAttribute('role');

        if ($role !== 'admin') {
            $response = new Response();
            $response->getBody()->write(json_encode([
                'error' => true,
                'type' => 'https://shortener.app/errors/forbidden',
                'title' => 'Forbidden',
                'status' => 403,
                'detail' => 'Admin access is required for this endpoint.',
            ], JSON_THROW_ON_ERROR));

            return $response
                ->withStatus(403)
                ->withHeader('Content-Type', 'application/problem+json');
        }

        return $handler->handle($request);
    }
}
