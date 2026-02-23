<?php

/**
 * API key permanent deletion action.
 *
 * Permanently deletes a revoked API key belonging to the authenticated user.
 */

declare(strict_types=1);

namespace App\Action\Api\User;

use App\Domain\ApiKey\Service\ApiKeyManager;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiKeyPermanentDeleteAction
{
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly ApiKeyManager $apiKeyManager,
    ) {
    }

    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');
        $keyId = (int) ($args['id'] ?? 0);

        try {
            $this->apiKeyManager->delete($keyId, $userId);
        } catch (\RuntimeException $e) {
            $code = (int) ($e->getCode() ?: 500);
            $status = ($code >= 100 && $code < 600) ? $code : 500;
            return $this->responder->error(
                $response,
                $status,
                match ($status) {
                    400 => 'Bad Request',
                    403 => 'Forbidden',
                    404 => 'Not Found',
                    default => 'Error',
                },
                $e->getMessage(),
            );
        }

        return $this->responder->noContent($response);
    }
}
