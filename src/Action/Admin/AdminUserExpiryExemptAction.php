<?php

/**
 * Admin user custom alias expiry exemption toggle action.
 *
 * Toggles the custom_alias_expiry_exempt flag on a user account,
 * allowing or disallowing exemption from forced custom alias expiry.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\User\Repository\UserRepository;
use App\Factory\LoggerFactory;
use App\Responder\HtmlResponder;
use Monolog\Logger;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminUserExpiryExemptAction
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
     * Toggle the custom alias expiry exemption for a user.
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

        $newStatus = !$user->customAliasExpiryExempt;

        $this->userRepository->update($userId, ['custom_alias_expiry_exempt' => (int) $newStatus]);

        $action = $newStatus ? 'exempted from' : 'no longer exempt from';

        $this->logger->info('Admin toggled alias expiry exemption for user {username} (ID: {user_id}): {action}', [
            'action' => $action,
            'username' => $user->username,
            'user_id' => $userId,
            'admin_id' => (int) $request->getAttribute('uid'),
        ]);

        return $this->responder->redirectWithFlash(
            $response,
            '/admin/users',
            'success',
            sprintf('User "%s" is %s custom alias expiry.', $user->username, $action),
        );
    }
}
