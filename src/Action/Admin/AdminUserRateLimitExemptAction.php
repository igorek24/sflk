<?php

/**
 * Admin user rate limit exemption toggle action.
 *
 * Toggles the rate_limit_exempt flag on a user account,
 * allowing or disallowing exemption from API rate limiting.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\User\Repository\UserRepository;
use App\Factory\LoggerFactory;
use App\Responder\HtmlResponder;
use Monolog\Logger;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminUserRateLimitExemptAction
{
    private readonly Logger $logger;

    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly UserRepository $userRepository,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('admin');
    }

    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $args['id'];

        $user = $this->userRepository->findById($userId);

        if ($user === null) {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/users',
                'error',
                'User not found.',
            );
        }

        $newStatus = !$user->rateLimitExempt;

        $this->userRepository->update($userId, ['rate_limit_exempt' => (int) $newStatus]);

        $action = $newStatus ? 'exempted from' : 'no longer exempt from';

        $this->logger->info('Admin toggled rate limit exemption for user {username} (ID: {user_id}): {action}', [
            'action' => $action,
            'username' => $user->username,
            'user_id' => $userId,
            'admin_id' => (int) $request->getAttribute('uid'),
        ]);

        return $this->responder->redirectWithFlash(
            $response,
            '/admin/users',
            'success',
            sprintf('User "%s" is %s API rate limiting.', $user->username, $action),
        );
    }
}
