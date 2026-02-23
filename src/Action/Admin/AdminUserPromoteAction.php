<?php

/**
 * Admin user promote/demote action.
 *
 * Toggles a user's role between 'user' and 'admin', granting or
 * revoking administrative privileges.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\User\Repository\UserRepository;
use App\Factory\LoggerFactory;
use App\Responder\HtmlResponder;
use Monolog\Logger;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminUserPromoteAction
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
     * Toggle the admin role of a user.
     *
     * Switches the target user's role between 'user' and 'admin', logs
     * the administrative action, and redirects back to the user list
     * with a flash message indicating the result.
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

        $newRole = $user->role === 'admin' ? 'user' : 'admin';
        $adminId = (int) $request->getAttribute('uid');

        // Require current admin's password for both promote and demote
        $body = (array) $request->getParsedBody();
        $adminPassword = $body['admin_password'] ?? '';
        $admin = $this->userRepository->findById($adminId);

        if ($admin === null || !password_verify($adminPassword, $admin->passwordHash)) {
            $label = $newRole === 'admin' ? 'Promotion' : 'Demotion';

            return $this->responder->redirectWithFlash(
                $response,
                '/admin/users',
                'error',
                "Incorrect admin password. {$label} denied.",
            );
        }

        // Prevent admins from demoting themselves
        if ($newRole === 'user' && $userId === $adminId) {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/users',
                'error',
                'You cannot demote yourself.',
            );
        }

        // Prevent demoting the last admin
        if ($newRole === 'user' && $this->userRepository->countAll(role: 'admin') <= 1) {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/users',
                'error',
                'Cannot demote the only admin. Promote another user first.',
            );
        }

        $this->userRepository->update($userId, ['role' => $newRole]);

        $action = $newRole === 'admin' ? 'promoted to admin' : 'demoted to user';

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
