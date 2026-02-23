<?php

/**
 * Admin user ban/unban action.
 *
 * Toggles the is_active status of a user account, effectively
 * banning or unbanning the user from the platform.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\User\Repository\UserRepository;
use App\Factory\LoggerFactory;
use App\Responder\HtmlResponder;
use Monolog\Logger;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminUserBanAction
{
    private readonly Logger $logger;

    /**
     * @param HtmlResponder  $responder      The HTML responder for redirects and flash messages.
     * @param UserRepository $userRepository The user persistence layer.
     * @param LoggerFactory  $loggerFactory  The logger factory for creating named loggers.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly UserRepository $userRepository,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('admin');
    }

    /**
     * Toggle the ban status of a user.
     *
     * Flips the is_active flag on the target user account, logs the
     * administrative action, and redirects back to the user list with
     * a flash message indicating the result.
     *
     * @param Request               $request  The incoming HTTP request.
     * @param Response              $response The HTTP response.
     * @param array<string, string> $args     Route arguments containing 'id'.
     *
     * @return Response A redirect response to the admin user list.
     */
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

        $newStatus = !$user->isActive;

        $this->userRepository->update($userId, ['is_active' => $newStatus]);

        $action = $newStatus ? 'unbanned' : 'banned';

        $this->logger->info('Admin {action} user {username} (ID: {user_id})', [
            'action' => $action,
            'username' => $user->username,
            'user_id' => $userId,
            'admin_id' => (int) $request->getAttribute('uid'),
        ]);

        return $this->responder->redirectWithFlash(
            $response,
            '/admin/users',
            'success',
            sprintf('User "%s" has been %s.', $user->username, $action),
        );
    }
}
