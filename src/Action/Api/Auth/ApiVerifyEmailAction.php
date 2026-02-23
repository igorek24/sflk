<?php

/**
 * API email verification action.
 *
 * Handles GET /api/v1/auth/verify-email/{token} — returns JSON response.
 */

declare(strict_types=1);

namespace App\Action\Api\Auth;

use App\Domain\User\Service\EmailVerificationService;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiVerifyEmailAction
{
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly EmailVerificationService $emailVerificationService,
    ) {}

    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $token = $args['token'] ?? '';

        if ($token === '') {
            return $this->responder->error(
                $response,
                400,
                'Bad Request',
                'Missing verification token.',
            );
        }

        $userId = $this->emailVerificationService->verify($token);

        if ($userId === null) {
            return $this->responder->error(
                $response,
                400,
                'Bad Request',
                'This verification link is invalid or has expired.',
            );
        }

        return $this->responder->json($response, [
            'message' => 'Email verified successfully.',
            'user_id' => $userId,
        ]);
    }
}
