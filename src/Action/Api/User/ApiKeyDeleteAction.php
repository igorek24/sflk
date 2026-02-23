<?php

/**
 * API key deletion action.
 *
 * Revokes an API key belonging to the authenticated user.
 */

declare(strict_types=1);

namespace App\Action\Api\User;

use App\Domain\ApiKey\Service\ApiKeyManager;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiKeyDeleteAction
{
    /**
     * @param JsonResponder $responder     The JSON API responder.
     * @param ApiKeyManager $apiKeyManager The API key management service.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly ApiKeyManager $apiKeyManager,
    ) {
    }

    /**
     * Revoke an API key.
     *
     * Verifies ownership via the ApiKeyManager service and deactivates the key.
     * Returns 204 No Content on success.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments containing "id".
     *
     * @return ResponseInterface 204 response on success, or error response.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');
        $keyId = (int) ($args['id'] ?? 0);

        try {
            $this->apiKeyManager->revoke($keyId, $userId);
        } catch (\RuntimeException $e) {
            $code = (int) ($e->getCode() ?: 500);
            $status = ($code >= 100 && $code < 600) ? $code : 500;
            return $this->responder->error(
                $response,
                $status,
                match ($status) {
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
