<?php

/**
 * Session-based authentication middleware.
 *
 * Protects dashboard routes by requiring an active user session.
 * Redirects unauthenticated users to the login page.
 */

declare(strict_types=1);

namespace App\Middleware;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly SessionInterface $session,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = $this->session->get('user_id');

        if ($userId === null) {
            $response = new Response();

            // Store intended URL for redirect after login
            $this->session->set('redirect_after_login', (string) $request->getUri());

            return $response
                ->withStatus(302)
                ->withHeader('Location', '/login');
        }

        // Add user info to request attributes for easy access in actions
        $request = $request
            ->withAttribute('uid', (int) $userId)
            ->withAttribute('role', $this->session->get('user_role', 'user'))
            ->withAttribute('username', $this->session->get('username'));

        return $handler->handle($request);
    }
}
