<?php

/**
 * Dashboard API keys list action.
 *
 * Displays the list of API keys belonging to the authenticated user.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\ApiKey\Service\ApiKeyManager;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiKeysAction
{
    /**
     * @param HtmlResponder    $responder     The HTML responder for rendering templates.
     * @param SessionInterface $session       The session manager.
     * @param ApiKeyManager    $apiKeyManager The API key management service.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly ApiKeyManager $apiKeyManager,
    ) {}

    /**
     * Show the list of user's API keys.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return Response The rendered API keys list response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');

        $apiKeys = $this->apiKeyManager->listForUser($userId);

        $apiKeysArray = array_map(fn($key) => $key->toArray(), $apiKeys);

        return $this->responder->render($response, 'dashboard/api-keys.twig', [
            'api_keys' => $apiKeysArray,
        ]);
    }
}
