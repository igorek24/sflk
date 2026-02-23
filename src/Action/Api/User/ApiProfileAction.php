<?php

/**
 * API profile action.
 *
 * Returns the authenticated user's profile data.
 */

declare(strict_types=1);

namespace App\Action\Api\User;

use App\Domain\User\Repository\UserRepository;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiProfileAction
{
    /**
     * @param JsonResponder  $responder      The JSON API responder.
     * @param UserRepository $userRepository The user persistence layer.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UserRepository $userRepository,
    ) {
    }

    /**
     * Return the authenticated user's profile.
     *
     * Retrieves the user record by ID and returns it without sensitive
     * fields such as the password hash.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response with user profile data or error.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');

        $user = $this->userRepository->findById($userId);

        if ($user === null) {
            return $this->responder->error(
                $response,
                404,
                'Not Found',
                'User not found.',
            );
        }

        return $this->responder->json($response, [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->isActive,
            'email_verified_at' => $user->emailVerifiedAt,
            'created_at' => $user->createdAt,
            'updated_at' => $user->updatedAt,
        ]);
    }
}
