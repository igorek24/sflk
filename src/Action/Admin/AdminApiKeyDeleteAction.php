<?php

/**
 * Admin API key deletion action.
 *
 * Allows admins to permanently delete any revoked API key.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\ApiKey\Repository\ApiKeyRepository;
use App\Responder\HtmlResponder;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminApiKeyDeleteAction
{
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly ApiKeyRepository $apiKeyRepository,
    ) {}

    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $keyId = (int) ($args['id'] ?? 0);

        $apiKey = $this->apiKeyRepository->findById($keyId);

        if ($apiKey === null) {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/api-keys',
                'error',
                'API key not found.',
            );
        }

        if ($apiKey->isActive) {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/api-keys',
                'error',
                'Cannot delete an active API key. It must be revoked first.',
            );
        }

        $this->apiKeyRepository->delete($keyId);

        return $this->responder->redirectWithFlash(
            $response,
            '/admin/api-keys',
            'success',
            'API key permanently deleted.',
        );
    }
}
