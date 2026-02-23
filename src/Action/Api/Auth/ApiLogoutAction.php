<?php

/**
 * API logout action.
 *
 * Returns a success message instructing the client to discard its tokens.
 * Since JWT is stateless, no server-side session invalidation is performed.
 */

declare(strict_types=1);

namespace App\Action\Api\Auth;

use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiLogoutAction
{
    /**
     * @param JsonResponder $responder The JSON API responder.
     */
    public function __construct(
        private readonly JsonResponder $responder,
    ) {
    }

    /**
     * Log out the authenticated user.
     *
     * JWT tokens are stateless, so this endpoint simply returns a success
     * message. The client is responsible for discarding its stored tokens.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response confirming logout.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        return $this->responder->json($response, [
            'message' => 'Logged out successfully',
        ]);
    }
}
