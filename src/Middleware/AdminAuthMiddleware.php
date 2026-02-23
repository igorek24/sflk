<?php

/**
 * Admin authentication middleware.
 *
 * Protects admin routes by requiring an active session with admin role.
 * Returns 403 for non-admin authenticated users.
 */

declare(strict_types=1);

namespace App\Middleware;

use App\Factory\LoggerFactory;
use Monolog\Logger;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class AdminAuthMiddleware implements MiddlewareInterface
{
    private Logger $logger;

    public function __construct(
        private readonly SessionInterface $session,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('admin');
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = $this->session->get('user_id');

        if ($userId === null) {
            $response = new Response();
            $this->session->set('redirect_after_login', (string) $request->getUri());
            return $response->withStatus(302)->withHeader('Location', '/login');
        }

        $role = $this->session->get('user_role', 'user');

        if ($role !== 'admin') {
            $this->logger->warning('Non-admin attempted admin panel access', [
                'user_id' => $userId,
                'path' => $request->getUri()->getPath(),
            ]);

            $response = new Response();
            return $response->withStatus(403);
        }

        $this->logger->info('Admin panel accessed', [
            'admin_user_id' => $userId,
            'action' => $request->getUri()->getPath(),
        ]);

        $request = $request
            ->withAttribute('uid', (int) $userId)
            ->withAttribute('role', 'admin')
            ->withAttribute('username', $this->session->get('username'));

        return $handler->handle($request);
    }
}
