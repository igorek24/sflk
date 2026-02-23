<?php

/**
 * API login action.
 *
 * Authenticates a user via email/username and password, then issues
 * JWT access and refresh tokens.
 */

declare(strict_types=1);

namespace App\Action\Api\Auth;

use App\Domain\User\Service\UserAuthenticator;
use App\Responder\JsonResponder;
use App\Routing\JwtAuth;
use App\Support\AuthenticationException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiLoginAction
{
    /**
     * @param JsonResponder     $responder     The JSON API responder.
     * @param UserAuthenticator $authenticator The user authentication service.
     * @param JwtAuth           $jwtAuth       The JWT token manager.
     * @param array<string, mixed> $settings   Application settings.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UserAuthenticator $authenticator,
        private readonly JwtAuth $jwtAuth,
        private readonly array $settings,
    ) {
    }

    /**
     * Authenticate a user and issue JWT tokens.
     *
     * Accepts a JSON body with "login" (email or username) and "password".
     * On success, returns access and refresh tokens along with user data.
     * On failure, returns a 401 error response.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response with tokens or error.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $body = (array) $request->getParsedBody();
        $login = (string) ($body['login'] ?? '');
        $password = (string) ($body['password'] ?? '');

        try {
            $user = $this->authenticator->authenticate($login, $password);
        } catch (AuthenticationException $e) {
            return $this->responder->error(
                $response,
                401,
                'Unauthorized',
                $e->getMessage(),
            );
        }

        $accessToken = $this->jwtAuth->createAccessToken($user->id, $user->role);
        $refreshToken = $this->jwtAuth->createRefreshToken($user->id);

        return $this->responder->json($response, [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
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
