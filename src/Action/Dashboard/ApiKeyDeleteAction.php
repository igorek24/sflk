<?php

/**
 * Dashboard API key deletion action.
 *
 * Revokes (deactivates) an API key belonging to the authenticated user.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\ApiKey\Service\ApiKeyManager;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiKeyDeleteAction
{
    /**
     * @param HtmlResponder    $responder     The HTML responder for redirecting.
     * @param SessionInterface $session       The session manager.
     * @param ApiKeyManager    $apiKeyManager The API key management service.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly ApiKeyManager $apiKeyManager,
    ) {}

    /**
     * Revoke an API key.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments containing 'id'.
     *
     * @return Response A redirect response to the API keys list.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');
        $keyId = (int) ($args['id'] ?? 0);

        $this->apiKeyManager->revoke($keyId, $userId);

        return $this->responder->redirectWithFlash(
            $response,
            '/dashboard/api-keys',
            'success',
            'API key revoked successfully.',
        );
    }
}
