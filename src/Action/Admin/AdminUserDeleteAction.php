<?php

/**
 * Admin user delete action.
 *
 * Permanently deletes a user account from the platform.
 * DB foreign keys handle cascading (api_keys/email_verifications
 * CASCADE, urls SET NULL).
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\User\Repository\UserRepository;
use App\Factory\LoggerFactory;
use App\Responder\HtmlResponder;
use Monolog\Logger;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminUserDeleteAction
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
     * Permanently delete a user account.
     *
     * Validates the target user exists and prevents self-deletion.
     * On success, removes the user and redirects back to the user
     * list with a flash message.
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
        $adminId = (int) $request->getAttribute('uid');

        if ($userId === $adminId) {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/users',
                'error',
                'You cannot delete your own account.',
            );
        }

        $user = $this->userRepository->findById($userId);

        if ($user === null) {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/users',
                'error',
                'User not found.',
            );
        }

        $username = $user->username;

        $this->userRepository->delete($userId);

        $this->logger->info('Admin deleted user {username} (ID: {user_id})', [
            'username' => $username,
            'user_id' => $userId,
            'admin_id' => $adminId,
        ]);

        return $this->responder->redirectWithFlash(
            $response,
            '/admin/users',
            'success',
            sprintf('User "%s" has been permanently deleted.', $username),
        );
    }
}
