<?php

/**
 * Dashboard API key permanent deletion action.
 *
 * Permanently deletes a revoked API key belonging to the authenticated user.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\ApiKey\Service\ApiKeyManager;
use App\Responder\HtmlResponder;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiKeyPermanentDeleteAction
{
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly ApiKeyManager $apiKeyManager,
    ) {}

    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');
        $keyId = (int) ($args['id'] ?? 0);

        try {
            $this->apiKeyManager->delete($keyId, $userId);

            return $this->responder->redirectWithFlash(
                $response,
                '/dashboard/api-keys',
                'success',
                'API key permanently deleted.',
            );
        } catch (\RuntimeException $e) {
            return $this->responder->redirectWithFlash(
                $response,
                '/dashboard/api-keys',
                'error',
                $e->getMessage(),
            );
        }
    }
}
