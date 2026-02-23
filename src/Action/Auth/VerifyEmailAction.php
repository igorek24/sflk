<?php

/**
 * Email verification web action.
 *
 * Handles GET /verify-email/{token} — verifies the token and redirects to login.
 */

declare(strict_types=1);

namespace App\Action\Auth;

use App\Domain\User\Service\EmailVerificationService;
use App\Responder\HtmlResponder;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class VerifyEmailAction
{
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly EmailVerificationService $emailVerificationService,
    ) {}

    public function __invoke(Request $request, Response $response): Response
    {
        $token = $request->getAttribute('token', '');

        if ($token === '' || !is_string($token)) {
            return $this->responder->redirectWithFlash(
                $response,
                '/login',
                'error',
                'Invalid verification link.',
            );
        }

        $userId = $this->emailVerificationService->verify($token);

        if ($userId === null) {
            return $this->responder->redirectWithFlash(
                $response,
                '/login',
                'error',
                'This verification link is invalid or has expired.',
            );
        }

        return $this->responder->redirectWithFlash(
            $response,
            '/login',
            'success',
            'Your email has been verified. You can now log in.',
        );
    }
}
