<?php

/**
 * API profile update action.
 *
 * Updates the authenticated user's profile data.
 */

declare(strict_types=1);

namespace App\Action\Api\User;

use App\Domain\User\Service\UserUpdater;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiProfileUpdateAction
{
    /**
     * @param JsonResponder $responder   The JSON API responder.
     * @param UserUpdater   $userUpdater The user update service.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UserUpdater $userUpdater,
    ) {
    }

    /**
     * Update the authenticated user's profile.
     *
     * Accepts a JSON body with updateable fields (username, email,
     * current_password, new_password, new_password_confirmation).
     * Delegates validation and persistence to the UserUpdater service.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response with updated profile data or error.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');
        $body = (array) $request->getParsedBody();

        try {
            $updatedUser = $this->userUpdater->updateProfile($userId, $body);
        } catch (\RuntimeException $e) {
            $status = $e->getCode() ?: 500;
            return $this->responder->error(
                $response,
                $status,
                match ($status) {
                    404 => 'Not Found',
                    default => 'Error',
                },
                $e->getMessage(),
            );
        }

        return $this->responder->json($response, [
            'id' => $updatedUser->id,
            'username' => $updatedUser->username,
            'email' => $updatedUser->email,
            'role' => $updatedUser->role,
            'is_active' => $updatedUser->isActive,
            'email_verified_at' => $updatedUser->emailVerifiedAt,
            'created_at' => $updatedUser->createdAt,
            'updated_at' => $updatedUser->updatedAt,
        ]);
    }
}
