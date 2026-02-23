<?php

/**
 * Dashboard API key creation action.
 *
 * Creates a new API key for the authenticated user, flashes the
 * raw key value (shown only once), and redirects to the API keys list.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\ApiKey\Service\ApiKeyManager;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiKeyCreateAction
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
     * Create a new API key and flash the raw key value.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return Response A redirect response to the API keys list.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');
        $data = (array) $request->getParsedBody();

        $name = trim((string) ($data['name'] ?? ''));
        $expiresAt = isset($data['expires_at']) && $data['expires_at'] !== ''
            ? (string) $data['expires_at']
            : null;

        try {
            $result = $this->apiKeyManager->create($userId, $name, $expiresAt);
        } catch (\RuntimeException $e) {
            return $this->responder->redirectWithFlash($response, '/dashboard/api-keys', 'error', $e->getMessage());
        }

        $flash = $this->session->getFlash();
        $flash->add('success', 'API key created successfully.');
        $flash->add('new_api_key', $result['key']);

        return $this->responder->redirect($response, '/dashboard/api-keys');
    }
}
