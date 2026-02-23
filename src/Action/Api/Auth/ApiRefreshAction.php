<?php

/**
 * API token refresh action.
 *
 * Validates a refresh token and issues new access and refresh tokens.
 */

declare(strict_types=1);

namespace App\Action\Api\Auth;

use App\Domain\User\Repository\UserRepository;
use App\Responder\JsonResponder;
use App\Routing\JwtAuth;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiRefreshAction
{
    /**
     * @param JsonResponder  $responder      The JSON API responder.
     * @param JwtAuth        $jwtAuth        The JWT token manager.
     * @param UserRepository $userRepository The user persistence layer.
     * @param array<string, mixed> $settings Application settings.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly JwtAuth $jwtAuth,
        private readonly UserRepository $userRepository,
        private readonly array $settings,
    ) {
    }

    /**
     * Refresh JWT tokens.
     *
     * Accepts a JSON body with "refresh_token". Validates the token,
     * verifies it is a refresh-type token, and issues a new access/refresh
     * token pair. Returns the same response format as the login endpoint.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response with new tokens or error.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $body = (array) $request->getParsedBody();
        $refreshTokenString = (string) ($body['refresh_token'] ?? '');

        if ($refreshTokenString === '') {
            return $this->responder->error(
                $response,
                400,
                'Bad Request',
                'The refresh_token field is required.',
            );
        }

        $token = $this->jwtAuth->validateToken($refreshTokenString);

        if ($token === null) {
            return $this->responder->error(
                $response,
                401,
                'Unauthorized',
                'Invalid or expired refresh token.',
            );
        }

        if ($this->jwtAuth->getTokenType($token) !== 'refresh') {
            return $this->responder->error(
                $response,
                401,
                'Unauthorized',
                'The provided token is not a refresh token.',
            );
        }

        $userId = $this->jwtAuth->getUserId($token);
        $user = $this->userRepository->findById($userId);

        if ($user === null) {
            return $this->responder->error(
                $response,
                401,
                'Unauthorized',
                'User associated with this token no longer exists.',
            );
        }

        $accessToken = $this->jwtAuth->createAccessToken($user->id, $user->role);
        $newRefreshToken = $this->jwtAuth->createRefreshToken($user->id);

        return $this->responder->json($response, [
            'access_token' => $accessToken,
            'refresh_token' => $newRefreshToken,
            'token_type' => 'Bearer',
            'expires_in' => $this->settings['jwt']['expiry'],
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }
}
