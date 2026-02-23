<?php

/**
 * JWT claim extraction middleware.
 *
 * Extracts JWT claims from a valid token and adds them as request attributes.
 * Does NOT enforce authentication — just makes claims available if a token is present.
 */

declare(strict_types=1);

namespace App\Middleware;

use App\Routing\JwtAuth;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class JwtClaimMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly JwtAuth $jwtAuth,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (str_starts_with($authHeader, 'Bearer ')) {
            $tokenString = substr($authHeader, 7);
            $token = $this->jwtAuth->validateToken($tokenString);

            if ($token !== null) {
                $request = $request
                    ->withAttribute('jwt_uid', $this->jwtAuth->getUserId($token))
                    ->withAttribute('jwt_role', $this->jwtAuth->getRole($token))
                    ->withAttribute('jwt_type', $this->jwtAuth->getTokenType($token));
            }
        }

        return $handler->handle($request);
    }
}
